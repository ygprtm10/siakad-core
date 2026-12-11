<?php

namespace App\Services\Academic;

use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Handles Judicium (Yudisium) registration, clearance verification, and transactional graduation / DO finalization.
 */
class GraduationFinalizationService
{
    public function __construct(
        private readonly GraduationEligibilityService $eligibilityService,
        private readonly GradeCalculationService $gradeCalculationService,
    ) {}

    /**
     * Register or refresh a pending Judicium application for a student.
     */
    public function applyForJudicium(Student $student, AcademicPeriod $period): Graduation
    {
        return DB::transaction(function () use ($student, $period): Graduation {
            /** @var Graduation|null $existing */
            $existing = Graduation::query()
                ->where('student_id', $student->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->status === GraduationStatus::Approved) {
                throw new AcademicException(__('academic.errors.graduation_already_approved'));
            }

            $evaluation = $this->eligibilityService->evaluate($student, $existing, $period);

            if ($existing !== null) {
                $existing->forceFill([
                    'academic_period_id' => $period->getKey(),
                    'exit_type' => GraduationExitType::Graduated,
                    'status' => GraduationStatus::Pending,
                    'finance_cleared' => $evaluation['finance_cleared'],
                    'final_gpa' => $evaluation['cumulative_gpa'],
                    'total_credits' => $evaluation['earned_credits'],
                ])->save();

                return $existing->refresh();
            }

            /** @var Graduation $graduation */
            $graduation = Graduation::query()->create([
                'student_id' => $student->getKey(),
                'academic_period_id' => $period->getKey(),
                'exit_type' => GraduationExitType::Graduated,
                'status' => GraduationStatus::Pending,
                'library_cleared' => false,
                'finance_cleared' => $evaluation['finance_cleared'],
                'final_gpa' => $evaluation['cumulative_gpa'],
                'total_credits' => $evaluation['earned_credits'],
            ]);

            return $graduation->refresh();
        });
    }

