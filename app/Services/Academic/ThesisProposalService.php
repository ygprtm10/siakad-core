<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Proposal Tugas Akhir:
 * option helpers, hierarchical unit resolution, transactional supervisor syncing,
 * proposal approval with mandatory start academic period, and lecturer advisee lookups.
 */
class ThesisProposalService
{
    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly SemesterStatusService $semesterStatusService,
    ) {}

    /**
     * Canonical thesis proposal types.
     *
     * @return array<string, string>
     */
    public static function thesisTypeOptions(): array
    {
        return [
            ThesisProposal::TYPE_SKRIPSI => __('academic.thesis_proposals.types.skripsi'),
            ThesisProposal::TYPE_TUGAS_AKHIR => __('academic.thesis_proposals.types.tugas_akhir'),
            ThesisProposal::TYPE_TESIS => __('academic.thesis_proposals.types.tesis'),
            ThesisProposal::TYPE_DISERTASI => __('academic.thesis_proposals.types.disertasi'),
        ];
    }

    /**
     * Resolve localized display label for a thesis type key.
     */
    public static function thesisTypeLabel(?string $type): string
    {
        $options = self::thesisTypeOptions();

        if ($type === null || $type === '') {
            return $options[ThesisProposal::TYPE_SKRIPSI];
        }

        return $options[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * Canonical proposal submission status options.
     *
     * @return array<string, string>
     */
    public static function proposalStatusOptions(): array
    {
        return [
            ThesisProposal::STATUS_ACTIVE => __('academic.thesis_proposals.statuses.active'),
            ThesisProposal::STATUS_APPROVED => __('academic.thesis_proposals.statuses.approved'),
            ThesisProposal::STATUS_REJECTED => __('academic.thesis_proposals.statuses.rejected'),
            ThesisProposal::STATUS_REVISED => __('academic.thesis_proposals.statuses.revised'),
            ThesisProposal::STATUS_CANCELLED => __('academic.thesis_proposals.statuses.cancelled'),
        ];
    }

    /**
     * Resolve localized display label for a proposal status.
     */
    public static function proposalStatusLabel(?string $status): string
    {
        $options = self::proposalStatusOptions();

        if ($status === null || $status === '') {
            return '-';
        }

        return $options[$status] ?? ucfirst($status);
    }

    /**
     * Resolve Filament badge color for a proposal status.
     */
    public static function proposalStatusColor(?string $status): string
    {
        return match ($status) {
            ThesisProposal::STATUS_APPROVED => 'success',
            ThesisProposal::STATUS_ACTIVE => 'info',
            ThesisProposal::STATUS_REVISED => 'warning',
            ThesisProposal::STATUS_REJECTED, ThesisProposal::STATUS_CANCELLED => 'danger',
            default => 'gray',
        };
    }

    /**
     * Supervisor assignment filter options for Laporan Proposal Tugas Akhir.
     *
     * @return array<string, string>
     */
    public static function supervisorFilterOptions(): array
    {
        return [
            'assigned' => __('academic.thesis_proposals.supervisor_filters.assigned'),
            'unassigned' => __('academic.thesis_proposals.supervisor_filters.unassigned'),
        ];
    }

    /**
     * Searchable student dropdown options keyed by student ID.
     *
     * @return array<int, string>
     */
    public function getStudentOptions(?int $includeStudentId = null): array
    {
        $students = Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->orderBy('nim')
            ->get();

        $options = [];

        foreach ($students as $student) {
            $programLabel = $student->studyProgram instanceof StudyProgram
                ? ' — '.$student->studyProgram->formatted_name
                : '';

            $options[(int) $student->getKey()] = sprintf(
                '%s - %s%s',
                (string) $student->nim,
                (string) $student->full_name,
                $programLabel,
            );
        }

        if ($includeStudentId !== null && ! array_key_exists($includeStudentId, $options)) {
            $student = Student::query()->withoutUnitScope()->with('studyProgram')->find($includeStudentId);
            if ($student instanceof Student) {
                $options[(int) $student->getKey()] = sprintf(
                    '%s - %s',
                    (string) $student->nim,
                    (string) $student->full_name,
                );
            }
        }

        return $options;
    }

    /**
     * Searchable lecturer dropdown options keyed by academic_lecturers.id.
     *
     * @return array<int, string>
     */
    public function getLecturerOptions(): array
    {
        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->orderBy('full_name')
            ->get();

        $options = [];

        foreach ($lecturers as $lecturer) {
            $identifier = filled($lecturer->nip)
                ? (string) $lecturer->nip
                : (filled($lecturer->nidn) ? (string) $lecturer->nidn : (string) $lecturer->getKey());

            $options[(int) $lecturer->getKey()] = sprintf(
                '%s - %s',
                $identifier,
                $lecturer->full_name_with_titles,
            );
        }

        return $options;
    }

    /**
     * Academic period dropdown options ordered latest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->semesterStatusService->getAcademicPeriodOptions();
    }

    /**
     * Distinct student cohort / entry year options ordered descending.
     *
     * @return array<string, string>
     */
    public function getEntryYearOptions(): array
    {
        return $this->semesterStatusService->getEntryYearOptions();
    }

    /**
     * Hierarchical Unit Kerja / Program Studi filter options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve the default root University unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        $options = $this->getUnitFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : 'university:1';
    }

    /**
     * Resolve human-readable unit label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        if (blank($unitKey)) {
            return '-';
        }

        $meta = $this->studyProgramSettingService->buildUnitMetadataMap();

        if (isset($meta[(string) $unitKey]['label'])) {
            return (string) $meta[(string) $unitKey]['label'];
        }

        $options = $this->getUnitFilterOptions();

        return trim(ltrim((string) ($options[(string) $unitKey] ?? '-'), '— '));
    }

    /**
     * Resolve all leaf study program IDs under a selected hierarchical unit key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIds(?string $unitKey): array
    {
        if (blank($unitKey)) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->orderBy('code')
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return $this->semesterStatusService->resolveLeafStudyProgramIds((string) $unitKey);
    }

    /**
     * Resolve the selected unit key and all descendant unit keys for ThesisProposalStageRule filtering.
     * Supports both StudyProgramSettingService keys ('university:1', 'faculty:1', 'study_program:2')
     * and short aliases ('university', 'program:2').
     *
     * @return list<string>
     */
    public function resolveStageRuleUnitKeys(?string $unitKey): array
    {
        if (blank($unitKey)) {
            return [];
        }

        $normalized = trim((string) $unitKey);

        if ($normalized === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY || str_starts_with($normalized, AcademicUnitSetting::UNIT_TYPE_UNIVERSITY.':')) {
            $keys = [$normalized, AcademicUnitSetting::UNIT_TYPE_UNIVERSITY];

            $facultyIds = Faculty::query()->pluck('id');
            foreach ($facultyIds as $facultyId) {
                $keys[] = StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, (int) $facultyId);
            }

            $programIds = StudyProgram::query()->withoutUnitScope()->pluck('id');
            foreach ($programIds as $programId) {
                $pid = (int) $programId;
                $keys[] = StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $pid);
                $keys[] = 'program:'.$pid;
            }

            return array_values(array_unique($keys));
        }

        if (str_starts_with($normalized, AcademicUnitSetting::UNIT_TYPE_FACULTY.':')) {
            $facultyId = (int) substr($normalized, strlen(AcademicUnitSetting::UNIT_TYPE_FACULTY.':'));
            $keys = [$normalized];

            $programIds = StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $facultyId)
                ->pluck('id');

            foreach ($programIds as $programId) {
                $pid = (int) $programId;
                $keys[] = StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $pid);
                $keys[] = 'program:'.$pid;
            }

            return array_values(array_unique($keys));
        }

        if (str_starts_with($normalized, AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM.':')) {
            $programId = (int) substr($normalized, strlen(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM.':'));

            return [$normalized, 'program:'.$programId];
        }

        if (str_starts_with($normalized, 'program:')) {
            $programId = (int) substr($normalized, strlen('program:'));

            return [
                $normalized,
                StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $programId),
            ];
        }

        return [$normalized];
    }

    /**
     * Replace thesis_proposal_supervisors transactionally in sequential sort_order (1, 2, ...),
     * skipping blank rows and deduplicating by employee_id.
     *
     * @param  array<int|string, mixed>  $supervisorRows
     */
    public function syncSupervisors(ThesisProposal $proposal, array $supervisorRows): void
    {
        $orderedEmployeeIds = [];

        foreach ($supervisorRows as $row) {
            $employeeId = is_array($row) ? ($row['employee_id'] ?? null) : $row;

            if (! is_numeric($employeeId) || (int) $employeeId <= 0) {
                continue;
            }

            $intId = (int) $employeeId;
            if (! in_array($intId, $orderedEmployeeIds, true)) {
                $orderedEmployeeIds[] = $intId;
            }
        }

        DB::transaction(function () use ($proposal, $orderedEmployeeIds): void {
            ThesisProposalSupervisor::query()
                ->where('thesis_proposal_id', $proposal->getKey())
                ->delete();

            $order = 1;
            foreach ($orderedEmployeeIds as $employeeId) {
                ThesisProposalSupervisor::query()->create([
                    'thesis_proposal_id' => $proposal->getKey(),
                    'employee_id' => $employeeId,
                    'sort_order' => $order++,
                ]);
            }
        });
    }

    /**
     * Approve a thesis proposal transactionally after validating the mandatory start academic period.
     */
    public function approveProposal(ThesisProposal $proposal, int $startPeriodId, ?int $userId): ThesisProposal
    {
        $periodExists = AcademicPeriod::query()->whereKey($startPeriodId)->exists();

        if (! $periodExists) {
            throw ValidationException::withMessages([
                'start_academic_period_id' => __('academic.thesis_proposals.validation.start_period_invalid'),
            ]);
        }

        return DB::transaction(function () use ($proposal, $startPeriodId, $userId): ThesisProposal {
            $locked = ThesisProposal::query()
                ->whereKey($proposal->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'start_academic_period_id' => $startPeriodId,
                'status' => ThesisProposal::STATUS_APPROVED,
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            return $locked->fresh(['student.studyProgram', 'startAcademicPeriod', 'approvedByUser', 'supervisors.lecturer']) ?? $locked;
        });
    }

    /**
     * Return view-ready advisee rows for active/approved ThesisProposal records advised by a lecturer.
     *
     * @return list<array{
     *     no: int,
     *     nim: string,
     *     student_name: string,
     *     study_program: string,
     *     title: string,
     *     role_label: string,
     *     status_label: string
     * }>
     */
    public function getLecturerAdviseeList(int $employeeId): array
    {
        if ($employeeId <= 0) {
            return [];
        }

        $assignments = ThesisProposalSupervisor::query()
            ->with(['proposal.student.studyProgram'])
            ->where('employee_id', $employeeId)
            ->whereHas('proposal', static fn ($query) => $query->whereIn('status', [
                ThesisProposal::STATUS_ACTIVE,
                ThesisProposal::STATUS_APPROVED,
            ]))
            ->orderByDesc('id')
            ->get();

        $rows = [];
        $no = 1;

        foreach ($assignments as $assignment) {
            $proposal = $assignment->proposal;
            $student = $proposal?->student;

            if (! $proposal instanceof ThesisProposal || ! $student instanceof Student) {
                continue;
            }

            $rows[] = [
                'no' => $no++,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'title' => (string) $proposal->title,
                'role_label' => __('academic.thesis_proposals.supervisor_role', ['number' => (int) $assignment->sort_order]),
                'status_label' => self::proposalStatusLabel((string) $proposal->status),
            ];
        }

        return $rows;
    }

    /**
     * Format a date using localized short month name (e.g. "25 Des 2026" in id).
     */
    public function formatDateShort(?Carbon $date): string
    {
        if ($date === null) {
            return '-';
        }

        return $date->copy()->locale(app()->getLocale())->translatedFormat('d M Y');
    }

    /**
     * Format a date using localized full month name (e.g. "25 Desember 2026" in id).
     */
    public function formatDateLong(?Carbon $date): string
    {
        if ($date === null) {
            return '-';
        }

        return $date->copy()->locale(app()->getLocale())->translatedFormat('d F Y');
    }

    /**
     * Derive a student's 4-digit entry year safely from cohort_year or entry_period_code.
     */
    public function formatStudentEntryYear(?Student $student): string
    {
        if (! $student instanceof Student) {
            return '-';
        }

        if ($student->cohort_year !== null && (int) $student->cohort_year > 0) {
            return (string) $student->cohort_year;
        }

        if (filled($student->entry_period_code) && preg_match('/^(\d{4})/', (string) $student->entry_period_code, $matches) === 1) {
            return $matches[1];
        }

        return '-';
    }
}
