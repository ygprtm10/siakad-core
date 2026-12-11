<?php

namespace App\Services\Academic;

use App\Enums\RepeatCourseGradePolicy;
use App\Enums\StudentActivityStatus;
use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\GradeScale;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Settings\AcademicSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Computes weighted course scores, converts grades via config-driven GradeScales, calculates IPS/IPK
 * (supporting repeated-course policies), tracks total earned SKS, and synchronizes AKM records.
 */
class GradeCalculationService
{
    public function __construct(
        private readonly AcademicSettings $academicSettings,
    ) {}

    /**
     * Validate that component grade weights are non-negative and sum to exactly 100%.
     *
     * @param  array<string, mixed>  $weights
     * @return array{attendance: float, assignment: float, midterm: float, final: float}
     */
    public function validateGradeWeights(array $weights): array
    {
        $normalized = [
            'attendance' => round((float) ($weights['attendance'] ?? 0), 2),
            'assignment' => round((float) ($weights['assignment'] ?? 0), 2),
            'midterm' => round((float) ($weights['midterm'] ?? 0), 2),
            'final' => round((float) ($weights['final'] ?? 0), 2),
        ];

        foreach ($normalized as $value) {
            if ($value < 0.0 || $value > 100.0) {
                throw new AcademicException(__('academic.errors.invalid_grade_weight_range'));
            }
        }

        $total = round(array_sum($normalized), 2);

        if (abs($total - 100.0) > 0.01) {
            throw new AcademicException(__('academic.errors.grade_weights_must_sum_100', [
                'total' => number_format($total, 2),
            ]));
        }

        return $normalized;
    }

    /**
     * Persist validated custom grade component weights onto a course class.
     *
     * @param  array<string, mixed>  $weights
     */
    public function updateClassGradeWeights(CourseClass $courseClass, array $weights): CourseClass
    {
        $validated = $this->validateGradeWeights($weights);

        $courseClass->forceFill(['grade_weights' => $validated])->save();

        return $courseClass->refresh();
    }

    /**
     * Compute weighted numeric score (0.00 to 100.00) from component scores and weights.
     *
     * @param  array{attendance?: float|int|null, assignment?: float|int|null, midterm?: float|int|null, final?: float|int|null}  $scores
     * @param  array{attendance: float|int, assignment: float|int, midterm: float|int, final: float|int}  $weights
     */
    public function calculateNumericScore(array $scores, array $weights): float
    {
        $validatedWeights = $this->validateGradeWeights($weights);

        $attendance = $this->clampScore($scores['attendance'] ?? 0);
        $assignment = $this->clampScore($scores['assignment'] ?? 0);
        $midterm = $this->clampScore($scores['midterm'] ?? 0);
        $final = $this->clampScore($scores['final'] ?? 0);

        $weighted = (
            ($attendance * $validatedWeights['attendance'])
            + ($assignment * $validatedWeights['assignment'])
            + ($midterm * $validatedWeights['midterm'])
            + ($final * $validatedWeights['final'])
        ) / 100.0;

        return round(min(100.0, max(0.0, $weighted)), 2);
    }

    /**
     * Resolve the matching GradeScale entry for a numeric score (preferring study program override over default).
     */
    public function resolveGradeScale(float $numericScore, ?int $studyProgramId = null): GradeScale
    {
        $score = round(min(100.0, max(0.0, $numericScore)), 2);

        if ($studyProgramId !== null) {
            /** @var GradeScale|null $programScale */
            $programScale = GradeScale::query()
                ->active()
                ->where('study_program_id', $studyProgramId)
                ->where('min_score', '<=', $score)
                ->where('max_score', '>=', $score)
                ->orderByDesc('min_score')
                ->first();

            if ($programScale !== null) {
                return $programScale;
            }
        }

        /** @var GradeScale|null $defaultScale */
        $defaultScale = GradeScale::query()
            ->active()
            ->whereNull('study_program_id')
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->first();

        if ($defaultScale !== null) {
            return $defaultScale;
        }

        throw new AcademicException(__('academic.errors.grade_scale_not_found', [
            'score' => number_format($score, 2),
        ]));
    }

