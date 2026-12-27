<?php

namespace App\Services\Finance;

use App\Enums\FeeBlockingStage;
use App\Exceptions\FinanceException;
use App\Models\Academic\Student;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Settings\FinanceSettings;
use Illuminate\Support\Collection;

/**
 * Reusable academic auto-blocking service evaluating student financial eligibility for KRS, exam cards, and graduation.
 */
class AcademicBlockingService
{
    public function __construct(
        private readonly FinanceSettings $financeSettings,
    ) {}

    /**
     * Check whether a student is eligible to proceed for a given academic stage (e.g., 'krs', 'exam_card', 'final_exam').
     */
    public function isEligible(
        Student $student,
        FeeBlockingStage|string $stage,
        ?AcademicPeriod $period = null,
    ): bool {
        return $this->check($student, $stage, $period)['eligible'];
    }

    /**
     * Check whether a student is financially eligible to fill/submit KRS (Study Plan) for the period.
     */
    public function isEligibleForKrs(Student $student, ?AcademicPeriod $period = null): bool
    {
        return $this->isEligible($student, 'krs', $period);
    }

    /**
     * Check whether a student is financially eligible to access Exam Cards (Midterm/Final) for the period.
     */
    public function isEligibleForExamCard(Student $student, ?AcademicPeriod $period = null): bool
    {
        return $this->isEligible($student, 'exam_card', $period);
    }

    public function blockedExamCardStudentIds(Collection $studentIds, AcademicPeriod $period): Collection
    {
        [, $stages, $enabled] = $this->resolveStagePolicy('exam_card');
        if (! $enabled || $studentIds->isEmpty()) {
            return collect();
        }

        return Invoice::query()->blockingUnsettled()->forPeriod($period->id)
            ->whereIn('student_id', $studentIds)
            ->whereIn('blocking_stage', array_map(fn (FeeBlockingStage $stage) => $stage->value, $stages))
            ->distinct()->pluck('student_id');
    }

    /**
     * Retrieve unpaid/expired invoices blocking a student for the given stage and academic period.
     *
     * @return Collection<int, Invoice>
     */
    public function getBlockingInvoices(
        Student $student,
        FeeBlockingStage|string $stage,
        ?AcademicPeriod $period = null,
    ): Collection {
        return $this->check($student, $stage, $period)['blocking_invoices'];
    }

    /**
     * Evaluate full financial clearance details for a student and target academic stage.
     *
     * @return array{
     *     eligible: bool,
     *     blocked: bool,
     *     stage: string,
     *     enforcement_enabled: bool,
     *     academic_period_id: int|null,
     *     blocking_invoices: Collection<int, Invoice>,
     *     outstanding_amount: float,
     *     reason: string|null
     * }
     */
    public function check(
        Student $student,
        FeeBlockingStage|string $stage,
        ?AcademicPeriod $period = null,
    ): array {
        [$stageKey, $targetStages, $enforcementEnabled] = $this->resolveStagePolicy($stage);
        $resolvedPeriod = $period ?? AcademicPeriod::query()->active()->first();

        if (! $enforcementEnabled || $targetStages === []) {
            return [
                'eligible' => true,
                'blocked' => false,
                'stage' => $stageKey,
                'enforcement_enabled' => $enforcementEnabled,
                'academic_period_id' => $resolvedPeriod?->getKey(),
                'blocking_invoices' => collect(),
                'outstanding_amount' => 0.0,
                'reason' => null,
            ];
        }

        $query = Invoice::query()
            ->with(['feeType', 'academicPeriod'])
            ->where('student_id', $student->getKey())
            ->blockingUnsettled()
            ->whereIn(
                'blocking_stage',
                array_map(static fn (FeeBlockingStage $item): string => $item->value, $targetStages),
            );

        if ($resolvedPeriod !== null) {
            $query->forPeriod($resolvedPeriod->getKey());
        }

        /** @var Collection<int, Invoice> $blockingInvoices */
        $blockingInvoices = $query->orderBy('due_date')->get();
        $outstandingAmount = round((float) $blockingInvoices->sum('net_amount'), 2);
        $blocked = $blockingInvoices->isNotEmpty();

        return [
            'eligible' => ! $blocked,
            'blocked' => $blocked,
            'stage' => $stageKey,
            'enforcement_enabled' => true,
            'academic_period_id' => $resolvedPeriod?->getKey(),
            'blocking_invoices' => $blockingInvoices,
            'outstanding_amount' => $outstandingAmount,
            'reason' => $blocked
                ? __('finance.blocking.blocked_reason', [
                    'count' => $blockingInvoices->count(),
                    'amount' => number_format($outstandingAmount, 2, '.', ','),
                ])
                : null,
        ];
    }

