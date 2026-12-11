<?php

namespace App\Services\Academic;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Transaction- and lock-safe orchestration service for student KRS selection and Academic Advisor (PA) approval.
 */
class StudyPlanService
{
    public function __construct(
        private readonly StudyPlanValidationService $validationService,
        private readonly GradeCalculationService $gradeCalculationService,
    ) {}

    /**
     * Retrieve or initialize a draft Study Plan (KRS) for a student in the given academic period.
     */
    public function getOrCreateDraft(Student $student, AcademicPeriod $period): StudyPlan
    {
        $maxCredits = $this->validationService->resolveMaxCredits($student, $period);

        /** @var StudyPlan $studyPlan */
        $studyPlan = StudyPlan::query()->firstOrCreate(
            [
                'student_id' => $student->getKey(),
                'academic_period_id' => $period->getKey(),
            ],
            [
                'max_credits_allowed' => $maxCredits,
                'total_credits' => 0,
                'status' => StudyPlanStatus::Draft,
            ],
        );

        if ($studyPlan->isEditableByStudent() && (int) $studyPlan->max_credits_allowed !== $maxCredits) {
            $studyPlan->forceFill(['max_credits_allowed' => $maxCredits])->save();
        }

        return $studyPlan->refresh();
    }

    /**
     * Add a course class to a student's KRS inside a transaction with pessimistic locking on class capacity.
     */
    public function addCourseClass(Student $student, AcademicPeriod $period, CourseClass $courseClass): StudyPlanItem
    {
        return DB::transaction(function () use ($student, $period, $courseClass): StudyPlanItem {
            /** @var CourseClass $lockedClass */
            $lockedClass = CourseClass::query()
                ->withoutUnitScope()
                ->with('course')
                ->whereKey($courseClass->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $studyPlan = $this->getOrCreateDraft($student, $period);

            /** @var StudyPlan $lockedPlan */
            $lockedPlan = StudyPlan::query()
                ->whereKey($studyPlan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedPlan->isEditableByStudent()) {
                throw new AcademicException(__('academic.errors.study_plan_not_editable'));
            }

            $this->validationService->validateAddClass($student, $period, $lockedClass, $lockedPlan);

            /** @var StudyPlanItem $item */
            $item = StudyPlanItem::query()->create([
                'study_plan_id' => $lockedPlan->getKey(),
                'course_class_id' => $lockedClass->getKey(),
                'course_id' => $lockedClass->course_id,
                'credits' => (int) $lockedClass->course->total_credits,
            ]);

            $this->recalculateTotalCredits($lockedPlan);

            return $item->refresh();
        });
    }

    /**
     * Remove a selected course class from a Draft or Rejected study plan.
     */
    public function removeCourseClass(StudyPlan $studyPlan, CourseClass $courseClass): StudyPlan
    {
        return DB::transaction(function () use ($studyPlan, $courseClass): StudyPlan {
            /** @var StudyPlan $lockedPlan */
            $lockedPlan = StudyPlan::query()
                ->whereKey($studyPlan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedPlan->isEditableByStudent()) {
                throw new AcademicException(__('academic.errors.study_plan_not_editable'));
            }

            StudyPlanItem::query()
                ->where('study_plan_id', $lockedPlan->getKey())
                ->where('course_class_id', $courseClass->getKey())
                ->delete();

            return $this->recalculateTotalCredits($lockedPlan);
        });
    }

    /**
     * Submit a Draft or Rejected study plan to the Academic Advisor (PA) after full validation.
     */
    public function submit(StudyPlan $studyPlan): StudyPlan
    {
        return DB::transaction(function () use ($studyPlan): StudyPlan {
            /** @var StudyPlan $lockedPlan */
            $lockedPlan = StudyPlan::query()
                ->with(['student', 'academicPeriod', 'items'])
                ->whereKey($studyPlan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedPlan->isEditableByStudent()) {
                throw new AcademicException(__('academic.errors.study_plan_cannot_submit'));
            }

            $maxCredits = $this->validationService->resolveMaxCredits(
                $lockedPlan->student,
                $lockedPlan->academicPeriod,
            );

            $lockedPlan->forceFill(['max_credits_allowed' => $maxCredits])->save();

            $this->validationService->validateSubmission($lockedPlan);

            $lockedPlan->forceFill([
                'total_credits' => (int) $lockedPlan->items()->sum('credits'),
                'status' => StudyPlanStatus::Submitted,
                'submitted_at' => now(),
                'rejection_note' => null,
            ])->save();

            return $lockedPlan->refresh();
        });
    }

    /**
     * Approve a submitted study plan as Academic Advisor (PA) or authorized academic operator, and sync AKM.
     */
    public function approve(StudyPlan $studyPlan, User $approver): StudyPlan
    {
        return DB::transaction(function () use ($studyPlan, $approver): StudyPlan {
            /** @var StudyPlan $lockedPlan */
            $lockedPlan = StudyPlan::query()
                ->with(['student', 'academicPeriod'])
                ->whereKey($studyPlan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPlan->status !== StudyPlanStatus::Submitted) {
                throw new AcademicException(__('academic.errors.study_plan_must_be_submitted'));
            }

            $lockedPlan->forceFill([
                'status' => StudyPlanStatus::Approved,
                'approved_by' => $approver->getKey(),
                'approved_at' => now(),
                'rejection_note' => null,
            ])->save();

            if ($lockedPlan->student !== null && $lockedPlan->academicPeriod !== null) {
                $this->gradeCalculationService->syncStudentActivity(
                    $lockedPlan->student,
                    $lockedPlan->academicPeriod,
                );
            }

            return $lockedPlan->refresh();
        });
    }

    /**
     * Reject a submitted study plan with a mandatory revision note so the student can revise and resubmit.
     */
    public function reject(StudyPlan $studyPlan, User $approver, string $rejectionNote): StudyPlan
    {
        $note = trim($rejectionNote);

        if ($note === '') {
            throw new AcademicException(__('academic.errors.rejection_note_required'));
        }

        return DB::transaction(function () use ($studyPlan, $note): StudyPlan {
            /** @var StudyPlan $lockedPlan */
            $lockedPlan = StudyPlan::query()
                ->whereKey($studyPlan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPlan->status !== StudyPlanStatus::Submitted) {
                throw new AcademicException(__('academic.errors.study_plan_must_be_submitted'));
            }

            $lockedPlan->forceFill([
                'status' => StudyPlanStatus::Rejected,
                'approved_by' => null,
                'approved_at' => null,
                'rejection_note' => $note,
            ])->save();

            return $lockedPlan->refresh();
        });
    }

    /**
     * Recalculate and persist total_credits on a study plan header.
     */
    private function recalculateTotalCredits(StudyPlan $studyPlan): StudyPlan
    {
        $total = (int) StudyPlanItem::query()
            ->where('study_plan_id', $studyPlan->getKey())
            ->sum('credits');

        $studyPlan->forceFill(['total_credits' => $total])->save();

        return $studyPlan->refresh();
    }
}