    /**
     * Save component scores (or direct numeric score) for a student's StudyPlanItem, convert via GradeScale,
     * optionally lock the grade, and refresh AKM.
     *
     * @param  array{
     *     attendance_score?: float|int|null,
     *     assignment_score?: float|int|null,
     *     midterm_score?: float|int|null,
     *     final_score?: float|int|null,
     *     numeric_score?: float|int|null
     * }  $scores
     */
    public function saveItemScores(
        StudyPlanItem $item,
        array $scores,
        bool $lock = false,
        ?User $actor = null,
    ): StudyPlanItem {
        return DB::transaction(function () use ($item, $scores, $lock, $actor): StudyPlanItem {
            /** @var StudyPlanItem $lockedItem */
            $lockedItem = StudyPlanItem::query()
                ->with(['studyPlan.student', 'studyPlan.academicPeriod', 'courseClass'])
                ->whereKey($item->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedItem->is_grade_locked) {
                throw new AcademicException(__('academic.errors.grade_already_locked'));
            }

            if ($lockedItem->studyPlan?->status !== StudyPlanStatus::Approved) {
                throw new AcademicException(__('academic.errors.cannot_grade_unapproved_study_plan'));
            }

            $attendance = array_key_exists('attendance_score', $scores) && $scores['attendance_score'] !== null
                ? $this->clampScore($scores['attendance_score'])
                : ($lockedItem->attendance_score !== null ? (float) $lockedItem->attendance_score : null);

            $assignment = array_key_exists('assignment_score', $scores) && $scores['assignment_score'] !== null
                ? $this->clampScore($scores['assignment_score'])
                : ($lockedItem->assignment_score !== null ? (float) $lockedItem->assignment_score : null);

            $midterm = array_key_exists('midterm_score', $scores) && $scores['midterm_score'] !== null
                ? $this->clampScore($scores['midterm_score'])
                : ($lockedItem->midterm_score !== null ? (float) $lockedItem->midterm_score : null);

            $final = array_key_exists('final_score', $scores) && $scores['final_score'] !== null
                ? $this->clampScore($scores['final_score'])
                : ($lockedItem->final_score !== null ? (float) $lockedItem->final_score : null);

            $weights = $lockedItem->courseClass?->getEffectiveGradeWeights()
                ?? $this->academicSettings->default_grade_weights;

            if (array_key_exists('numeric_score', $scores) && $scores['numeric_score'] !== null) {
                $numericScore = $this->clampScore($scores['numeric_score']);
            } else {
                $numericScore = $this->calculateNumericScore([
                    'attendance' => $attendance ?? 0.0,
                    'assignment' => $assignment ?? 0.0,
                    'midterm' => $midterm ?? 0.0,
                    'final' => $final ?? 0.0,
                ], $weights);
            }

            $scale = $this->resolveGradeScale($numericScore, $lockedItem->courseClass?->study_program_id);

            $lockedItem->forceFill([
                'attendance_score' => $attendance,
                'assignment_score' => $assignment,
                'midterm_score' => $midterm,
                'final_score' => $final,
                'numeric_score' => $numericScore,
                'grade_letter' => $scale->grade_letter,
                'grade_point' => round((float) $scale->grade_point, 2),
                'is_passing' => (bool) $scale->is_passing,
                'is_grade_locked' => $lock,
                'grade_locked_at' => $lock ? now() : null,
                'grade_locked_by' => $lock ? $actor?->getKey() : null,
            ])->save();

            if ($lockedItem->studyPlan?->student !== null && $lockedItem->studyPlan?->academicPeriod !== null) {
                $this->syncStudentActivity(
                    $lockedItem->studyPlan->student,
                    $lockedItem->studyPlan->academicPeriod,
                );
            }

            return $lockedItem->refresh();
        });
    }

    /**
     * Finalize (lock) all graded approved study plan items for a course class and synchronize affected students' AKM.
     */
    public function finalizeClassGrades(CourseClass $courseClass, User $actor): int
    {
        return DB::transaction(function () use ($courseClass, $actor): int {
            $items = StudyPlanItem::query()
                ->with(['studyPlan.student', 'studyPlan.academicPeriod'])
                ->where('course_class_id', $courseClass->getKey())
                ->whereHas('studyPlan', static fn ($query) => $query->where('status', StudyPlanStatus::Approved->value))
                ->whereNotNull('numeric_score')
                ->where('is_grade_locked', false)
                ->lockForUpdate()
                ->get();

            $lockedCount = 0;

            foreach ($items as $item) {
                $item->forceFill([
                    'is_grade_locked' => true,
                    'grade_locked_at' => now(),
                    'grade_locked_by' => $actor->getKey(),
                ])->save();

                if ($item->studyPlan?->student !== null && $item->studyPlan?->academicPeriod !== null) {
                    $this->syncStudentActivity(
                        $item->studyPlan->student,
                        $item->studyPlan->academicPeriod,
                    );
                }

                $lockedCount++;
            }

            return $lockedCount;
        });
    }