    /**
     * Build a summary of KRS and Exam Card clearance plus total outstanding balance for the student portal.
     *
     * @return array{
     *     academic_period: AcademicPeriod|null,
     *     krs: array<string, mixed>,
     *     exam_card: array<string, mixed>,
     *     total_outstanding: float,
     *     unpaid_invoice_count: int
     * }
     */
    public function getStudentClearanceSummary(Student $student, ?AcademicPeriod $period = null): array
    {
        $resolvedPeriod = $period ?? AcademicPeriod::query()->active()->first();

        $unpaidQuery = Invoice::query()
            ->where('student_id', $student->getKey())
            ->blockingUnsettled();

        if ($resolvedPeriod !== null) {
            $unpaidQuery->forPeriod($resolvedPeriod->getKey());
        }

        $unpaidInvoices = $unpaidQuery->get();

        return [
            'academic_period' => $resolvedPeriod,
            'krs' => $this->check($student, 'krs', $resolvedPeriod),
            'exam_card' => $this->check($student, 'exam_card', $resolvedPeriod),
            'total_outstanding' => round((float) $unpaidInvoices->sum('total_payable'), 2),
            'unpaid_invoice_count' => $unpaidInvoices->count(),
        ];
    }

    /**
     * Resolve a stage enum or alias into its canonical key, matching blocking stages, and settings toggle state.
     *
     * @return array{0: string, 1: list<FeeBlockingStage>, 2: bool}
     */
    private function resolveStagePolicy(FeeBlockingStage|string $stage): array
    {
        $normalized = $stage instanceof FeeBlockingStage
            ? $stage->value
            : strtolower(trim($stage));

        return match ($normalized) {
            'krs', FeeBlockingStage::StudyPlan->value => [
                'krs',
                [FeeBlockingStage::StudyPlan],
                (bool) $this->financeSettings->block_study_plan_on_unpaid_invoice,
            ],
            'exam_card', 'exam' => [
                'exam_card',
                [FeeBlockingStage::MidtermExam, FeeBlockingStage::FinalExam],
                (bool) $this->financeSettings->block_exam_on_unpaid_invoice,
            ],
            FeeBlockingStage::MidtermExam->value => [
                FeeBlockingStage::MidtermExam->value,
                [FeeBlockingStage::MidtermExam],
                (bool) $this->financeSettings->block_exam_on_unpaid_invoice,
            ],
            FeeBlockingStage::FinalExam->value => [
                FeeBlockingStage::FinalExam->value,
                [FeeBlockingStage::FinalExam],
                (bool) $this->financeSettings->block_exam_on_unpaid_invoice,
            ],
            FeeBlockingStage::Graduation->value => [
                FeeBlockingStage::Graduation->value,
                [FeeBlockingStage::Graduation],
                (bool) $this->financeSettings->block_graduation_on_unpaid_invoice,
            ],
            FeeBlockingStage::Reregistration->value => [
                FeeBlockingStage::Reregistration->value,
                [FeeBlockingStage::Reregistration],
                true,
            ],
            FeeBlockingStage::AdmissionForm->value => [
                FeeBlockingStage::AdmissionForm->value,
                [FeeBlockingStage::AdmissionForm],
                true,
            ],
            FeeBlockingStage::None->value => [
                FeeBlockingStage::None->value,
                [],
                false,
            ],
            default => throw new FinanceException(__('finance.errors.invalid_blocking_stage')),
        };
    }
}
