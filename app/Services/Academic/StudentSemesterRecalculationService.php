<?php

namespace App\Services\Academic;

use App\Enums\RepeatCourseGradePolicy;
use App\Enums\StudentStatusCode;
use App\Enums\StudyPlanStatus;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Settings\AcademicSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Chronologically recalculates per-semester SKS, IPS, cumulative SKS, and IPK totals
 * for a student and synchronizes the latest semester metrics back to the parent Student record.
 */
class StudentSemesterRecalculationService
{
    /**
     * Recalculate all semester status records for a student and sync the latest semester back to Student.
     */
    public function recalculateForStudent(Student $student): void
    {
        DB::transaction(function () use ($student): void {
            /** @var Collection<int, StudentSemesterStatus> $statuses */
            $statuses = StudentSemesterStatus::query()
                ->select('student_semester_statuses.*')
                ->leftJoin('ref_academic_periods', 'ref_academic_periods.id', '=', 'student_semester_statuses.ref_academic_period_id')
                ->with('academicPeriod')
                ->where('student_semester_statuses.student_id', $student->getKey())
                ->orderBy('ref_academic_periods.code')
                ->orderBy('student_semester_statuses.semester_number')
                ->orderBy('student_semester_statuses.id')
                ->get();

            if ($statuses->isEmpty()) {
                return;
            }

            $repeatPolicy = $this->resolveRepeatCoursePolicy();
            $itemsByPeriod = $this->loadStudyPlanItemsByPeriod($student);

            $runningKrsAttemptedCredits = 0;
            $runningManualAttemptedCredits = 0;
            $runningManualGradedCredits = 0;
            $runningManualWeightedPoints = 0.0;
            $hasAnyKrsItems = false;
            $hasAnyKrsGrades = false;

            /** @var array<int, int> $selectedAttemptedByCourse */
            $selectedAttemptedByCourse = [];
            /** @var array<int, array{item: StudyPlanItem, period_code: string}> $selectedGradedByCourse */
            $selectedGradedByCourse = [];

            foreach ($statuses as $status) {
                $periodId = (int) $status->ref_academic_period_id;
                $periodCode = (string) ($status->academicPeriod?->code ?? '');

                /** @var Collection<int, StudyPlanItem> $periodItems */
                $periodItems = $itemsByPeriod->get($periodId, collect());
                $gradedPeriodItems = $periodItems->filter(
                    static fn (StudyPlanItem $item): bool => $item->grade_point !== null,
                );

                if ($periodItems->isNotEmpty()) {
                    $hasAnyKrsItems = true;
                    $semesterCredits = (int) $periodItems->sum('credits');
                    $runningKrsAttemptedCredits += $semesterCredits;

                    foreach ($periodItems as $item) {
                        $selectedAttemptedByCourse[(int) $item->course_id] = (int) $item->credits;
                    }

                    if ($gradedPeriodItems->isNotEmpty()) {
                        $hasAnyKrsGrades = true;
                        $gradedCredits = (int) $gradedPeriodItems->sum('credits');
                        $qualityPoints = (float) $gradedPeriodItems->sum(
                            static fn (StudyPlanItem $item): float => (int) $item->credits * (float) $item->grade_point,
                        );
                        $ips = $gradedCredits > 0 ? round($qualityPoints / $gradedCredits, 2) : 0.00;

                        foreach ($gradedPeriodItems as $item) {
                            $this->mergeGradedCourse($selectedGradedByCourse, $item, $periodCode, $repeatPolicy);
                        }
                    } else {
                        $ips = round((float) $status->ips, 2);
                    }
                } else {
                    // Preserve manually seeded/entered values when no KRS rows exist for this semester.
                    $semesterCredits = (int) $status->semester_credits;
                    $ips = round((float) $status->ips, 2);
                    $runningManualAttemptedCredits += $semesterCredits;

                    if ($semesterCredits > 0 && $ips > 0.0) {
                        $runningManualGradedCredits += $semesterCredits;
                        $runningManualWeightedPoints += ($semesterCredits * $ips);
                    }
                }

                if ($hasAnyKrsGrades) {
                    /** @var Collection<int, StudyPlanItem> $dedupedGraded */
                    $dedupedGraded = collect($selectedGradedByCourse)->pluck('item');
                    $passedItems = $dedupedGraded->filter(static fn (StudyPlanItem $item): bool => (bool) $item->is_passing);

                    $gradedTotalCredits = (int) $dedupedGraded->sum('credits');
                    $passedCredits = (int) $passedItems->sum('credits');
                    $totalQualityPoints = (float) $dedupedGraded->sum(
                        static fn (StudyPlanItem $item): float => (int) $item->credits * (float) $item->grade_point,
                    );
                    $passedQualityPoints = (float) $passedItems->sum(
                        static fn (StudyPlanItem $item): float => (int) $item->credits * (float) $item->grade_point,
                    );

                    $attemptedCredits = $runningKrsAttemptedCredits + $runningManualAttemptedCredits;
                    $totalCredits = $gradedTotalCredits + $runningManualGradedCredits;
                    $totalPassedCredits = $passedCredits + $runningManualGradedCredits;

                    $totalIpkDenominator = $gradedTotalCredits + $runningManualGradedCredits;
                    $totalIpk = $totalIpkDenominator > 0
                        ? round(($totalQualityPoints + $runningManualWeightedPoints) / $totalIpkDenominator, 2)
                        : 0.00;

                    $passedIpkDenominator = $passedCredits + $runningManualGradedCredits;
                    $passedIpk = $passedIpkDenominator > 0
                        ? round(($passedQualityPoints + $runningManualWeightedPoints) / $passedIpkDenominator, 2)
                        : 0.00;

                    $passedCredits = $totalPassedCredits;
                } elseif ($hasAnyKrsItems) {
                    $attemptedCredits = $runningKrsAttemptedCredits + $runningManualAttemptedCredits;
                    $uniqueKrsCredits = (int) array_sum($selectedAttemptedByCourse);
                    $totalCredits = (int) $status->total_credits > 0
                        ? (int) $status->total_credits
                        : ($uniqueKrsCredits + $runningManualAttemptedCredits);
                    $passedCredits = (int) $status->passed_credits;
                    $totalIpk = round((float) $status->total_ipk, 2);
                    $passedIpk = round((float) $status->passed_ipk, 2);
                } else {
                    // Pure manual/seeded mode: preserve existing non-zero cumulative values or backfill from running totals.
                    $computedManualIpk = $runningManualGradedCredits > 0
                        ? round($runningManualWeightedPoints / $runningManualGradedCredits, 2)
                        : 0.00;

                    $attemptedCredits = (int) $status->attempted_credits > 0
                        ? (int) $status->attempted_credits
                        : $runningManualAttemptedCredits;
                    $totalCredits = (int) $status->total_credits > 0
                        ? (int) $status->total_credits
                        : $runningManualAttemptedCredits;
                    $passedCredits = (int) $status->passed_credits > 0
                        ? (int) $status->passed_credits
                        : $runningManualGradedCredits;
                    $totalIpk = (float) $status->total_ipk > 0.0
                        ? round((float) $status->total_ipk, 2)
                        : $computedManualIpk;
                    $passedIpk = (float) $status->passed_ipk > 0.0
                        ? round((float) $status->passed_ipk, 2)
                        : $computedManualIpk;
                }

                $status->forceFill([
                    'semester_credits' => $semesterCredits,
                    'ips' => $ips,
                    'attempted_credits' => $attemptedCredits,
                    'total_credits' => $totalCredits,
                    'passed_credits' => $passedCredits,
                    'total_ipk' => $totalIpk,
                    'passed_ipk' => $passedIpk,
                ])->save();
            }

            /** @var StudentSemesterStatus $latest */
            $latest = $statuses->last();
            $latestStatusCode = $latest->status_code instanceof StudentStatusCode
                ? $latest->status_code->value
                : (string) ($latest->status_code ?: StudentStatusCode::Active->value);

            $student->forceFill([
                'current_semester' => (int) $latest->semester_number,
                'total_credits' => (int) $latest->total_credits,
                'gpa' => round((float) $latest->total_ipk, 2),
                'status_code' => $latestStatusCode,
            ])->save();
        });
    }

