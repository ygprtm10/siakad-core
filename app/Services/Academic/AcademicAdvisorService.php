<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentConsultationNote;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business logic service for SIM Akademik Perkuliahan > Administrasi > Pembimbing Akademik
 * (list-mhspa): bulk KRS transitions, bulk/inline academic advisor assignments, and
 * Biodata Singkat consultation notes synchronization.
 */
class AcademicAdvisorService
{
    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
    ) {}

    /**
     * Map canonical AKM status slug to compact SEVIMA status short code.
     */
    public static function statusShortCode(string $status): string
    {
        return match ($status) {
            StudentSemesterStatus::STATUS_ACTIVE => 'A',
            StudentSemesterStatus::STATUS_INACTIVE => 'N',
            StudentSemesterStatus::STATUS_LEAVE => 'C',
            StudentSemesterStatus::STATUS_DOUBLE_DEGREE => 'DD',
            StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => 'KM',
            StudentSemesterStatus::STATUS_DROPOUT => 'DO',
            StudentSemesterStatus::STATUS_WITHDRAWN => 'K',
            StudentSemesterStatus::STATUS_GRADUATED => 'L',
            default => strtoupper(substr($status, 0, 2)) ?: 'N',
        };
    }

    /**
     * Filter options for Status Pembimbing (PA).
     *
     * @return array<string, string>
     */
    public static function advisorStatusFilterOptions(): array
    {
        return [
            'assigned' => __('academic.administrasi.academic_advisor.filters.advisor_status_options.assigned'),
            'unassigned' => __('academic.administrasi.academic_advisor.filters.advisor_status_options.unassigned'),
        ];
    }

    /**
     * Filter options for Status KRS.
     *
     * @return array<string, string>
     */
    public static function krsStatusFilterOptions(): array
    {
        return [
            StudentSemesterStatus::KRS_NOT_SUBMITTED => __('academic.administrasi.semester_status.krs_statuses.not_submitted'),
            StudentSemesterStatus::KRS_PENDING => __('academic.administrasi.semester_status.krs_statuses.pending'),
            StudentSemesterStatus::KRS_APPROVED => __('academic.administrasi.semester_status.krs_statuses.approved'),
        ];
    }

    /**
     * Filter options for Status Data (AKM validity / study duration checks).
     *
     * @return array<string, string>
     */
    public static function dataStatusFilterOptions(): array
    {
        return [
            'valid' => __('academic.administrasi.academic_advisor.filters.data_status_options.valid'),
            'akm_mismatch' => __('academic.administrasi.academic_advisor.filters.data_status_options.akm_mismatch'),
            'exceeding_limit' => __('academic.administrasi.academic_advisor.filters.data_status_options.exceeding_limit'),
        ];
    }

    /**
     * Return active lecturers/employees formatted as "NIP - Full Name With Titles".
     *
     * @return array<int, string>
     */
    public function getActiveLecturerOptions(): array
    {
        return Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatAdvisorLabel($employee),
            ])
            ->all();
    }

    /**
     * Format an advisor employee as "NIP - Full Name With Titles".
     */
    public function formatAdvisorLabel(?Employee $employee, ?string $fallbackName = null): string
    {
        if (! $employee instanceof Employee) {
            return filled($fallbackName) ? trim((string) $fallbackName) : '';
        }

        $identifier = trim((string) ($employee->nip ?: $employee->nidn ?: ''));
        $name = trim((string) $employee->full_name_with_titles);

        if ($identifier !== '' && $name !== '') {
            return "{$identifier} - {$name}";
        }

        return $name !== '' ? $name : $identifier;
    }

    /**
     * Determine whether KRS submission/approval is blocked because the academic period
     * exceeds the student's study program inactive/closing period.
     */
    public function isBlockedByInactiveProgramPeriod(StudentSemesterStatus $status): bool
    {
        $status->loadMissing(['student.studyProgram', 'academicPeriod']);

        $program = $status->student?->studyProgram;
        $period = $status->academicPeriod;

        if ($program === null || ! $period instanceof AcademicPeriod) {
            return false;
        }

        $periodCode = trim((string) $period->code);

        if ($periodCode === '') {
            return false;
        }

        $inactiveCode = null;

        foreach (['inactive_period_code', 'closed_period_code', 'non_active_period_code'] as $column) {
            $value = $program->getAttribute($column);
            if (filled($value)) {
                $inactiveCode = trim((string) $value);
                break;
            }
        }

        if ($inactiveCode === null) {
            $inactivePeriodId = $program->getAttribute('inactive_period_id');
            if (is_numeric($inactivePeriodId)) {
                $resolved = AcademicPeriod::query()->whereKey((int) $inactivePeriodId)->value('code');
                if (filled($resolved)) {
                    $inactiveCode = trim((string) $resolved);
                }
            }
        }

        if ($inactiveCode === null || $inactiveCode === '') {
            return false;
        }

        return strcmp($periodCode, $inactiveCode) > 0;
    }

    /**
     * Bulk action: Ajukan KRS on selected StudentSemesterStatus IDs.
     *
     * @param  list<int>  $ids
     * @return array{updated: int, skipped: int, blocked_by_program: int}
     */
    public function bulkSubmitKrs(array $ids): array
    {
        $cleanIds = $this->normalizeIds($ids);

        if ($cleanIds === []) {
            return ['updated' => 0, 'skipped' => 0, 'blocked_by_program' => 0];
        }

        return DB::transaction(function () use ($cleanIds): array {
            $rows = StudentSemesterStatus::query()
                ->with(['student.studyProgram', 'academicPeriod'])
                ->whereIn('id', $cleanIds)
                ->get();

            $updated = 0;
            $skipped = 0;
            $blocked = 0;

            foreach ($rows as $row) {
                if ($this->isBlockedByInactiveProgramPeriod($row)) {
                    $skipped++;
                    $blocked++;
                    continue;
                }

                if ((bool) $row->is_krs_approved || (string) $row->krs_status === StudentSemesterStatus::KRS_APPROVED) {
                    if (! (bool) $row->is_krs_submitted) {
                        $row->is_krs_submitted = true;
                        $row->save();
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                $row->is_krs_submitted = true;
                $row->krs_status = StudentSemesterStatus::KRS_PENDING;
                $row->save();
                $updated++;
            }

            return [
                'updated' => $updated,
                'skipped' => $skipped,
                'blocked_by_program' => $blocked,
            ];
        });
    }

    /**
     * Bulk action: Batalkan Pengajuan KRS on selected StudentSemesterStatus IDs.
     *
     * @param  list<int>  $ids
     * @return array{updated: int, skipped: int}
     */
    public function bulkCancelSubmitKrs(array $ids): array
    {
        $cleanIds = $this->normalizeIds($ids);

        if ($cleanIds === []) {
            return ['updated' => 0, 'skipped' => 0];
        }

        return DB::transaction(function () use ($cleanIds): array {
            $rows = StudentSemesterStatus::query()
                ->whereIn('id', $cleanIds)
                ->get();

            $updated = 0;
            $skipped = 0;

            foreach ($rows as $row) {
                if ((bool) $row->is_krs_approved || (string) $row->krs_status === StudentSemesterStatus::KRS_APPROVED) {
                    $skipped++;
                    continue;
                }

                if (! (bool) $row->is_krs_submitted && (string) $row->krs_status === StudentSemesterStatus::KRS_NOT_SUBMITTED) {
                    $skipped++;
                    continue;
                }

                $row->is_krs_submitted = false;
                $row->is_krs_approved = false;
                $row->krs_status = StudentSemesterStatus::KRS_NOT_SUBMITTED;
                $row->save();
                $updated++;
            }

            return [
                'updated' => $updated,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Bulk action: Setujui KRS on selected StudentSemesterStatus IDs.
     *
     * @param  list<int>  $ids
     * @return array{updated: int, skipped: int, blocked_by_program: int}
     */
    public function bulkApproveKrs(array $ids): array
    {
        $cleanIds = $this->normalizeIds($ids);

        if ($cleanIds === []) {
            return ['updated' => 0, 'skipped' => 0, 'blocked_by_program' => 0];
        }

        return DB::transaction(function () use ($cleanIds): array {
            $rows = StudentSemesterStatus::query()
                ->with(['student.studyProgram', 'academicPeriod'])
                ->whereIn('id', $cleanIds)
                ->get();

            $updated = 0;
            $skipped = 0;
            $blocked = 0;

            foreach ($rows as $row) {
                if ($this->isBlockedByInactiveProgramPeriod($row)) {
                    $skipped++;
                    $blocked++;
                    continue;
                }

                $row->is_krs_submitted = true;
                $row->is_krs_approved = true;
                $row->krs_status = StudentSemesterStatus::KRS_APPROVED;

                if ((string) $row->status === StudentSemesterStatus::STATUS_INACTIVE) {
                    $row->status = StudentSemesterStatus::STATUS_ACTIVE;
                    $row->status_code = StudentSemesterStatus::statusSlugToCode(StudentSemesterStatus::STATUS_ACTIVE);
                }

                $row->save();

                $this->syncEnrollmentKrsStatus(
                    (int) $row->student_id,
                    (int) $row->ref_academic_period_id,
                    LectureClassEnrollment::KRS_STATUS_APPROVED,
                );

                $updated++;
            }

            return [
                'updated' => $updated,
                'skipped' => $skipped,
                'blocked_by_program' => $blocked,
            ];
        });
    }

    /**
     * Bulk action: Batalkan KRS (cancel approval) on selected StudentSemesterStatus IDs.
     *
     * @param  list<int>  $ids
     * @return array{updated: int, skipped: int}
     */
    public function bulkCancelApproveKrs(array $ids): array
    {
        $cleanIds = $this->normalizeIds($ids);

        if ($cleanIds === []) {
            return ['updated' => 0, 'skipped' => 0];
        }

        return DB::transaction(function () use ($cleanIds): array {
            $rows = StudentSemesterStatus::query()
                ->whereIn('id', $cleanIds)
                ->get();

            $updated = 0;
            $skipped = 0;

            foreach ($rows as $row) {
                if (! (bool) $row->is_krs_approved && (string) $row->krs_status !== StudentSemesterStatus::KRS_APPROVED) {
                    $skipped++;
                    continue;
                }

                $keepSubmitted = (bool) $row->is_krs_submitted;
                $row->is_krs_approved = false;
                $row->is_krs_submitted = $keepSubmitted;
                $row->krs_status = $keepSubmitted
                    ? StudentSemesterStatus::KRS_PENDING
                    : StudentSemesterStatus::KRS_NOT_SUBMITTED;
                $row->save();

                $this->syncEnrollmentKrsStatus(
                    (int) $row->student_id,
                    (int) $row->ref_academic_period_id,
                    LectureClassEnrollment::KRS_STATUS_PENDING,
                );

                $updated++;
            }

            return [
                'updated' => $updated,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Bulk action: Set Pembimbing Akademik (Dosen, Nomor SK, Tanggal SK) on selected rows
     * AND synchronize the default academic advisor on each student master record.
     *
     * @param  list<int>  $ids
     */
    public function bulkAssignAdvisor(array $ids, int $employeeId, ?string $skNumber, ?string $skDate): int
    {
        $cleanIds = $this->normalizeIds($ids);

        if ($cleanIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($cleanIds, $employeeId, $skNumber, $skDate): int {
            $employee = Employee::query()->withoutUnitScope()->findOrFail($employeeId);
            $normalizedSkNumber = filled($skNumber) ? trim((string) $skNumber) : null;
            $normalizedSkDate = $this->normalizeDate($skDate);

            $rows = StudentSemesterStatus::query()
                ->whereIn('id', $cleanIds)
                ->get();

            $studentIds = [];
            $updated = 0;

            foreach ($rows as $row) {
                $row->advisor_employee_id = (int) $employee->getKey();
                $row->academic_advisor_id = $employee->user_id;
                $row->advisor_sk_number = $normalizedSkNumber;
                $row->advisor_sk_date = $normalizedSkDate;
                $row->save();

                $studentIds[] = (int) $row->student_id;
                $updated++;
            }

            $uniqueStudentIds = array_values(array_unique($studentIds));

            if ($uniqueStudentIds !== []) {
                $studentUpdate = ['advisor_lecturer_id' => (int) $employee->getKey()];

                if (Schema::hasColumn('academic_students', 'academic_advisor_id')) {
                    $studentUpdate['academic_advisor_id'] = (int) $employee->getKey();
                }

                Student::query()
                    ->withoutUnitScope()
                    ->whereIn('id', $uniqueStudentIds)
                    ->update($studentUpdate);
            }

            return $updated;
        });
    }

    /**
     * Inline row edit modal: update max_credit_limit, academic advisor, No. SK, and Tgl. SK.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRowInline(StudentSemesterStatus $record, array $data): void
    {
        DB::transaction(function () use ($record, $data): void {
            $maxCreditLimit = isset($data['max_credit_limit']) && is_numeric($data['max_credit_limit'])
                ? max(0, min(30, (int) $data['max_credit_limit']))
                : (int) $record->max_credit_limit;

            $newAdvisorEmployeeId = filled($data['advisor_employee_id'] ?? null)
                ? (int) $data['advisor_employee_id']
                : null;

            $advisorChanged = (int) ($record->advisor_employee_id ?? 0) !== (int) ($newAdvisorEmployeeId ?? 0);

            $record->max_credit_limit = $maxCreditLimit;
            $record->advisor_sk_number = filled($data['advisor_sk_number'] ?? null)
                ? trim((string) $data['advisor_sk_number'])
                : null;
            $record->advisor_sk_date = $this->normalizeDate($data['advisor_sk_date'] ?? null);

            if ($advisorChanged) {
                if ($newAdvisorEmployeeId !== null) {
                    $employee = Employee::query()->withoutUnitScope()->find($newAdvisorEmployeeId);
                    $record->advisor_employee_id = $employee?->getKey();
                    $record->academic_advisor_id = $employee?->user_id;
                } else {
                    $record->advisor_employee_id = null;
                    $record->academic_advisor_id = null;
                }
            }

            $record->save();

            if ($advisorChanged && $record->student_id !== null) {
                $studentUpdate = ['advisor_lecturer_id' => $record->advisor_employee_id];

                if (Schema::hasColumn('academic_students', 'academic_advisor_id')) {
                    $studentUpdate['academic_advisor_id'] = $record->advisor_employee_id;
                }

                Student::query()
                    ->withoutUnitScope()
                    ->whereKey($record->student_id)
                    ->update($studentUpdate);
            }
        });
    }

    /**
     * Synchronize student_consultation_notes rows for a StudentSemesterStatus from the
     * Biodata Singkat modal Repeater state (create, update, and delete removed rows).
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function syncConsultationNotes(StudentSemesterStatus $record, array $rows, ?int $userId): void
    {
        DB::transaction(function () use ($record, $rows, $userId): void {
            $existingById = $record->consultations()->get()->keyBy('id');
            $keptIds = [];

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $notes = trim((string) ($row['notes'] ?? ''));
                $date = $this->normalizeDate($row['consultation_date'] ?? null);

                if ($notes === '' || $date === null) {
                    continue;
                }

                $noteId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : null;

                if ($noteId !== null && $existingById->has($noteId)) {
                    /** @var StudentConsultationNote $existing */
                    $existing = $existingById->get($noteId);
                    $existing->consultation_date = $date;
                    $existing->notes = $notes;
                    $existing->advisor_employee_id = $record->advisor_employee_id;
                    $existing->save();
                    $keptIds[] = $noteId;
                } else {
                    $created = StudentConsultationNote::query()->create([
                        'student_semester_status_id' => $record->getKey(),
                        'student_id' => $record->student_id,
                        'advisor_employee_id' => $record->advisor_employee_id,
                        'consultation_date' => $date,
                        'notes' => $notes,
                        'created_by' => $userId,
                    ]);
                    $keptIds[] = (int) $created->getKey();
                }
            }

            $deleteQuery = StudentConsultationNote::query()
                ->where('student_semester_status_id', $record->getKey());

            if ($keptIds !== []) {
                $deleteQuery->whereNotIn('id', $keptIds);
            }

            $deleteQuery->delete();
        });
    }

    /**
     * Update matching lecture_class_enrollments.krs_status for a student in a period.
     */
    public function syncEnrollmentKrsStatus(int $studentId, int $academicPeriodId, string $krsStatus): void
    {
        if (! Schema::hasTable('lecture_class_enrollments') || ! Schema::hasTable('lecture_classes')) {
            return;
        }

        LectureClassEnrollment::query()
            ->where('student_id', $studentId)
            ->whereHas('lectureClass', static function (Builder $query) use ($academicPeriodId): void {
                $query->withoutUnitScope()->where('ref_academic_period_id', $academicPeriodId);
            })
            ->update(['krs_status' => $krsStatus]);
    }

    /**
     * Normalize an array of candidate IDs into a deduplicated positive integer list.
     *
     * @param  array<int|string, mixed>  $ids
     * @return list<int>
     */
    public function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids),
            static fn (int $id): bool => $id > 0,
        )));
    }

    /**
     * Parse an optional date input to Y-m-d or return null.
     */
    public function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
