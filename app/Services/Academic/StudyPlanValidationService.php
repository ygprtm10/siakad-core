<?php

namespace App\Services\Academic;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\CoursePrerequisite;
use App\Models\Academic\CreditRule;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Services\Finance\AcademicBlockingService;
use App\Settings\AcademicSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Enforces the KRS (Study Plan) validation chain: financial blocking, date window, prerequisites,
 * previous-IPS SKS cap, seat capacity, and schedule conflict detection.
 */
class StudyPlanValidationService
{
    public function __construct(
        private readonly AcademicBlockingService $academicBlockingService,
        private readonly AcademicSettings $academicSettings,
    ) {}

    /**
     * Evaluate financial clearance for KRS via Stage 3 AcademicBlockingService.
     *
     * @return array<string, mixed>
     */
    public function checkFinancialEligibility(Student $student, AcademicPeriod $period): array
    {
        return $this->academicBlockingService->check($student, 'krs', $period);
    }

    /**
     * Determine whether the given timestamp falls inside the academic period's configured KRS window.
     */
    public function isWithinStudyPlanWindow(AcademicPeriod $period, ?CarbonInterface $at = null): bool
    {
        $now = $at ?? now();

        if ($period->study_plan_start_at !== null && $now->lt($period->study_plan_start_at)) {
            return false;
        }

        if ($period->study_plan_end_at !== null && $now->gt($period->study_plan_end_at)) {
            return false;
        }

        return true;
    }

    /**
     * Resolve the maximum SKS credits allowed for a student in the target academic period based on previous IPS.
     */
    public function resolveMaxCredits(Student $student, AcademicPeriod $period): int
    {
        $previousIps = $this->resolvePreviousSemesterGpa($student, $period);

        if ($previousIps !== null) {
            /** @var CreditRule|null $rule */
            $rule = CreditRule::query()
                ->active()
                ->where('min_gpa', '<=', $previousIps)
                ->where('max_gpa', '>=', $previousIps)
                ->orderByDesc('max_credits')
                ->first();

            if ($rule !== null) {
                return (int) $rule->max_credits;
            }
        }

        // First-semester or no prior graded semester: use semester-1 curriculum package if defined.
        $firstSemesterCredits = (int) CurriculumCourse::query()
            ->join('academic_courses', 'academic_courses.id', '=', 'academic_curriculum_courses.course_id')
            ->where('academic_curriculum_courses.curriculum_id', $student->curriculum_id)
            ->where('academic_curriculum_courses.semester_number', 1)
            ->sum('academic_courses.total_credits');

        if ($firstSemesterCredits > 0) {
            return min(24, max($firstSemesterCredits, (int) $this->academicSettings->default_first_semester_max_credits));
        }

        return (int) $this->academicSettings->default_first_semester_max_credits;
    }

    /**
     * Resolve the student's previous semester GPA (IPS) prior to the target period, or null if none exists.
     */
    public function resolvePreviousSemesterGpa(Student $student, AcademicPeriod $period): ?float
    {
        /** @var StudentActivity|null $previousActivity */
        $previousActivity = StudentActivity::query()
            ->select('academic_student_activities.*')
            ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'academic_student_activities.academic_period_id')
            ->where('academic_student_activities.student_id', $student->getKey())
            ->where('ref_academic_periods.code', '<', $period->code)
            ->where('academic_student_activities.semester_credits', '>', 0)
            ->orderByDesc('ref_academic_periods.code')
            ->first();

        if ($previousActivity !== null) {
            $hasRelatedPlan = StudyPlan::query()
                ->where('student_id', $student->getKey())
                ->where('academic_period_id', $previousActivity->academic_period_id)
                ->exists();

            $hasGradedPlanItems = ! $hasRelatedPlan || StudyPlanItem::query()
                ->join('academic_study_plans', 'academic_study_plans.id', '=', 'academic_study_plan_items.study_plan_id')
                ->where('academic_study_plans.student_id', $student->getKey())
                ->where('academic_study_plans.academic_period_id', $previousActivity->academic_period_id)
                ->whereNotNull('academic_study_plan_items.grade_point')
                ->exists();

            if ($hasGradedPlanItems) {
                return round((float) $previousActivity->semester_gpa, 2);
            }
        }

