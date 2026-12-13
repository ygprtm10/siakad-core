<?php

namespace App\Services\Admission;

use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\AdmissionException;
use App\Exceptions\FinanceException;
use App\Models\Admission\Applicant;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\User;
use App\Services\Finance\MidtransSnapService;
use App\Settings\FinanceSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Handles Admission invoices, Midtrans Snap integration, webhook verification, manual payments, and waivers.
 */
class AdmissionPaymentService
{
    public function __construct(
        private readonly ReregistrationService $reregistrationService,
        private readonly FinanceSettings $financeSettings,
        private readonly MidtransSnapService $midtransSnapService,
    ) {}

    /**
     * Create or retrieve an existing active invoice for an applicant admission stage.
     */
    public function createAdmissionInvoice(
        Applicant $applicant,
        FeeBlockingStage $stage,
        ?float $overrideGrossAmount = null,
    ): Invoice {
        return DB::transaction(function () use ($applicant, $stage, $overrideGrossAmount): Invoice {
            $applicant->loadMissing(['wave', 'track.defaultScholarship']);

            $existing = Invoice::query()
                ->where('applicant_id', $applicant->getKey())
                ->where('blocking_stage', $stage->value)
                ->whereIn('status', [
                    InvoiceStatus::Unpaid->value,
                    InvoiceStatus::Paid->value,
                    InvoiceStatus::Waived->value,
                ])
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $feeType = $this->ensureFeeType($stage);

            $grossAmount = $overrideGrossAmount ?? match ($stage) {
                FeeBlockingStage::AdmissionForm => $applicant->track?->form_fee_override !== null
                    ? (float) $applicant->track->form_fee_override
                    : (float) $applicant->wave->registration_fee,
                FeeBlockingStage::Reregistration => (float) $applicant->wave->reregistration_fee,
                default => 0.0,
            };

            $grossAmount = max(0.0, round($grossAmount, 2));
            $scholarship = $applicant->track?->defaultScholarship;
            $discountAmount = 0.0;

            $isFreeByTrackSetting = $stage === FeeBlockingStage::AdmissionForm
                && $applicant->track !== null
                && ($applicant->track->is_paid === false || $applicant->track->is_fee_waived);

            if ($isFreeByTrackSetting || $applicant->track?->is_fee_waived) {
                $discountAmount = $grossAmount;
            } elseif ($scholarship !== null && $scholarship->is_active) {
                $discountAmount = $scholarship->calculateDiscount($grossAmount);
            }

            $netAmount = max(0.0, round($grossAmount - $discountAmount, 2));
            $adminFee = $this->calculateAdminFee($netAmount);
            $totalPayable = round($netAmount + $adminFee, 2);
            $isWaived = $netAmount <= 0.0;

            $dueDate = ($stage === FeeBlockingStage::AdmissionForm && $applicant->track !== null && (int) $applicant->track->va_expiry_days > 0)
                ? now()->addDays((int) $applicant->track->va_expiry_days)->toDateString()
                : $applicant->wave->end_date;

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->generateInvoiceNumber($stage, $applicant),
                'academic_period_id' => $applicant->wave->academic_period_id,
                'fee_type_id' => $feeType->getKey(),
                'blocking_stage' => $stage,
                'applicant_id' => $applicant->getKey(),
                'student_id' => $applicant->student_id,
                'scholarship_id' => $scholarship?->getKey(),
                'gross_amount' => $grossAmount,
                'discount_amount' => $discountAmount,
                'net_amount' => $netAmount,
                'admin_fee' => $isWaived ? 0.0 : $adminFee,
                'total_payable' => $isWaived ? 0.0 : $totalPayable,
                'due_date' => $dueDate,
                'status' => $isWaived ? InvoiceStatus::Waived : InvoiceStatus::Unpaid,
                'paid_at' => $isWaived ? now() : null,
                'waived_reason' => $isWaived ? __('admission.payments.auto_waived_reason') : null,
            ]);

            if ($isWaived && $stage === FeeBlockingStage::Reregistration) {
                $this->reregistrationService->evaluateAndSync($applicant);
            }

            return $invoice;
        });
    }

    /**
     * Calculate Midtrans pass-on admin fee according to FinanceSettings.
     */
    public function calculateAdminFee(float $netAmount): float
    {
        return $this->midtransSnapService->calculateAdminFee($netAmount);
    }

    /**
     * Create a Midtrans Snap payment transaction and persist its order ID and Snap token.
     *
     * @param  null|callable(array<string, mixed>): string  $snapTokenResolver
     */
    public function createMidtransSnapTransaction(
        Invoice $invoice,
        ?callable $snapTokenResolver = null,
        ?string $paymentChannel = null,
    ): Payment {
        try {
            return $this->midtransSnapService->createSnapTransaction($invoice, $snapTokenResolver, 'ADM', $paymentChannel);
        } catch (FinanceException $exception) {
            throw new AdmissionException($exception->getMessage(), $exception->getCode(), $exception);
        }
    }

    /**
     * Verify a Midtrans webhook SHA512 signature against the configured server key.
     */
    public function verifyMidtransSignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey,
    ): bool {
        return $this->midtransSnapService->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey);
    }

    /**
     * Process an incoming Midtrans webhook notification with signature verification and idempotency.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleMidtransWebhook(array $payload): Payment
    {
        try {
            return $this->midtransSnapService->handleWebhook($payload);
        } catch (FinanceException $exception) {
            throw new AdmissionException($exception->getMessage(), $exception->getCode(), $exception);
        }
    }

    /**
     * Record a manual bank transfer proof uploaded by an applicant.
     */
    public function submitManualPaymentProof(
        Invoice $invoice,
        string $proofFilePath,
        ?string $notes = null,
    ): Payment {
        if (! $this->financeSettings->enable_manual_transfer) {
            throw new AdmissionException(__('admission.errors.manual_transfer_disabled'));
        }

        if ($invoice->status !== InvoiceStatus::Unpaid) {
            throw new AdmissionException(__('admission.errors.invoice_not_unpaid'));
        }

        return Payment::query()->create([
            'invoice_id' => $invoice->getKey(),
            'payment_method' => PaymentMethod::ManualTransfer,
            'amount_paid' => $invoice->net_amount,
            'admin_fee_paid' => 0.0,
            'proof_file_path' => $proofFilePath,
            'status' => PaymentStatus::Pending,
            'notes' => $notes,
        ]);
    }

    /**
     * Approve or reject a submitted manual payment proof by an Admission or Finance Admin.
     */
    public function verifyManualPayment(
        Payment $payment,
        User $verifier,
        bool $approved,
        ?string $notes = null,
    ): Payment {
        return DB::transaction(function () use ($payment, $verifier, $approved, $notes): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->with(['invoice.applicant'])
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->payment_method !== PaymentMethod::ManualTransfer) {
                throw new AdmissionException(__('admission.errors.not_manual_payment'));
            }

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw new AdmissionException(__('admission.errors.payment_already_processed'));
            }

            $lockedPayment->forceFill([
                'status' => $approved ? PaymentStatus::Verified : PaymentStatus::Rejected,
                'verified_by' => $verifier->getKey(),
                'verified_at' => now(),
                'notes' => $notes ?? $lockedPayment->notes,
            ])->save();

            if ($approved) {
                /** @var Invoice $invoice */
                $invoice = Invoice::query()
                    ->whereKey($lockedPayment->invoice_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $invoice->forceFill([
                    'status' => InvoiceStatus::Paid,
                    'paid_at' => now(),
                ])->save();

                if ($invoice->applicant !== null) {
                    $this->reregistrationService->evaluateAndSync($invoice->applicant);
                }
            }

            return $lockedPayment->refresh();
        });
    }

    /**
     * Manually waive an admission invoice (e.g., for KIP-K or institutional scholarship recipients).
     */
    public function waiveInvoice(Invoice $invoice, User $actor, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor, $reason): Invoice {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->with('applicant')
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status->isSettled()) {
                throw new AdmissionException(__('admission.errors.invoice_already_settled'));
            }

            $lockedInvoice->forceFill([
                'discount_amount' => $lockedInvoice->gross_amount,
                'net_amount' => 0.0,
                'admin_fee' => 0.0,
                'total_payable' => 0.0,
                'status' => InvoiceStatus::Waived,
                'paid_at' => now(),
                'waived_by' => $actor->getKey(),
                'waived_reason' => $reason,
            ])->save();

            Payment::query()->create([
                'invoice_id' => $lockedInvoice->getKey(),
                'payment_method' => PaymentMethod::Waiver,
                'amount_paid' => 0.0,
                'admin_fee_paid' => 0.0,
                'status' => PaymentStatus::Verified,
                'verified_by' => $actor->getKey(),
                'verified_at' => now(),
                'notes' => $reason,
            ]);

            if ($lockedInvoice->applicant !== null) {
                $this->reregistrationService->evaluateAndSync($lockedInvoice->applicant);
            }

            return $lockedInvoice->refresh();
        });
    }

    /**
     * Ensure the master fee type record exists for a given admission stage.
     */
    private function ensureFeeType(FeeBlockingStage $stage): FeeType
    {
        [$code, $name] = match ($stage) {
            FeeBlockingStage::AdmissionForm => ['ADM_FORM', 'Admission Registration Form Fee'],
            FeeBlockingStage::Reregistration => ['ADM_REREG', 'Admission Re-Registration Fee'],
            default => [Str::upper($stage->value), Str::headline($stage->value)],
        };

        return FeeType::query()->firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'blocking_stage' => $stage,
                'is_active' => true,
            ],
        );
    }

    /**
     * Generate a unique invoice number for admission billing.
     */
    private function generateInvoiceNumber(FeeBlockingStage $stage, Applicant $applicant): string
    {
        $prefix = $stage === FeeBlockingStage::Reregistration ? 'REREG' : 'FORM';

        return sprintf('INV-%s-%d-%s', $prefix, $applicant->getKey(), Str::upper(Str::random(6)));
    }
}