    /**
     * Update manual library clearance and refresh finance clearance state on a pending Judicium record.
     */
    public function updateClearance(
        Graduation $graduation,
        bool $libraryCleared,
        ?string $notes = null,
    ): Graduation {
        return DB::transaction(function () use ($graduation, $libraryCleared, $notes): Graduation {
            /** @var Graduation $locked */
            $locked = Graduation::query()
                ->with(['student', 'academicPeriod'])
                ->whereKey($graduation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === GraduationStatus::Approved) {
                throw new AcademicException(__('academic.errors.graduation_already_approved'));
            }

            $locked->library_cleared = $libraryCleared;
            $evaluation = $locked->student !== null
                ? $this->eligibilityService->evaluate($locked->student, $locked, $locked->academicPeriod)
                : null;

            $locked->forceFill([
                'library_cleared' => $libraryCleared,
                'finance_cleared' => $evaluation !== null ? (bool) $evaluation['finance_cleared'] : $locked->finance_cleared,
                'final_gpa' => $evaluation !== null ? (float) $evaluation['cumulative_gpa'] : $locked->final_gpa,
                'total_credits' => $evaluation !== null ? (int) $evaluation['earned_credits'] : $locked->total_credits,
                'notes' => $notes !== null ? trim($notes) : $locked->notes,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Approve and finalize a Judicium or Drop-Out / Withdrawal record, transitioning StudentStatus transactionally.
     *
     * @param  array{
     *     exit_type?: GraduationExitType|string|null,
     *     decree_number?: string|null,
     *     decree_date?: string|null,
     *     graduation_date?: string|null,
     *     national_diploma_number?: string|null,
     *     library_cleared?: bool|null,
     *     notes?: string|null
     * }  $decreeData
     */
    public function approveAndFinalize(
        Graduation $graduation,
        User $actor,
        array $decreeData = [],
    ): Graduation {
        return DB::transaction(function () use ($graduation, $actor, $decreeData): Graduation {
            /** @var Graduation $locked */
            $locked = Graduation::query()
                ->with(['student', 'academicPeriod'])
                ->whereKey($graduation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === GraduationStatus::Approved) {
                throw new AcademicException(__('academic.errors.graduation_already_approved'));
            }

            $student = $locked->student;

            if ($student === null) {
                throw new AcademicException(__('academic.errors.graduation_student_not_found'));
            }

            $exitType = $locked->exit_type;
            if (array_key_exists('exit_type', $decreeData) && $decreeData['exit_type'] !== null) {
                $exitType = $decreeData['exit_type'] instanceof GraduationExitType
                    ? $decreeData['exit_type']
                    : GraduationExitType::from((string) $decreeData['exit_type']);
            }

            if (array_key_exists('library_cleared', $decreeData) && $decreeData['library_cleared'] !== null) {
                $locked->library_cleared = (bool) $decreeData['library_cleared'];
            }

            $decreeNumber = trim((string) ($decreeData['decree_number'] ?? $locked->decree_number ?? ''));
            $decreeDate = $decreeData['decree_date'] ?? $locked->decree_date?->toDateString();
            $graduationDate = $decreeData['graduation_date'] ?? $locked->graduation_date?->toDateString() ?? $decreeDate;
            $diplomaNumber = trim((string) ($decreeData['national_diploma_number'] ?? $locked->national_diploma_number ?? ''));

            if ($decreeNumber === '' || blank($decreeDate)) {
                throw new AcademicException(__('academic.errors.graduation_decree_required'));
            }

            if (blank($graduationDate)) {
                throw new AcademicException(__('academic.errors.graduation_date_required'));
            }

            $cumulative = $this->gradeCalculationService->calculateCumulativeGpa($student);
            $finalGpa = round((float) $cumulative['cumulative_gpa'], 2);
            $totalCredits = (int) $cumulative['earned_credits'];
            $financeCleared = false;

            if ($exitType === GraduationExitType::Graduated) {
                $evaluation = $this->eligibilityService->assertEligible($student, $locked, $locked->academicPeriod);
                $finalGpa = (float) $evaluation['cumulative_gpa'];
                $totalCredits = (int) $evaluation['earned_credits'];
                $financeCleared = (bool) $evaluation['finance_cleared'];

                if ($diplomaNumber === '') {
                    throw new AcademicException(__('academic.errors.graduation_diploma_number_required'));
                }
            } else {
                $evaluation = $this->eligibilityService->evaluate($student, $locked, $locked->academicPeriod);
                $financeCleared = (bool) $evaluation['finance_cleared'];
            }

            $locked->forceFill([
                'exit_type' => $exitType,
                'status' => GraduationStatus::Approved,
                'decree_number' => $decreeNumber,
                'decree_date' => $decreeDate,
                'graduation_date' => $graduationDate,
                'national_diploma_number' => $diplomaNumber !== '' ? $diplomaNumber : null,
                'library_cleared' => (bool) $locked->library_cleared,
                'finance_cleared' => $financeCleared,
                'final_gpa' => $finalGpa,
                'total_credits' => $totalCredits,
                'notes' => array_key_exists('notes', $decreeData)
                    ? (filled($decreeData['notes']) ? trim((string) $decreeData['notes']) : null)
                    : $locked->notes,
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
            ])->save();

            $student->forceFill([
                'status' => $exitType->toStudentStatus(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Reject a pending Judicium application with an administrative note.
     */
    public function rejectJudicium(Graduation $graduation, User $actor, string $notes): Graduation
    {
        $trimmed = trim($notes);

        if ($trimmed === '') {
            throw new AcademicException(__('academic.errors.graduation_rejection_note_required'));
        }

        return DB::transaction(function () use ($graduation, $actor, $trimmed): Graduation {
            /** @var Graduation $locked */
            $locked = Graduation::query()
                ->whereKey($graduation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === GraduationStatus::Approved) {
                throw new AcademicException(__('academic.errors.graduation_already_approved'));
            }

            $locked->forceFill([
                'status' => GraduationStatus::Rejected,
                'notes' => $trimmed,
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }
}