    /**
     * Load KRS study plan items grouped by academic_period_id, preferring Approved plans.
     *
     * @return Collection<int, Collection<int, StudyPlanItem>>
     */
    private function loadStudyPlanItemsByPeriod(Student $student): Collection
    {
        /** @var Collection<int, StudyPlan> $plans */
        $plans = StudyPlan::query()
            ->with('items')
            ->where('student_id', $student->getKey())
            ->where(static function ($query): void {
                $query->where('status', StudyPlanStatus::Approved->value)
                    ->orWhereHas('items', static fn ($itemQuery) => $itemQuery->whereNotNull('grade_point'));
            })
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $itemsByPeriod = collect();

        foreach ($plans as $plan) {
            $periodId = (int) $plan->academic_period_id;

            if ($itemsByPeriod->has($periodId)) {
                continue;
            }

            $itemsByPeriod->put($periodId, $plan->items);
        }

        return $itemsByPeriod;
    }

    /**
     * Deduplicate repeated courses using the configured repeat course grade policy ('best' or 'latest').
     *
     * @param  array<int, array{item: StudyPlanItem, period_code: string}>  $selectedByCourse
     */
    private function mergeGradedCourse(
        array &$selectedByCourse,
        StudyPlanItem $item,
        string $periodCode,
        string $policy,
    ): void {
        $courseId = (int) $item->course_id;

        if (! isset($selectedByCourse[$courseId])) {
            $selectedByCourse[$courseId] = [
                'item' => $item,
                'period_code' => $periodCode,
            ];

            return;
        }

        $current = $selectedByCourse[$courseId];
        $currentItem = $current['item'];

        if ($policy === RepeatCourseGradePolicy::Latest->value) {
            if ($periodCode >= $current['period_code']) {
                $selectedByCourse[$courseId] = [
                    'item' => $item,
                    'period_code' => $periodCode,
                ];
            }

            return;
        }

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

    /**
     * Resolve the repeat course grade policy from AcademicSettings with safe fallback.
     */
    private function resolveRepeatCoursePolicy(): string
    {
        try {
            return (string) (app(AcademicSettings::class)->repeat_course_grade_policy ?: RepeatCourseGradePolicy::Best->value);
        } catch (Throwable) {
            return RepeatCourseGradePolicy::Best->value;
        }
    }
}