    /**
     * Calculate semester GPA (IPS), attempted credits, earned credits, and total quality points for a period.
     *
     * @return array{
     *     semester_credits: int,
     *     graded_credits: int,
     *     earned_credits: int,
     *     total_quality_points: float,
     *     semester_gpa: float,
     *     items: Collection<int, StudyPlanItem>
     * }
     */
    public function calculateSemesterGpa(Student $student, AcademicPeriod $period): array
    {
        /** @var StudyPlan|null $studyPlan */
        $studyPlan = StudyPlan::query()
            ->where('student_id', $student->getKey())
            ->where('academic_period_id', $period->getKey())
            ->where('status', StudyPlanStatus::Approved->value)
            ->first();

        if ($studyPlan === null) {
            return [
                'semester_credits' => 0,
                'graded_credits' => 0,
                'earned_credits' => 0,
                'total_quality_points' => 0.00,
                'semester_gpa' => 0.00,
                'items' => collect(),
            ];
        }

        $items = StudyPlanItem::query()
            ->with(['course', 'courseClass'])
            ->where('study_plan_id', $studyPlan->getKey())
            ->orderBy('id')
            ->get();

        $semesterCredits = (int) $items->sum('credits');
        $gradedItems = $items->filter(static fn (StudyPlanItem $item): bool => $item->grade_point !== null);
        $gradedCredits = (int) $gradedItems->sum('credits');
        $earnedCredits = (int) $gradedItems
            ->filter(static fn (StudyPlanItem $item): bool => (bool) $item->is_passing)
            ->sum('credits');

        $qualityPoints = (float) $gradedItems->sum(
            static fn (StudyPlanItem $item): float => (int) $item->credits * (float) $item->grade_point,
        );

        $semesterGpa = $gradedCredits > 0
            ? round($qualityPoints / $gradedCredits, 2)
            : 0.00;

        return [
            'semester_credits' => $semesterCredits,
            'graded_credits' => $gradedCredits,
            'earned_credits' => $earnedCredits,
            'total_quality_points' => round($qualityPoints, 2),
            'semester_gpa' => $semesterGpa,
            'items' => $items,
        ];
    }

    /**
     * Calculate cumulative GPA (IPK), unique total credits, total earned SKS, and deduplicated transcript items
     * across multiple semesters, honoring the configured repeat course policy ('best' vs 'latest').
     *
     * @return array{
     *     cumulative_gpa: float,
     *     total_credits: int,
     *     earned_credits: int,
     *     total_quality_points: float,
     *     policy: string,
     *     transcript_items: Collection<int, StudyPlanItem>
     * }
     */
    public function calculateCumulativeGpa(
        Student $student,
        ?AcademicPeriod $upToPeriod = null,
        ?string $policy = null,
    ): array {
        $resolvedPolicy = $policy ?? $this->academicSettings->repeat_course_grade_policy ?? RepeatCourseGradePolicy::Best->value;

        $query = StudyPlanItem::query()
            ->select('academic_study_plan_items.*')
            ->with(['course', 'courseClass', 'studyPlan.academicPeriod'])
            ->join('academic_study_plans', 'academic_study_plans.id', '=', 'academic_study_plan_items.study_plan_id')
            ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'academic_study_plans.academic_period_id')
            ->where('academic_study_plans.student_id', $student->getKey())
            ->where('academic_study_plans.status', StudyPlanStatus::Approved->value)
            ->whereNotNull('academic_study_plan_items.grade_point');

        if ($upToPeriod !== null) {
            $query->where('ref_academic_periods.code', '<=', $upToPeriod->code);
        }

        /** @var Collection<int, StudyPlanItem> $allGradedItems */
        $allGradedItems = $query
            ->orderBy('ref_academic_periods.code')
            ->orderBy('academic_study_plan_items.id')
            ->get();

