<?php

namespace App\Services\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\FinanceException;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Services\Admission\ReregistrationService;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap as MidtransSnap;

/**
 * Handles Midtrans Snap token generation, pass-on fee calculation, SHA512 signature verification, and webhooks.
 */
class MidtransSnapService
{
    public function __construct(
        private readonly FinanceSettings $financeSettings,
        private readonly IntegrationSettings $integrationSettings,
        private readonly ReregistrationService $reregistrationService,
    ) {}

    /**
     * Calculate the Midtrans pass-on admin fee based on FinanceSettings.
     */
    public function calculateAdminFee(float $netAmount): float
    {
        if ($netAmount <= 0.0 || ! $this->financeSettings->pass_on_fee) {
            return 0.0;
        }

        $value = (float) $this->financeSettings->admin_fee_value;

        if ($this->financeSettings->admin_fee_type === 'percentage') {
            return round($netAmount * ($value / 100), 2);
        }

        return round($value, 2);
    }

    /**
     * Create a Midtrans Snap transaction for an unpaid student or applicant invoice.
     *
     * @param  null|callable(array<string, mixed>): string  $snapTokenResolver
     */
    public function createSnapTransaction(
        Invoice $invoice,
        ?callable $snapTokenResolver = null,
        string $orderPrefix = 'FIN',
    ): Payment {
        return DB::transaction(function () use ($invoice, $snapTokenResolver, $orderPrefix): Payment {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->with(['student', 'applicant', 'feeType'])
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status !== InvoiceStatus::Unpaid) {
                throw new FinanceException(__('finance.errors.invoice_not_unpaid'));
            }

            $netAmount = (float) $lockedInvoice->net_amount;

            if ($netAmount <= 0.0) {
                throw new FinanceException(__('finance.errors.invoice_zero_amount'));
            }

            $adminFee = $this->calculateAdminFee($netAmount);
            $totalPayable = round($netAmount + $adminFee, 2);

            $lockedInvoice->forceFill([
                'admin_fee' => $adminFee,
                'total_payable' => $totalPayable,
            ])->save();

            $orderId = sprintf(
                '%s-%d-%s',
                Str::upper($orderPrefix),
                $lockedInvoice->getKey(),
                Str::upper(Str::random(8)),
            );

            $itemName = $lockedInvoice->feeType?->name ?? 'Tuition Fee';

            if ($lockedInvoice->installment_number !== null) {
                $itemName = sprintf('%s (Termin %d)', $itemName, $lockedInvoice->installment_number);
            }

            $items = [
                [
                    'id' => $lockedInvoice->feeType?->code ?? 'FIN_FEE',
                    'price' => (int) round($netAmount),
                    'quantity' => 1,
                    'name' => Str::limit($itemName, 50, ''),
                ],
            ];

            if ($adminFee > 0.0) {
                $items[] = [
                    'id' => 'ADMIN_FEE',
                    'price' => (int) round($adminFee),
                    'quantity' => 1,
                    'name' => 'Payment Gateway Admin Fee',
                ];
            }

            $customerName = $lockedInvoice->student?->full_name
                ?? $lockedInvoice->applicant?->full_name
                ?? 'Student';
            $customerEmail = $lockedInvoice->student?->email
                ?? $lockedInvoice->applicant?->email
                ?? 'student@siakad.test';
            $customerPhone = $lockedInvoice->student?->phone
                ?? $lockedInvoice->applicant?->phone
                ?? '';

            $payload = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => (int) round($totalPayable),
                ],
                'item_details' => $items,
                'customer_details' => [
                    'first_name' => $customerName,
                    'email' => $customerEmail,
                    'phone' => $customerPhone,
                ],
            ];

            if ($snapTokenResolver !== null) {
                $snapToken = $snapTokenResolver($payload);
            } else {
                $this->configureMidtransSdk();
                $snapToken = MidtransSnap::getSnapToken($payload);
            }

            return Payment::query()->create([
                'invoice_id' => $lockedInvoice->getKey(),
                'payment_method' => PaymentMethod::MidtransSnap,
                'midtrans_order_id' => $orderId,
                'midtrans_snap_token' => $snapToken,
                'amount_paid' => $totalPayable,
                'admin_fee_paid' => $adminFee,
                'status' => PaymentStatus::Pending,
            ]);
        });
    }

    /**
     * Verify a Midtrans SHA512 webhook signature against the configured server key.
     */
    public function verifySignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey,
    ): bool {
        $serverKey = (string) ($this->integrationSettings->midtrans_server_key ?? '');

        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Process an incoming Midtrans webhook payload with SHA512 signature verification and idempotency.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): Payment
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if (! $this->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            throw new FinanceException(__('finance.errors.invalid_midtrans_signature'), 403);
        }

        return DB::transaction(function () use ($orderId, $payload): Payment {
            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->with(['invoice.applicant'])
                ->where('midtrans_order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                throw new FinanceException(__('finance.errors.payment_not_found'), 422);
            }

            /** @var Invoice $invoice */
            $invoice = Invoice::query()
                ->with('applicant')
                ->whereKey($payment->invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Enforce strict idempotency for already settled payments or paid invoices.
            if ($payment->status === PaymentStatus::Verified || $invoice->status === InvoiceStatus::Paid) {
                return $payment->load('invoice');
            }

            $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
            $fraudStatus = isset($payload['fraud_status']) ? strtolower((string) $payload['fraud_status']) : null;

            $isSettled = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && ($fraudStatus === null || $fraudStatus === 'accept'));

            $payment->midtrans_transaction_id = isset($payload['transaction_id'])
                ? (string) $payload['transaction_id']
                : $payment->midtrans_transaction_id;
            $payment->midtrans_payment_type = isset($payload['payment_type'])
                ? (string) $payload['payment_type']
                : $payment->midtrans_payment_type;
            $payment->raw_webhook_payload = $payload;

            if ($isSettled) {
                $payment->status = PaymentStatus::Verified;
                $payment->verified_at = now();
                $payment->save();

                $invoice->forceFill([
                    'status' => InvoiceStatus::Paid,
                    'paid_at' => now(),
                ])->save();

                if ($invoice->applicant !== null) {
                    $this->reregistrationService->evaluateAndSync($invoice->applicant);
                }

                return $payment->refresh()->load('invoice');
            }

            if ($transactionStatus === 'expire') {
                $payment->status = PaymentStatus::Expired;
                $payment->save();

                if ($invoice->status === InvoiceStatus::Unpaid) {
                    $invoice->forceFill([
                        'status' => InvoiceStatus::Expired,
                    ])->save();
                }

                return $payment->refresh()->load('invoice');
            }

            if (in_array($transactionStatus, ['cancel', 'deny'], true)) {
                $payment->status = PaymentStatus::Failed;
            }

            $payment->save();

            return $payment->refresh()->load('invoice');
        });
    }

    /**
     * Configure global Midtrans PHP SDK settings from encrypted IntegrationSettings.
     */
    private function configureMidtransSdk(): void
    {
        $serverKey = (string) ($this->integrationSettings->midtrans_server_key ?? '');

        if ($serverKey === '') {
            throw new FinanceException(__('finance.errors.midtrans_not_configured'));
        }

        MidtransConfig::$serverKey = $serverKey;
        MidtransConfig::$isProduction = $this->integrationSettings->midtrans_environment === 'production';
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
    }
}
