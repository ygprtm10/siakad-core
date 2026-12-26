<?php

namespace App\Services\Academic;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\EvaluationResponse;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Settings\AcademicSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Compact static EDOM (Course Evaluation) service and KHS grade report access gate.
 */
class CourseEvaluationGateService
{
    public function __construct(
        private readonly AcademicSettings $academicSettings,
    ) {}

    /**
     * Evaluate EDOM completion and KHS unlock status for a student in a given academic period.
     *
     * @return array{
     *     required: bool,
     *     is_khs_unlocked: bool,
     *     total_classes: int,
     *     completed_classes: int,
     *     pending_class_ids: list<int>,
     *     pending_classes: Collection<int, CourseClass>
     * }
     */
    public function getEvaluationStatus(Student $student, AcademicPeriod $period): array
    {
        $required = (bool) $this->academicSettings->require_evaluation_for_grade_report;

        $enrolledClasses = StudyPlanItem::query()
            ->with(['courseClass.course', 'courseClass.lecturers'])
            ->whereHas('studyPlan', static fn ($query) => $query
                ->where('student_id', $student->getKey())
                ->where('academic_period_id', $period->getKey())
                ->where('status', StudyPlanStatus::Approved->value))
            ->get()
            ->pluck('courseClass')
            ->filter(static fn (mixed $class): bool => $class instanceof CourseClass)
            ->unique('id')
            ->values();

        $totalClasses = $enrolledClasses->count();

        if ($totalClasses === 0) {
            return [
                'required' => $required,
                'is_khs_unlocked' => true,
                'total_classes' => 0,
                'completed_classes' => 0,
                'pending_class_ids' => [],
                'pending_classes' => collect(),
            ];
        }

        $submittedClassIds = EvaluationResponse::query()
            ->where('academic_period_id', $period->getKey())
            ->where('student_id', $student->getKey())
            ->whereNotNull('submitted_at')
            ->whereIn('course_class_id', $enrolledClasses->pluck('id'))
            ->pluck('course_class_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $pendingClasses = $enrolledClasses
            ->reject(static fn (CourseClass $class): bool => in_array((int) $class->getKey(), $submittedClassIds, true))
            ->values();

        $completedCount = $totalClasses - $pendingClasses->count();
        $isUnlocked = ! $required || $pendingClasses->isEmpty();

        return [
            'required' => $required,
            'is_khs_unlocked' => $isUnlocked,
            'total_classes' => $totalClasses,
            'completed_classes' => $completedCount,
            'pending_class_ids' => $pendingClasses
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
            'pending_classes' => $pendingClasses,
        ];
    }

    /**
     * Determine whether the student is allowed to view their KHS (Grade Report) for the given period.
     */
    public function canAccessGradeReport(Student $student, AcademicPeriod $period): bool
    {
        return $this->getEvaluationStatus($student, $period)['is_khs_unlocked'];
    }

    /**
     * Assert that KHS viewing is unlocked for the student and period, throwing AcademicException if locked.
     */
    public function assertCanAccessGradeReport(Student $student, AcademicPeriod $period): void
    {
        $status = $this->getEvaluationStatus($student, $period);

        if (! $status['is_khs_unlocked']) {
            throw new AcademicException(__('academic.errors.khs_locked_pending_edom', [
                'pending' => count($status['pending_class_ids']),
                'total' => $status['total_classes'],
            ]));
        }
    }

    /**
     * Submit a compact static EDOM (Likert 1-5) evaluation for an enrolled course class.
     *
     * @param  array<int|string, int|string>  $answers  Map of question_id => rating (1..5)
     */
    public function submitEvaluation(
        Student $student,
        CourseClass $courseClass,
        array $answers,
        ?string $comment = null,
        ?Lecturer $lecturer = null,
    ): EvaluationResponse {
        return DB::transaction(function () use ($student, $courseClass, $answers, $comment, $lecturer): EvaluationResponse {
            Student::withoutUnitScope()->lockForUpdate()->findOrFail($student->getKey());
            if (EvaluationResponse::where('student_id', $student->id)
                ->where('course_class_id', $courseClass->id)
                ->where('academic_period_id', $courseClass->academic_period_id)
                ->whereNotNull('submitted_at')->exists()) {
                throw new AcademicException(__('academic.edom.already_sent'));
            }

            $isEnrolled = StudyPlanItem::query()
                ->where('course_class_id', $courseClass->getKey())
                ->whereHas('studyPlan', static fn ($query) => $query
                    ->where('student_id', $student->getKey())
                    ->where('academic_period_id', $courseClass->academic_period_id)
                    ->where('status', StudyPlanStatus::Approved->value))
                ->exists();

            if (! $isEnrolled) {
                throw new AcademicException(__('academic.errors.student_not_enrolled_in_class'));
            }

            $activeQuestions = EvaluationQuestion::query()->activeOrdered()->get();

            if ($activeQuestions->isEmpty()) {
                throw new AcademicException(__('academic.errors.no_active_edom_questions'));
            }

            $normalizedAnswers = [];

            foreach ($activeQuestions as $question) {
                $rawValue = $answers[$question->getKey()]
                    ?? $answers[(string) $question->getKey()]
                    ?? null;

                if ($rawValue === null || ! is_numeric($rawValue)) {
                    throw new AcademicException(__('academic.errors.edom_all_questions_required'));
                }

                $rating = (int) $rawValue;

                if ($rating < 1 || $rating > 5) {
                    throw new AcademicException(__('academic.errors.edom_invalid_likert_score'));
                }

                $normalizedAnswers[$question->getKey()] = $rating;
            }

            $averageScore = round(array_sum($normalizedAnswers) / count($normalizedAnswers), 2);

            $resolvedLecturer = $lecturer ?? $courseClass->lecturers()->first();

            /** @var EvaluationResponse $response */
            $response = EvaluationResponse::query()->updateOrCreate(
                [
                    'academic_period_id' => $courseClass->academic_period_id,
                    'student_id' => $student->getKey(),
                    'course_class_id' => $courseClass->getKey(),
                ],
                [
                    'lecturer_id' => $resolvedLecturer?->getKey(),
                    'answers' => $normalizedAnswers,
                    'average_score' => $averageScore,
                    'comment' => filled($comment) ? trim((string) $comment) : null,
                    'submitted_at' => now(),
                ],
            );

            return $response->refresh();
        });
    }
}