        $selectedByCourse = [];

        foreach ($allGradedItems as $item) {
            $courseId = (int) $item->course_id;
            $periodCode = (string) ($item->studyPlan?->academicPeriod?->code ?? '');

            if (! isset($selectedByCourse[$courseId])) {
                $selectedByCourse[$courseId] = [
                    'item' => $item,
                    'period_code' => $periodCode,
                ];

                continue;
            }

            $current = $selectedByCourse[$courseId];
            $currentItem = $current['item'];

            if ($resolvedPolicy === RepeatCourseGradePolicy::Latest->value) {
                if ($periodCode >= $current['period_code']) {
                    $selectedByCourse[$courseId] = [
                        'item' => $item,
                        'period_code' => $periodCode,
                    ];
                }
            } else {
                // 'best' policy: prefer higher grade_point; tie-break by higher numeric_score, then latest period.
                $candidatePoint = round((float) $item->grade_point, 2);
                $existingPoint = round((float) $currentItem->grade_point, 2);
                $candidateScore = round((float) ($item->numeric_score ?? 0), 2);
                $existingScore = round((float) ($currentItem->numeric_score ?? 0), 2);

                $isBetter = $candidatePoint > $existingPoint
                    || ($candidatePoint === $existingPoint && $candidateScore > $existingScore)
                    || ($candidatePoint === $existingPoint && $candidateScore === $existingScore && $periodCode >= $current['period_code']);

                if ($isBetter) {
                    $selectedByCourse[$courseId] = [
                        'item' => $item,
                        'period_code' => $periodCode,
                    ];
                }
            }
        }

        /** @var Collection<int, StudyPlanItem> $transcriptItems */
        $transcriptItems = collect($selectedByCourse)
            ->pluck('item')
            ->sortBy(static fn (StudyPlanItem $item): string => (string) ($item->course?->code ?? $item->course_id))
            ->values();

        $totalCredits = (int) $transcriptItems->sum('credits');
        $earnedCredits = (int) $transcriptItems
            ->filter(static fn (StudyPlanItem $item): bool => (bool) $item->is_passing)
            ->sum('credits');

        $qualityPoints = (float) $transcriptItems->sum(
            static fn (StudyPlanItem $item): float => (int) $item->credits * (float) $item->grade_point,
        );

        $cumulativeGpa = $totalCredits > 0
            ? round($qualityPoints / $totalCredits, 2)
            : 0.00;

        return [
            'cumulative_gpa' => $cumulativeGpa,
            'total_credits' => $totalCredits,
            'earned_credits' => $earnedCredits,
            'total_quality_points' => round($qualityPoints, 2),
            'policy' => $resolvedPolicy,
            'transcript_items' => $transcriptItems,
        ];
    }

    /**
     * Upsert the StudentActivity (AKM) record for a student and period with latest IPS, IPK, and SKS totals.
     */
    public function syncStudentActivity(Student $student, AcademicPeriod $period): StudentActivity
    {
        $semesterSummary = $this->calculateSemesterGpa($student, $period);
        $cumulativeSummary = $this->calculateCumulativeGpa($student, $period);

        $tuitionFee = round((float) Invoice::query()
            ->where('student_id', $student->getKey())
            ->where('academic_period_id', $period->getKey())
            ->whereNull('parent_invoice_id')
            ->sum('net_amount'), 2);

        /** @var StudentActivity $activity */
        $activity = StudentActivity::query()->updateOrCreate(
            [
                'student_id' => $student->getKey(),
                'academic_period_id' => $period->getKey(),
            ],
            [
                'status' => StudentActivityStatus::Active,
                'semester_credits' => $semesterSummary['semester_credits'],
                'total_credits' => $cumulativeSummary['earned_credits'],
                'semester_gpa' => $semesterSummary['semester_gpa'],
                'cumulative_gpa' => $cumulativeSummary['cumulative_gpa'],
                'tuition_fee' => $tuitionFee,
                'feeder_financing_code' => $student->feeder_financing_code ?? '1',
            ],
        );

        return $activity->refresh();
    }

    /**
     * Clamp an input score to the valid 0.00 - 100.00 numeric range.
     */
    private function clampScore(float|int|string $value): float
    {
        return round(min(100.0, max(0.0, (float) $value)), 2);
    }
}
