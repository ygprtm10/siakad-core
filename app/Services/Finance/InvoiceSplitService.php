<?php

namespace App\Services\Finance;

use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\FinanceException;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Splits an unpaid parent invoice into structured installment (Termin) invoices with strict sum integrity.
 */
class InvoiceSplitService
{
    public function __construct(
        private readonly MidtransSnapService $midtransSnapService,
    ) {}

    /**
     * Split a single unpaid invoice into 2 or more independent installment invoices.
     *
     * @param  array<int, array{amount: float|int|string, due_date: CarbonInterface|string, blocking_stage: FeeBlockingStage|string}>  $installments
     * @return Collection<int, Invoice>
     */
    public function split(Invoice $invoice, array $installments, ?User $actor = null): Collection
    {
        if (count($installments) < 2) {
            throw new FinanceException(__('finance.errors.split_minimum_installments'));
        }

        return DB::transaction(function () use ($invoice, $installments, $actor): Collection {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status !== InvoiceStatus::Unpaid) {
                throw new FinanceException(__('finance.errors.split_requires_unpaid'));
            }

            if ($lockedInvoice->parent_invoice_id !== null || $lockedInvoice->installments()->exists()) {
                throw new FinanceException(__('finance.errors.split_already_installment'));
            }

            $parentNetCents = (int) round(((float) $lockedInvoice->net_amount) * 100);

            if ($parentNetCents <= 0) {
                throw new FinanceException(__('finance.errors.invoice_zero_amount'));
            }

            $normalized = [];
            $totalInstallmentCents = 0;

            foreach (array_values($installments) as $index => $item) {
                $amount = round((float) ($item['amount'] ?? 0), 2);
                $amountCents = (int) round($amount * 100);

                if ($amountCents <= 0) {
                    throw new FinanceException(__('finance.errors.split_positive_amount'));
                }

                $rawStage = $item['blocking_stage'] ?? FeeBlockingStage::None;
                $stage = $rawStage instanceof FeeBlockingStage
                    ? $rawStage
                    : FeeBlockingStage::tryFrom((string) $rawStage);

                if ($stage === null) {
                    throw new FinanceException(__('finance.errors.invalid_blocking_stage'));
                }

                $rawDueDate = $item['due_date'] ?? null;

                if (blank($rawDueDate)) {
                    throw new FinanceException(__('finance.errors.split_due_date_required'));
                }

                $dueDate = $rawDueDate instanceof CarbonInterface
                    ? $rawDueDate->toDateString()
                    : Carbon::parse((string) $rawDueDate)->toDateString();

                $totalInstallmentCents += $amountCents;

                $normalized[] = [
                    'installment_number' => $index + 1,
                    'amount' => $amount,
                    'due_date' => $dueDate,
                    'blocking_stage' => $stage,
                ];
            }

            if ($totalInstallmentCents !== $parentNetCents) {
                throw new FinanceException(__('finance.errors.split_sum_mismatch', [
                    'expected' => number_format($parentNetCents / 100, 2, '.', ''),
                    'actual' => number_format($totalInstallmentCents / 100, 2, '.', ''),
                ]));
            }

            // Invalidate any pending payment attempts on the parent invoice before marking it split.
            Payment::query()
                ->where('invoice_id', $lockedInvoice->getKey())
                ->where('status', PaymentStatus::Pending->value)
                ->update([
                    'status' => PaymentStatus::Failed->value,
                    'notes' => 'Superseded because parent invoice was split into installments.',
                ]);

            $lockedInvoice->forceFill([
                'status' => InvoiceStatus::Split,
            ])->save();

            $createdChildren = collect();

            foreach ($normalized as $part) {
                $adminFee = $this->midtransSnapService->calculateAdminFee($part['amount']);
                $totalPayable = round($part['amount'] + $adminFee, 2);

                $childInvoice = Invoice::query()->create([
                    'invoice_number' => $this->generateInstallmentInvoiceNumber(
                        $lockedInvoice->invoice_number,
                        $part['installment_number'],
                    ),
                    'parent_invoice_id' => $lockedInvoice->getKey(),
                    'installment_number' => $part['installment_number'],
                    'academic_period_id' => $lockedInvoice->academic_period_id,
                    'fee_type_id' => $lockedInvoice->fee_type_id,
                    'blocking_stage' => $part['blocking_stage'],
                    'applicant_id' => $lockedInvoice->applicant_id,
                    'student_id' => $lockedInvoice->student_id,
                    'scholarship_id' => $lockedInvoice->scholarship_id,
                    'gross_amount' => $part['amount'],
                    'discount_amount' => 0.0,
                    'net_amount' => $part['amount'],
                    'admin_fee' => $adminFee,
                    'total_payable' => $totalPayable,
                    'due_date' => $part['due_date'],
                    'status' => InvoiceStatus::Unpaid,
                ]);

                $createdChildren->push($childInvoice);
            }

            $logger = activity('finance')
                ->performedOn($lockedInvoice)
                ->event('invoice_split')
                ->withProperties([
                    'parent_invoice_number' => $lockedInvoice->invoice_number,
                    'installment_count' => $createdChildren->count(),
                    'child_invoice_ids' => $createdChildren->pluck('id')->all(),
                ]);

            if ($actor !== null) {
                $logger->causedBy($actor);
            }

            $logger->log('Split unpaid invoice into installment invoices');

            return $createdChildren;
        });
    }

    /**
     * Generate a unique child installment invoice number within the 50-character column limit.
     */
    private function generateInstallmentInvoiceNumber(string $parentInvoiceNumber, int $installmentNumber): string
    {
        $suffix = sprintf('-T%d', $installmentNumber);
        $base = Str::limit($parentInvoiceNumber, 50 - strlen($suffix), '');
        $candidate = $base.$suffix;

        if (! Invoice::query()->where('invoice_number', $candidate)->exists()) {
            return $candidate;
        }

        $randomSuffix = sprintf('-T%d-%s', $installmentNumber, Str::upper(Str::random(4)));

        return Str::limit($parentInvoiceNumber, 50 - strlen($randomSuffix), '').$randomSuffix;
    }
}
