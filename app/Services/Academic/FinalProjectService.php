<?php

namespace App\Services\Academic;

use App\Enums\FinalProjectStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalProjectLog;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Manages compact thesis / final project administration: title proposals, supervisor/examiner plotting,
 * supervision date logs, and defense grade recording.
 */
class FinalProjectService
{
    public function __construct(
        private readonly GradeCalculationService $gradeCalculationService,
    ) {}

    /**
     * Submit a new thesis / final project title proposal for a student.
     */
    public function submitProposal(
        Student $student,
        AcademicPeriod $period,
        string $title,
        ?string $abstract = null,
    ): FinalProject {
        $normalizedTitle = trim($title);

        if ($normalizedTitle === '') {
            throw new AcademicException(__('academic.errors.final_project_title_required'));
        }

        return DB::transaction(function () use ($student, $period, $normalizedTitle, $abstract): FinalProject {
            $hasActiveProject = FinalProject::query()
                ->where('student_id', $student->getKey())
                ->whereIn('status', [
                    FinalProjectStatus::Proposed->value,
                    FinalProjectStatus::Approved->value,
                    FinalProjectStatus::InProgress->value,
                    FinalProjectStatus::Defended->value,
                    FinalProjectStatus::Passed->value,
                ])
                ->lockForUpdate()
                ->exists();

            if ($hasActiveProject) {
                throw new AcademicException(__('academic.errors.final_project_already_active'));
            }

            /** @var FinalProject $project */
            $project = FinalProject::query()->create([
                'student_id' => $student->getKey(),
                'academic_period_id' => $period->getKey(),
                'title' => $normalizedTitle,
                'abstract' => filled($abstract) ? trim((string) $abstract) : null,
                'status' => FinalProjectStatus::Proposed,
            ]);

            return $project->refresh();
        });
    }

