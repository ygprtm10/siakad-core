<?php

namespace App\Services\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\FinanceException;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\User;
use App\Services\Admission\ReregistrationService;
use App\Settings\FinanceSettings;
use Illuminate\Support\Facades\DB;

/**
 * Handles manual bank transfer proof submission, Finance Admin verification, and manual fee waivers with audit logs.
 */
class ManualPaymentVerificationService
{
    public function __construct(
        private readonly FinanceSettings $financeSettings,
        private readonly ReregistrationService $reregistrationService,
    ) {}

    /**
     * Record a manual bank transfer proof uploaded by a student or applicant.
     */
    public function submitProof(
        Invoice $invoice,
        string $proofFilePath,
        ?string $notes = null,
        ?User $actor = null,
    ): Payment {
        if (! $this->financeSettings->enable_manual_transfer) {
            throw new FinanceException(__('finance.errors.manual_transfer_disabled'));
        }

        if ($invoice->status !== InvoiceStatus::Unpaid) {
            throw new FinanceException(__('finance.errors.invoice_not_unpaid'));
        }

        if ((float) $invoice->net_amount <= 0.0) {
            throw new FinanceException(__('finance.errors.invoice_zero_amount'));
        }

        $payment = Payment::query()->create([
            'invoice_id' => $invoice->getKey(),
            'payment_method' => PaymentMethod::ManualTransfer,
            'amount_paid' => $invoice->net_amount,
            'admin_fee_paid' => 0.0,
            'proof_file_path' => $proofFilePath,
            'status' => PaymentStatus::Pending,
            'notes' => $notes,
        ]);

        $logger = activity('finance')
            ->performedOn($payment)
            ->event('manual_payment_submitted')
            ->withProperties([
                'invoice_id' => $invoice->getKey(),
                'invoice_number' => $invoice->invoice_number,
                'amount_paid' => (string) $payment->amount_paid,
                'proof_file_path' => $proofFilePath,
            ]);

        if ($actor !== null) {
            $logger->causedBy($actor);
        }

        $logger->log('Submitted manual bank transfer proof');

        return $payment;
    }

    /**
     * Approve a pending manual transfer payment and mark its invoice paid.
     */
    public function approve(Payment $payment, User $verifier, ?string $notes = null): Payment
    {
        return $this->verify($payment, $verifier, true, $notes);
    }

    /**
     * Reject a pending manual transfer payment with a mandatory reason note.
     */
    public function reject(Payment $payment, User $verifier, string $reason): Payment
    {
        return $this->verify($payment, $verifier, false, $reason);
    }

    /**
     * Approve or reject a pending manual bank transfer payment inside a locked database transaction.
     */
    public function verify(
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
                throw new FinanceException(__('finance.errors.not_manual_payment'));
            }

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw new FinanceException(__('finance.errors.payment_already_processed'));
            }

            /** @var Invoice $invoice */
            $invoice = Invoice::query()
                ->with('applicant')
                ->whereKey($lockedPayment->invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approved && $invoice->status !== InvoiceStatus::Unpaid) {
                throw new FinanceException(__('finance.errors.invoice_not_unpaid'));
            }

            $lockedPayment->forceFill([
                'status' => $approved ? PaymentStatus::Verified : PaymentStatus::Rejected,
                'verified_by' => $verifier->getKey(),
                'verified_at' => now(),
                'notes' => $notes ?? $lockedPayment->notes,
            ])->save();

            if ($approved) {
                $invoice->forceFill([
                    'status' => InvoiceStatus::Paid,
                    'paid_at' => now(),
                ])->save();

                if ($invoice->applicant !== null) {
                    $this->reregistrationService->evaluateAndSync($invoice->applicant);
                }
            }

            activity('finance')
                ->causedBy($verifier)
                ->performedOn($lockedPayment)
                ->event($approved ? 'manual_payment_approved' : 'manual_payment_rejected')
                ->withProperties([
                    'invoice_id' => $invoice->getKey(),
                    'invoice_number' => $invoice->invoice_number,
                    'payment_status' => $lockedPayment->status->value,
                    'invoice_status' => $invoice->status->value,
                    'notes' => $lockedPayment->notes,
                ])
                ->log($approved ? 'Approved manual bank transfer payment' : 'Rejected manual bank transfer payment');

            return $lockedPayment->refresh()->load('invoice');
        });
    }

    /**
     * Manually waive an unsettled invoice with an audit trail record.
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

            if ($lockedInvoice->status->isSettled() || $lockedInvoice->status === InvoiceStatus::Split) {
                throw new FinanceException(__('finance.errors.invoice_cannot_be_waived'));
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

            activity('finance')
                ->causedBy($actor)
                ->performedOn($lockedInvoice)
                ->event('invoice_waived')
                ->withProperties([
                    'invoice_number' => $lockedInvoice->invoice_number,
                    'reason' => $reason,
                ])
                ->log('Waived invoice manually');

            return $lockedInvoice->refresh();
        });
    }
}