        /** @var StudyPlan|null $previousPlan */
        $previousPlan = StudyPlan::query()
            ->select('academic_study_plans.*')
            ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'academic_study_plans.academic_period_id')
            ->where('academic_study_plans.student_id', $student->getKey())
            ->where('academic_study_plans.status', StudyPlanStatus::Approved->value)
            ->where('ref_academic_periods.code', '<', $period->code)
            ->whereHas('items', static fn ($query) => $query->whereNotNull('grade_point'))
            ->orderByDesc('ref_academic_periods.code')
            ->first();

        if ($previousPlan === null) {
            return null;
        }

        $gradedItems = StudyPlanItem::query()
            ->where('study_plan_id', $previousPlan->getKey())
            ->whereNotNull('grade_point')
            ->get();

        $totalCredits = (int) $gradedItems->sum('credits');

        if ($totalCredits <= 0) {
            return null;
        }

        $qualityPoints = (float) $gradedItems->sum(
            static fn (StudyPlanItem $item): float => (int) $item->credits * (float) $item->grade_point,
        );

        return round($qualityPoints / $totalCredits, 2);
    }

    /**
     * Check whether a student satisfies all prerequisite courses for the target course.
     *
     * @return list<array{course_code: string, course_name: string, min_grade_point: float, achieved_grade_point: float|null}>
     */
    public function getUnmetPrerequisites(Student $student, Course $course, ?AcademicPeriod $currentPeriod = null): array
    {
        $rules = CoursePrerequisite::query()
            ->with('prerequisiteCourse')
            ->where('course_id', $course->getKey())
            ->get();

        if ($rules->isEmpty()) {
            return [];
        }

        $unmet = [];

        foreach ($rules as $rule) {
            $prereqCourse = $rule->prerequisiteCourse;

            if ($prereqCourse === null) {
                continue;
            }

            $query = StudyPlanItem::query()
                ->join('academic_study_plans', 'academic_study_plans.id', '=', 'academic_study_plan_items.study_plan_id')
                ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'academic_study_plans.academic_period_id')
                ->where('academic_study_plans.student_id', $student->getKey())
                ->where('academic_study_plans.status', StudyPlanStatus::Approved->value)
                ->where('academic_study_plan_items.course_id', $prereqCourse->getKey())
                ->whereNotNull('academic_study_plan_items.grade_point');

            if ($currentPeriod !== null) {
                $query->where('ref_academic_periods.code', '<', $currentPeriod->code);
            }

            $bestGradePoint = $query->max('academic_study_plan_items.grade_point');
            $requiredMin = round((float) $rule->min_grade_point, 2);

            if ($bestGradePoint === null || round((float) $bestGradePoint, 2) < $requiredMin) {
                $unmet[] = [
                    'course_code' => (string) $prereqCourse->code,
                    'course_name' => (string) $prereqCourse->name,
                    'min_grade_point' => $requiredMin,
                    'achieved_grade_point' => $bestGradePoint !== null ? round((float) $bestGradePoint, 2) : null,
                ];
            }
        }

        return $unmet;
    }

    /**
     * Detect whether the candidate course class overlaps in day and time with any existing selected classes.
     *
     * @param  Collection<int, CourseClass>  $existingClasses
     */
    public function findScheduleConflict(CourseClass $candidate, Collection $existingClasses): ?CourseClass
    {
        if ($candidate->day_of_week === null || blank($candidate->start_time) || blank($candidate->end_time)) {
            return null;
        }

        $candidateStart = $this->normalizeTimeToMinutes((string) $candidate->start_time);
        $candidateEnd = $this->normalizeTimeToMinutes((string) $candidate->end_time);

        foreach ($existingClasses as $existing) {
            if ($existing->getKey() === $candidate->getKey()) {
                continue;
            }

            if ($existing->day_of_week === null || blank($existing->start_time) || blank($existing->end_time)) {
                continue;
            }

            if ($existing->day_of_week->value !== $candidate->day_of_week->value) {
                continue;
            }

            $existingStart = $this->normalizeTimeToMinutes((string) $existing->start_time);
            $existingEnd = $this->normalizeTimeToMinutes((string) $existing->end_time);

            if ($candidateStart < $existingEnd && $existingStart < $candidateEnd) {
                return $existing;
            }
        }

        return null;
    }

    /**
     * Count currently occupied seats for a course class (excluding rejected study plans).
     */
    public function getOccupiedSeats(CourseClass $courseClass, ?int $excludeStudyPlanId = null): int
    {
        $query = StudyPlanItem::query()
            ->join('academic_study_plans', 'academic_study_plans.id', '=', 'academic_study_plan_items.study_plan_id')
            ->where('academic_study_plan_items.course_class_id', $courseClass->getKey())
            ->whereIn('academic_study_plans.status', [
                StudyPlanStatus::Draft->value,
                StudyPlanStatus::Submitted->value,
                StudyPlanStatus::Approved->value,
            ]);

        if ($excludeStudyPlanId !== null) {
            $query->where('academic_study_plan_items.study_plan_id', '!=', $excludeStudyPlanId);
        }

        return (int) $query->count();
    }

    /**
     * Compute remaining seat capacity for a course class.
     */
    public function getAvailableSeats(CourseClass $courseClass, ?int $excludeStudyPlanId = null): int
    {
        return max(0, (int) $courseClass->capacity - $this->getOccupiedSeats($courseClass, $excludeStudyPlanId));
    }

    /**
     * Run all 5 KRS validation checks before adding a course class to a student's study plan.
     */
    public function validateAddClass(
        Student $student,
        AcademicPeriod $period,
        CourseClass $courseClass,
        ?StudyPlan $studyPlan = null,
    ): void {
        if (! $this->isWithinStudyPlanWindow($period)) {
            throw new AcademicException(__('academic.errors.study_plan_window_closed'));
        }

        // 1. Financial blocking check via AcademicBlockingService
        $clearance = $this->checkFinancialEligibility($student, $period);

        if (! $clearance['eligible']) {
            throw new AcademicException(__('academic.errors.krs_financially_blocked', [
                'reason' => (string) ($clearance['reason'] ?? ''),
            ]));
        }

        if ($courseClass->academic_period_id !== $period->getKey() || ! $courseClass->is_active) {
            throw new AcademicException(__('academic.errors.class_not_available_for_period'));
        }

        $courseClass->loadMissing('course');
        $course = $courseClass->course;

        if ($course === null) {
            throw new AcademicException(__('academic.errors.course_not_found'));
        }

        $existingItems = $studyPlan !== null
            ? StudyPlanItem::query()
                ->with(['courseClass.course', 'course'])
                ->where('study_plan_id', $studyPlan->getKey())
                ->get()
            : collect();

        // Prevent duplicate course selection in the same study plan.
        if ($existingItems->contains(static fn (StudyPlanItem $item): bool => $item->course_id === $course->getKey())) {
            throw new AcademicException(__('academic.errors.duplicate_course_in_study_plan', [
                'course' => $course->code.' — '.$course->name,
            ]));
        }

        // 2. Course prerequisite check
        $unmetPrerequisites = $this->getUnmetPrerequisites($student, $course, $period);

        if ($unmetPrerequisites !== []) {
            $first = $unmetPrerequisites[0];

            throw new AcademicException(__('academic.errors.prerequisite_not_met', [
                'course' => $course->code.' — '.$course->name,
                'prerequisite' => $first['course_code'].' — '.$first['course_name'],
                'min_grade_point' => number_format($first['min_grade_point'], 2),
            ]));
        }

        // 3. Max SKS cap based on previous semester IPS
        $maxCredits = $studyPlan !== null
            ? (int) $studyPlan->max_credits_allowed
            : $this->resolveMaxCredits($student, $period);

        $currentCredits = (int) $existingItems->sum('credits');
        $projectedCredits = $currentCredits + (int) $course->total_credits;

        if ($projectedCredits > $maxCredits) {
            throw new AcademicException(__('academic.errors.max_credits_exceeded', [
                'projected' => $projectedCredits,
                'max' => $maxCredits,
            ]));
        }

        // 4. Class seat capacity check
        $availableSeats = $this->getAvailableSeats($courseClass, $studyPlan?->getKey());

        if ($availableSeats <= 0) {
            throw new AcademicException(__('academic.errors.class_capacity_full', [
                'class' => $course->code.' ('.$courseClass->name.')',
            ]));
        }

        // 5. Schedule conflict detection
        $existingClasses = $existingItems
            ->pluck('courseClass')
            ->filter(static fn (mixed $item): bool => $item instanceof CourseClass)
            ->values();

        $conflict = $this->findScheduleConflict($courseClass, $existingClasses);

        if ($conflict !== null) {
            $conflict->loadMissing('course');

            throw new AcademicException(__('academic.errors.schedule_conflict', [
                'class' => $course->code.' ('.$courseClass->name.')',
                'conflict_class' => ($conflict->course?->code ?? '').' ('.$conflict->name.')',
                'schedule' => $conflict->schedule_label,
            ]));
        }
    }

    /**
     * Validate an entire study plan before submitting it to the Academic Advisor (PA).
     */
    public function validateSubmission(StudyPlan $studyPlan): void
    {
        $studyPlan->loadMissing(['student', 'academicPeriod', 'items.courseClass.course', 'items.course']);

        $student = $studyPlan->student;
        $period = $studyPlan->academicPeriod;

        if ($student === null || $period === null) {
            throw new AcademicException(__('academic.errors.invalid_study_plan_context'));
        }

        if (! $this->isWithinStudyPlanWindow($period)) {
            throw new AcademicException(__('academic.errors.study_plan_window_closed'));
        }

        $clearance = $this->checkFinancialEligibility($student, $period);

        if (! $clearance['eligible']) {
            throw new AcademicException(__('academic.errors.krs_financially_blocked', [
                'reason' => (string) ($clearance['reason'] ?? ''),
            ]));
        }

        if ($studyPlan->items->isEmpty()) {
            throw new AcademicException(__('academic.errors.study_plan_empty'));
        }

        $maxCredits = $this->resolveMaxCredits($student, $period);
        $totalCredits = (int) $studyPlan->items->sum('credits');

        if ($totalCredits > $maxCredits) {
            throw new AcademicException(__('academic.errors.max_credits_exceeded', [
                'projected' => $totalCredits,
                'max' => $maxCredits,
            ]));
        }

        $checkedClasses = collect();

        foreach ($studyPlan->items as $item) {
            $course = $item->course;
            $courseClass = $item->courseClass;

            if ($course === null || $courseClass === null) {
                throw new AcademicException(__('academic.errors.course_not_found'));
            }

            $unmet = $this->getUnmetPrerequisites($student, $course, $period);

            if ($unmet !== []) {
                $first = $unmet[0];

                throw new AcademicException(__('academic.errors.prerequisite_not_met', [
                    'course' => $course->code.' — '.$course->name,
                    'prerequisite' => $first['course_code'].' — '.$first['course_name'],
                    'min_grade_point' => number_format($first['min_grade_point'], 2),
                ]));
            }

            $conflict = $this->findScheduleConflict($courseClass, $checkedClasses);

            if ($conflict !== null) {
                $conflict->loadMissing('course');

                throw new AcademicException(__('academic.errors.schedule_conflict', [
                    'class' => $course->code.' ('.$courseClass->name.')',
                    'conflict_class' => ($conflict->course?->code ?? '').' ('.$conflict->name.')',
                    'schedule' => $conflict->schedule_label,
                ]));
            }

            $checkedClasses->push($courseClass);
        }
    }

    /**
     * Convert HH:MM or HH:MM:SS time strings into integer minutes from midnight for exact overlap comparison.
     */
    private function normalizeTimeToMinutes(string $time): int
    {
        $parts = explode(':', trim($time));
        $hours = (int) ($parts[0] ?? 0);
        $minutes = (int) ($parts[1] ?? 0);

        return ($hours * 60) + $minutes;
    }
}
