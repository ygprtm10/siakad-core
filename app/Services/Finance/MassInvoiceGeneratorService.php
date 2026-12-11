<?php

namespace App\Services\Finance;

use App\Enums\FeederFinancingCode;
use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Models\Academic\Student;
use App\Models\Finance\FeeSchedule;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Finance\Scholarship;
use App\Models\Finance\StudentScholarship;
use App\Models\Reference\AcademicPeriod;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generates semester tuition/UKT invoices in bulk for active students with scholarship & KIP-K auto-waiver logic.
 */
class MassInvoiceGeneratorService
{
    public function __construct(
        private readonly MidtransSnapService $midtransSnapService,
    ) {}

    /**
     * Generate invoices idempotently for active students in a target academic period.
     *
     * @param  null|Collection<int, Student>  $students
     * @return array{
     *     created: int,
     *     waived: int,
     *     skipped_existing: int,
     *     skipped_no_tariff: int,
     *     invoices: Collection<int, Invoice>
     * }
     */
    public function generateForPeriod(
        AcademicPeriod $period,
        FeeType $feeType,
        CarbonInterface|string $dueDate,
        ?int $studyProgramId = null,
        ?int $cohortYear = null,
        ?Collection $students = null,
    ): array {
        $resolvedDueDate = $dueDate instanceof CarbonInterface
            ? $dueDate->toDateString()
            : Carbon::parse($dueDate)->toDateString();

        $targetStudents = $students ?? Student::query()
            ->withoutUnitScope()
            ->with(['entryPeriod', 'studentScholarships.scholarship', 'studentScholarships.startPeriod', 'studentScholarships.endPeriod'])
            ->where('status', StudentStatus::Active->value)
            ->when($studyProgramId !== null, static fn ($query) => $query->where('study_program_id', $studyProgramId))
            ->get();

        $createdCount = 0;
        $waivedCount = 0;
        $skippedExisting = 0;
        $skippedNoTariff = 0;
        $createdInvoices = collect();

        foreach ($targetStudents as $student) {
            $student->loadMissing(['entryPeriod', 'studentScholarships.scholarship', 'studentScholarships.startPeriod', 'studentScholarships.endPeriod']);

            if ($cohortYear !== null && $student->getCohortYear() !== $cohortYear) {
                continue;
            }

            $alreadyExists = Invoice::query()
                ->where('student_id', $student->getKey())
                ->where('academic_period_id', $period->getKey())
                ->where('fee_type_id', $feeType->getKey())
                ->whereNull('parent_invoice_id')
                ->whereIn('status', [
                    InvoiceStatus::Unpaid->value,
                    InvoiceStatus::Paid->value,
                    InvoiceStatus::Waived->value,
                    InvoiceStatus::Split->value,
                ])
                ->exists();

            if ($alreadyExists) {
                $skippedExisting++;

                continue;
            }

            $schedule = $this->resolveTariff($student, $period, $feeType);

            if ($schedule === null) {
                $skippedNoTariff++;

                continue;
            }

            $invoice = DB::transaction(function () use ($student, $period, $feeType, $schedule, $resolvedDueDate): Invoice {
                $grossAmount = max(0.0, round((float) $schedule->amount, 2));
                $scholarship = $this->resolveActiveScholarship($student, $period, $grossAmount);

                $discountAmount = $scholarship !== null
                    ? $scholarship->calculateDiscount($grossAmount)
                    : 0.0;
                $netAmount = max(0.0, round($grossAmount - $discountAmount, 2));
                $isWaived = $netAmount <= 0.0;

                $financingCode = $this->resolveFeederFinancingCode($scholarship, $netAmount);

                if ($student->feeder_financing_code !== $financingCode) {
                    $student->forceFill([
                        'feeder_financing_code' => $financingCode,
                    ])->save();
                }

                $adminFee = $isWaived ? 0.0 : $this->midtransSnapService->calculateAdminFee($netAmount);
                $totalPayable = $isWaived ? 0.0 : round($netAmount + $adminFee, 2);

                return Invoice::query()->create([
                    'invoice_number' => $this->generateInvoiceNumber($period, $feeType, $student),
                    'academic_period_id' => $period->getKey(),
                    'fee_type_id' => $feeType->getKey(),
                    'blocking_stage' => $feeType->blocking_stage,
                    'student_id' => $student->getKey(),
                    'scholarship_id' => $scholarship?->getKey(),
                    'gross_amount' => $grossAmount,
                    'discount_amount' => $discountAmount,
                    'net_amount' => $netAmount,
                    'admin_fee' => $adminFee,
                    'total_payable' => $totalPayable,
                    'due_date' => $resolvedDueDate,
                    'status' => $isWaived ? InvoiceStatus::Waived : InvoiceStatus::Unpaid,
                    'paid_at' => $isWaived ? now() : null,
                    'waived_reason' => $isWaived
                        ? __('finance.invoices.auto_waived_reason', [
                            'scholarship' => $scholarship?->name ?? __('finance.financing_codes.3'),
                        ])
                        : null,
                ]);
            });

            $createdCount++;

            if ($invoice->status === InvoiceStatus::Waived) {
                $waivedCount++;
            }

            $createdInvoices->push($invoice);
        }

        return [
            'created' => $createdCount,
            'waived' => $waivedCount,
            'skipped_existing' => $skippedExisting,
            'skipped_no_tariff' => $skippedNoTariff,
            'invoices' => $createdInvoices,
        ];
    }

