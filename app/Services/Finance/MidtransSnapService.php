<?php

namespace App\Services\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\FinanceException;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\Gate\AdminTransactionLog;
use App\Services\Admission\ReregistrationService;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Handles Midtrans Snap token generation, pass-on fee calculation, SHA512 signature verification, and webhooks.
 */
class MidtransSnapService
{
    /**
     * Supported direct-to-channel Midtrans Snap payment identifiers.
     *
     * @var list<string>
     */
    public const SUPPORTED_CHANNELS = [
        'qris',
        'bri_va',
        'bca_va',
        'bni_va',
        'echannel',
        'permata_va',
        'gopay',
    ];

    public function __construct(
        private readonly FinanceSettings $financeSettings,
        private readonly IntegrationSettings $integrationSettings,
        private readonly ReregistrationService $reregistrationService,
    ) {}

    /**
     * Determine whether Midtrans Server Key is configured.
     */
    public function isConfigured(): bool
    {
        return filled($this->integrationSettings->midtrans_server_key);
    }

    /**
     * Get the configured Midtrans Client Key for Snap.js browser embedding.
     */
    public function getClientKey(): string
    {
        return (string) ($this->integrationSettings->midtrans_client_key ?? '');
    }

    /**
     * Resolve the Midtrans Snap.js browser script URL based on environment.
     */
    public function getSnapJsUrl(): string
    {
        return $this->integrationSettings->midtrans_environment === 'production'
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Resolve the Midtrans Snap REST transaction endpoint based on environment.
     */
    public function getSnapApiUrl(): string
    {
        return $this->integrationSettings->midtrans_environment === 'production'
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Build the ordered list of localized direct-channel payment options for UI rendering.
     *
     * @return list<array{code: string, name: string, hint: string, badge: string, icon: string}>
     */
    public function getAvailablePaymentChannels(): array
    {
        return [
            [
                'code' => 'qris',
                'name' => __('pmb.invoice.channels.qris.name'),
                'hint' => __('pmb.invoice.channels.qris.hint'),
                'badge' => 'QRIS',
                'icon' => 'heroicon-o-qr-code',
            ],
            [
                'code' => 'bri_va',
                'name' => __('pmb.invoice.channels.bri_va.name'),
                'hint' => __('pmb.invoice.channels.bri_va.hint'),
                'badge' => 'BRI',
                'icon' => 'heroicon-o-building-library',
            ],
            [
                'code' => 'bca_va',
                'name' => __('pmb.invoice.channels.bca_va.name'),
                'hint' => __('pmb.invoice.channels.bca_va.hint'),
                'badge' => 'BCA',
                'icon' => 'heroicon-o-building-library',
            ],
            [
                'code' => 'bni_va',
                'name' => __('pmb.invoice.channels.bni_va.name'),
                'hint' => __('pmb.invoice.channels.bni_va.hint'),
                'badge' => 'BNI',
                'icon' => 'heroicon-o-building-library',
            ],
            [
                'code' => 'echannel',
                'name' => __('pmb.invoice.channels.echannel.name'),
                'hint' => __('pmb.invoice.channels.echannel.hint'),
                'badge' => 'MANDIRI',
                'icon' => 'heroicon-o-building-library',
            ],
            [
                'code' => 'permata_va',
                'name' => __('pmb.invoice.channels.permata_va.name'),
                'hint' => __('pmb.invoice.channels.permata_va.hint'),
                'badge' => 'PERMATA',
                'icon' => 'heroicon-o-building-library',
            ],
            [
                'code' => 'gopay',
                'name' => __('pmb.invoice.channels.gopay.name'),
                'hint' => __('pmb.invoice.channels.gopay.hint'),
                'badge' => 'GOPAY',
                'icon' => 'heroicon-o-device-phone-mobile',
            ],
        ];
    }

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
     * When $paymentChannel is provided, sets enabled_payments to [$paymentChannel] for direct-to-channel Snap UX.
     *
     * @param  null|callable(array<string, mixed>): string  $snapTokenResolver
     */
    public function createSnapTransaction(
        Invoice $invoice,
        ?callable $snapTokenResolver = null,
        string $orderPrefix = 'FIN',
        ?string $paymentChannel = null,
    ): Payment {
        if ($paymentChannel !== null && ! in_array($paymentChannel, self::SUPPORTED_CHANNELS, true)) {
            throw new FinanceException(__('pmb.invoice.invalid_channel'));
        }

        return DB::transaction(function () use ($invoice, $snapTokenResolver, $orderPrefix, $paymentChannel): Payment {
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

            $orderId = $paymentChannel !== null
                ? sprintf(
                    '%s-%s-%s',
                    Str::limit($lockedInvoice->invoice_number, 30, ''),
                    Str::upper(str_replace('_', '', $paymentChannel)),
                    Str::upper(Str::random(6)),
                )
                : sprintf(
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

            if ($paymentChannel !== null) {
                $payload['enabled_payments'] = [$paymentChannel];
            }

            if ($snapTokenResolver !== null) {
                $snapToken = $snapTokenResolver($payload);
            } else {
                $snapToken = $this->requestSnapToken($payload);
            }

            return Payment::query()->create([
                'invoice_id' => $lockedInvoice->getKey(),
                'payment_method' => PaymentMethod::MidtransSnap,
                'midtrans_order_id' => $orderId,
                'midtrans_snap_token' => $snapToken,
                'midtrans_payment_type' => $paymentChannel,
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
        $startedAt = hrtime(true);

        try {
            $orderId = (string) ($payload['order_id'] ?? '');
            $statusCode = (string) ($payload['status_code'] ?? '');
            $grossAmount = (string) ($payload['gross_amount'] ?? '');
            $signatureKey = (string) ($payload['signature_key'] ?? '');

            if (! $this->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
                throw new FinanceException(__('finance.errors.invalid_midtrans_signature'), 403);
            }

            $payment = DB::transaction(function () use ($orderId, $payload): Payment {
                /** @var Payment|null $payment */
                $payment = Payment::query()
                    ->with(['invoice.applicant'])
                    ->where('midtrans_order_id', $orderId)
                    ->lockForUpdate()
                    ->first();

                // Fallback: match by exact invoice_number or prefix segments when order_id encodes a channel attempt (SQLite & MySQL compatible).
                if ($payment === null && $orderId !== '') {
                    $matchedInvoice = Invoice::query()
                        ->where('invoice_number', $orderId)
                        ->first();

                    if ($matchedInvoice === null) {
                        $segments = explode('-', $orderId);

                        while (count($segments) > 2 && $matchedInvoice === null) {
                            array_pop($segments);
                            $candidate = implode('-', $segments);
                            $matchedInvoice = Invoice::query()
                                ->where('invoice_number', $candidate)
                                ->first();
                        }
                    }

                    if ($matchedInvoice !== null) {
                        $payment = Payment::query()
                            ->with(['invoice.applicant'])
                            ->where('invoice_id', $matchedInvoice->getKey())
                            ->where('payment_method', PaymentMethod::MidtransSnap)
                            ->orderByDesc('id')
                            ->lockForUpdate()
                            ->first();
                    }
                }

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

            AdminTransactionLog::record(
                transactionType: 'MIDTRANS',
                transactionCode: 'midtrans_notification',
                requestPayload: $payload,
                responsePayload: [
                    'status' => 'ok',
                    'payment_id' => $payment->getKey(),
                    'payment_status' => $payment->status->value,
                    'invoice_status' => $payment->invoice->status->value,
                ],
                isSuccess: true,
                executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
            );

            return $payment;
        } catch (Throwable $exception) {
            AdminTransactionLog::record(
                transactionType: 'MIDTRANS',
                transactionCode: 'midtrans_notification',
                requestPayload: $payload,
                responsePayload: [
                    'status' => 'error',
                    'code' => $exception->getCode(),
                    'message' => $exception->getMessage(),
                ],
                isSuccess: false,
                executionTimeSeconds: (hrtime(true) - $startedAt) / 1_000_000_000,
            );

            throw $exception;
        }
    }

    /**
     * Request a Snap transaction token from the Midtrans Snap REST API (/snap/v1/transactions).
     *
     * @param  array<string, mixed>  $payload
     */
    private function requestSnapToken(array $payload): string
    {
        $serverKey = (string) ($this->integrationSettings->midtrans_server_key ?? '');

        if ($serverKey === '') {
            throw new FinanceException(__('finance.errors.midtrans_not_configured'));
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->getSnapApiUrl(), $payload);

        $token = $response->json('token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            $errorDetail = $response->json('error_messages.0')
                ?? $response->json('status_message')
                ?? __('finance.errors.midtrans_not_configured');

            throw new FinanceException((string) $errorDetail);
        }

        return $token;
    }
}