    /**
     * Approve a thesis proposal and assign supervisors and defense examiners.
     */
    public function approveAndPlot(
        FinalProject $project,
        User $actor,
        int $firstSupervisorId,
        ?int $secondSupervisorId = null,
        ?int $firstExaminerId = null,
        ?int $secondExaminerId = null,
    ): FinalProject {
        return DB::transaction(function () use (
            $project,
            $actor,
            $firstSupervisorId,
            $secondSupervisorId,
            $firstExaminerId,
            $secondExaminerId,
        ): FinalProject {
            /** @var FinalProject $locked */
            $locked = FinalProject::query()
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === FinalProjectStatus::Passed) {
                throw new AcademicException(__('academic.errors.final_project_already_passed'));
            }

            if ($secondSupervisorId !== null && $secondSupervisorId === $firstSupervisorId) {
                throw new AcademicException(__('academic.errors.final_project_duplicate_supervisor'));
            }

            if ($firstExaminerId !== null && $secondExaminerId !== null && $firstExaminerId === $secondExaminerId) {
                throw new AcademicException(__('academic.errors.final_project_duplicate_examiner'));
            }

            $lecturerIds = array_values(array_filter([
                $firstSupervisorId,
                $secondSupervisorId,
                $firstExaminerId,
                $secondExaminerId,
            ]));

            $activeCount = Lecturer::query()
                ->withoutUnitScope()
                ->whereIn('id', $lecturerIds)
                ->where('is_active', true)
                ->count();

            if ($activeCount !== count(array_unique($lecturerIds))) {
                throw new AcademicException(__('academic.errors.final_project_invalid_lecturer'));
            }

            $nextStatus = in_array($locked->status, [FinalProjectStatus::Proposed, FinalProjectStatus::Rejected], true)
                ? FinalProjectStatus::Approved
                : $locked->status;

            $locked->forceFill([
                'first_supervisor_id' => $firstSupervisorId,
                'second_supervisor_id' => $secondSupervisorId,
                'first_examiner_id' => $firstExaminerId,
                'second_examiner_id' => $secondExaminerId,
                'status' => $nextStatus,
                'approved_by' => $actor->getKey(),
                'approved_at' => $locked->approved_at ?? now(),
                'rejection_note' => null,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Reject a proposed thesis title with an explanation note so the student can revise and resubmit.
     */
    public function rejectProposal(FinalProject $project, User $actor, string $note): FinalProject
    {
        $trimmedNote = trim($note);

        if ($trimmedNote === '') {
            throw new AcademicException(__('academic.errors.final_project_rejection_note_required'));
        }

        return DB::transaction(function () use ($project, $actor, $trimmedNote): FinalProject {
            /** @var FinalProject $locked */
            $locked = FinalProject::query()
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== FinalProjectStatus::Proposed) {
                throw new AcademicException(__('academic.errors.final_project_must_be_proposed'));
            }

            $locked->forceFill([
                'status' => FinalProjectStatus::Rejected,
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
                'rejection_note' => $trimmedNote,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Record a supervision date and summary note for an approved / in-progress thesis.
     */
    public function recordSupervisionLog(
        FinalProject $project,
        Lecturer $lecturer,
        string $guidanceDate,
        string $notes,
        bool $verified = true,
    ): FinalProjectLog {
        $trimmedNotes = trim($notes);

        if ($trimmedNotes === '') {
            throw new AcademicException(__('academic.errors.final_project_log_notes_required'));
        }

        return DB::transaction(function () use ($project, $lecturer, $guidanceDate, $trimmedNotes, $verified): FinalProjectLog {
            /** @var FinalProject $locked */
            $locked = FinalProject::query()
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [
                FinalProjectStatus::Approved,
                FinalProjectStatus::InProgress,
                FinalProjectStatus::Defended,
            ], true)) {
                throw new AcademicException(__('academic.errors.final_project_not_active_for_supervision'));
            }

            if (! $locked->isSupervisor($lecturer)) {
                throw new AcademicException(__('academic.errors.lecturer_not_assigned_supervisor'));
            }

            /** @var FinalProjectLog $log */
            $log = FinalProjectLog::query()->create([
                'final_project_id' => $locked->getKey(),
                'lecturer_id' => $lecturer->getKey(),
                'guidance_date' => $guidanceDate,
                'notes' => $trimmedNotes,
                'is_verified' => $verified,
                'verified_at' => $verified ? now() : null,
            ]);

            if ($locked->status === FinalProjectStatus::Approved) {
                $locked->forceFill(['status' => FinalProjectStatus::InProgress])->save();
            }

            return $log->refresh();
        });
    }

    /**
     * Verify a pending thesis supervision log entry.
     */
    public function verifySupervisionLog(FinalProjectLog $log, Lecturer $lecturer): FinalProjectLog
    {
        return DB::transaction(function () use ($log, $lecturer): FinalProjectLog {
            /** @var FinalProjectLog $locked */
            $locked = FinalProjectLog::query()
                ->with('finalProject')
                ->whereKey($log->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->finalProject === null || ! $locked->finalProject->isSupervisor($lecturer)) {
                throw new AcademicException(__('academic.errors.lecturer_not_assigned_supervisor'));
            }

            $locked->forceFill([
                'is_verified' => true,
                'verified_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Record the final thesis defense date and score, resolving the grade via institutional GradeScale.
     */
    public function recordDefenseGrade(
        FinalProject $project,
        float $numericScore,
        string $defenseDate,
        ?Lecturer $actingLecturer = null,
    ): FinalProject {
        $score = round($numericScore, 2);

        if ($score < 0.0 || $score > 100.0) {
            throw new AcademicException(__('academic.errors.final_project_invalid_score'));
        }

        return DB::transaction(function () use ($project, $score, $defenseDate, $actingLecturer): FinalProject {
            /** @var FinalProject $locked */
            $locked = FinalProject::query()
                ->with('student')
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [
                FinalProjectStatus::Approved,
                FinalProjectStatus::InProgress,
                FinalProjectStatus::Defended,
                FinalProjectStatus::Failed,
            ], true)) {
                throw new AcademicException(__('academic.errors.final_project_not_ready_for_defense'));
            }

            if ($actingLecturer !== null && ! $locked->involvesLecturer($actingLecturer)) {
                throw new AcademicException(__('academic.errors.lecturer_not_assigned_to_thesis'));
            }

            $scale = $this->gradeCalculationService->resolveGradeScale($score, $locked->student?->study_program_id);
            $isPassing = (bool) $scale->is_passing;

            $locked->forceFill([
                'defense_date' => $defenseDate,
                'final_score' => $score,
                'grade_letter' => $scale->grade_letter,
                'grade_point' => round((float) $scale->grade_point, 2),
                'is_passing' => $isPassing,
                'status' => $isPassing ? FinalProjectStatus::Passed : FinalProjectStatus::Failed,
            ])->save();

            return $locked->refresh();
        });
    }
}