    /**
     * Resolve the best matching active tariff schedule for a student, period, and fee type.
     */
    public function resolveTariff(Student $student, AcademicPeriod $period, FeeType $feeType): ?FeeSchedule
    {
        $cohortYear = $student->getCohortYear();

        $periodSpecific = FeeSchedule::query()
            ->active()
            ->where('fee_type_id', $feeType->getKey())
            ->where('study_program_id', $student->study_program_id)
            ->where('cohort_year', $cohortYear)
            ->where('academic_period_id', $period->getKey())
            ->first();

        if ($periodSpecific !== null) {
            return $periodSpecific;
        }

        return FeeSchedule::query()
            ->active()
            ->where('fee_type_id', $feeType->getKey())
            ->where('study_program_id', $student->study_program_id)
            ->where('cohort_year', $cohortYear)
            ->whereNull('academic_period_id')
            ->first();
    }

    /**
     * Resolve the highest-value active scholarship assigned to a student for the target period.
     */
    public function resolveActiveScholarship(Student $student, AcademicPeriod $period, float $grossAmount): ?Scholarship
    {
        $eligible = $student->studentScholarships
            ->filter(static fn (StudentScholarship $assignment): bool => $assignment->appliesToPeriod($period))
            ->sortByDesc(static function (StudentScholarship $assignment) use ($grossAmount): array {
                $discount = $assignment->scholarship?->calculateDiscount($grossAmount) ?? 0.0;

                return [$discount, $assignment->getKey()];
            });

        return $eligible->first()?->scholarship;
    }

    /**
     * Resolve the Neo Feeder id_pembiayaan code ('1', '2', or '3') for a student billing calculation.
     */
    private function resolveFeederFinancingCode(?Scholarship $scholarship, float $netAmount): string
    {
        if ($scholarship === null) {
            return FeederFinancingCode::SelfFunded->value;
        }

        if ($netAmount <= 0.0) {
            return FeederFinancingCode::FullScholarship->value;
        }

        return FeederFinancingCode::tryFrom((string) $scholarship->feeder_financing_code)?->value
            ?? FeederFinancingCode::PartialScholarship->value;
    }

    /**
     * Generate a unique invoice number for semester billing.
     */
    private function generateInvoiceNumber(AcademicPeriod $period, FeeType $feeType, Student $student): string
    {
        $feeCode = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $feeType->code) ?: 'FEE', 6, ''));

        return sprintf(
            'INV-%s-%s-%d-%s',
            $period->code,
            $feeCode,
            $student->getKey(),
            Str::upper(Str::random(5)),
        );
    }
}
