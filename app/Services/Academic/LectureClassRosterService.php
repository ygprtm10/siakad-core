<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Business service for SIM Akademik Kelas Kuliah record sub-navigation pages:
 * - Dosen Pengajar (ManageLectureClassLecturers)
 * - Peserta Kelas (ManageLectureClassParticipants)
 * - Tambah Peserta Kelas / Banyak Peserta (AddMultipleLectureClassParticipants)
 *
 * Encapsulates lecturer assignments, schedule/session subset formatting, participant
 * enrollment with capacity checks, student grouping rules, and transactional class moves.
 */
class LectureClassRosterService
{
    public function __construct(
        private readonly LectureClassService $lectureClassService,
    ) {}

    /**
     * Determine whether the lecture class already has any started or completed sessions.
     */
    public function hasRunningOrCompletedSessions(LectureClass $class): bool
    {
        return $class->sessions()
            ->whereIn('status', [
                LectureClassSession::STATUS_STARTED,
                LectureClassSession::STATUS_COMPLETED,
            ])
            ->exists();
    }

    /**
     * Format assigned session numbers as "Seluruh Sesi (1-16)" or compact ranges (e.g. "Sesi 1-8", "Sesi 1, 2, 5").
     *
     * @param  array<int|string, mixed>|null  $sessionNumbers
     */
    public function formatSessionsLabel(LectureClass $class, ?array $sessionNumbers): string
    {
        $total = max(1, (int) ($class->meeting_count ?: 16));

        if ($sessionNumbers === null) {
            return __('academic.class_data.class_lecturers.sessions.all', ['total' => $total]);
        }

        $normalized = $this->normalizeSessionNumbers($sessionNumbers, $total);

        if ($normalized === []) {
            return '-';
        }

        if (count($normalized) === $total && $normalized[0] === 1 && $normalized[$total - 1] === $total) {
            return __('academic.class_data.class_lecturers.sessions.all', ['total' => $total]);
        }

        $ranges = [];
        $start = $normalized[0];
        $prev = $normalized[0];

        for ($i = 1, $count = count($normalized); $i < $count; $i++) {
            $current = $normalized[$i];

            if ($current === $prev + 1) {
                $prev = $current;

                continue;
            }

            $ranges[] = $start === $prev ? (string) $start : sprintf('%d-%d', $start, $prev);
            $start = $current;
            $prev = $current;
        }

        $ranges[] = $start === $prev ? (string) $start : sprintf('%d-%d', $start, $prev);

        return __('academic.class_data.class_lecturers.sessions.subset', [
            'list' => implode(', ', $ranges),
        ]);
    }

    /**
     * Format a weekly schedule slot concisely (e.g. "Rabu, 08:40-10:20").
     */
    public function formatWeeklyScheduleSlotLabel(LectureClassWeeklySchedule $slot): string
    {
        $days = LectureClassService::dayOptions();
        $dayLabel = $days[(int) $slot->day_of_week] ?? (string) $slot->day_of_week;
        $start = substr((string) $slot->start_time, 0, 5);
        $end = substr((string) $slot->end_time, 0, 5);

        return sprintf('%s, %s-%s', $dayLabel, $start, $end);
    }

    /**
     * Format a decimal number with Indonesian comma separator (e.g. "2,00").
     */
    public function formatIndonesianDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, ',', '.');
    }

    /**
     * Normalize Indonesian/standard decimal input strings (e.g. "2,00" -> 2.00).
     */
    public function parseDecimalInput(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        // Convert Indonesian comma decimals cleanly (strip thousands dots if both present)
        if (str_contains($raw, ',') && str_contains($raw, '.')) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        } elseif (str_contains($raw, ',')) {
            $raw = str_replace(',', '.', $raw);
        }

        if (! is_numeric($raw)) {
            throw new InvalidArgumentException(__('academic.class_data.class_lecturers.validation.invalid_sks'));
        }

        $numeric = round((float) $raw, 2);

        if ($numeric < 0 || $numeric > 99.99) {
            throw new InvalidArgumentException(__('academic.class_data.class_lecturers.validation.invalid_sks'));
        }

        return $numeric;
    }

    /**
     * Persist teaching lecturer assignments transactionally and keep LectureClass.teaching_method synchronized.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveClassLecturers(LectureClass $class, array $rows): void
    {
        $class->loadMissing(['course', 'weeklySchedules']);

        $allScheduleIds = $class->weeklySchedules
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
        sort($allScheduleIds, SORT_NUMERIC);

        $meetingCount = max(1, (int) ($class->meeting_count ?: 16));
        $defaultCredits = $class->effective_credits;

        $normalized = [];
        $seenEmployeeIds = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $employeeId = isset($row['employee_id']) && is_numeric($row['employee_id'])
                ? (int) $row['employee_id']
                : 0;

            if ($employeeId <= 0) {
                throw new InvalidArgumentException(__('academic.class_data.class_lecturers.validation.lecturer_required'));
            }

            if (in_array($employeeId, $seenEmployeeIds, true)) {
                throw new InvalidArgumentException(__('academic.class_data.class_lecturers.validation.duplicate_lecturer'));
            }

            $seenEmployeeIds[] = $employeeId;

            $substituteId = isset($row['reporting_substitute_employee_id']) && is_numeric($row['reporting_substitute_employee_id']) && (int) $row['reporting_substitute_employee_id'] > 0
                ? (int) $row['reporting_substitute_employee_id']
                : null;

            $sksLoad = $this->parseDecimalInput($row['sks_load'] ?? null);

            if ($sksLoad === null) {
                $sksLoad = $defaultCredits > 0 ? round($defaultCredits, 2) : 0.00;
            }

            $isPrimary = (bool) ($row['is_primary'] ?? false);
            $isQuestionnaireActive = array_key_exists('is_questionnaire_active', $row)
                ? (bool) $row['is_questionnaire_active']
                : true;

            // Normalize schedule_ids: null when all class weekly schedules are selected
            $scheduleIds = null;

            if ($allScheduleIds !== []) {
                $rawScheduleIds = $row['schedule_ids'] ?? null;

                if (is_array($rawScheduleIds)) {
                    $selectedScheduleIds = array_values(array_unique(array_filter(
                        array_map('intval', $rawScheduleIds),
                        static fn (int $id): bool => in_array($id, $allScheduleIds, true),
                    )));
                    sort($selectedScheduleIds, SORT_NUMERIC);

                    $scheduleIds = $selectedScheduleIds === $allScheduleIds ? null : $selectedScheduleIds;
                }
            }

            // Normalize session_numbers: null when all sessions (1..meeting_count) are selected
            $sessionNumbers = null;
            $allSessionsFlag = (bool) ($row['all_sessions'] ?? false);

            if (! $allSessionsFlag && array_key_exists('session_numbers', $row) && is_array($row['session_numbers'])) {
                $selectedSessions = $this->normalizeSessionNumbers($row['session_numbers'], $meetingCount);
                $coversAll = count($selectedSessions) === $meetingCount
                    && $selectedSessions[0] === 1
                    && $selectedSessions[$meetingCount - 1] === $meetingCount;

                $sessionNumbers = $coversAll ? null : $selectedSessions;
            }

            $normalized[] = [
                'employee_id' => $employeeId,
                'reporting_substitute_employee_id' => $substituteId,
                'is_primary' => $isPrimary,
                'is_questionnaire_active' => $isQuestionnaireActive,
                'sks_load' => $sksLoad,
                'schedule_ids' => $scheduleIds,
                'session_numbers' => $sessionNumbers,
            ];
        }

        if ($normalized === []) {
            throw new InvalidArgumentException(__('academic.class_data.class_lecturers.validation.at_least_one'));
        }

        DB::transaction(static function () use ($class, $normalized): void {
            $class->lecturers()->delete();

            $sortOrder = 1;

            foreach ($normalized as $item) {
                $class->lecturers()->create([
                    'employee_id' => $item['employee_id'],
                    'reporting_substitute_employee_id' => $item['reporting_substitute_employee_id'],
                    'is_primary' => $item['is_primary'],
                    'is_questionnaire_active' => $item['is_questionnaire_active'],
                    'sks_load' => $item['sks_load'],
                    'schedule_ids' => $item['schedule_ids'],
                    'session_numbers' => $item['session_numbers'],
                    'sort_order' => $sortOrder++,
                ]);
            }

            $class->update([
                'teaching_method' => count($normalized) > 1
                    ? LectureClass::TEACHING_METHOD_TEAM
                    : LectureClass::TEACHING_METHOD_SINGLE,
            ]);
        });
    }

    /**
     * Synchronize LectureClass.enrolled_count with the actual number of enrollments.
     */
    public function syncEnrolledCount(LectureClass $class): void
    {
        $class->update([
            'enrolled_count' => $class->enrollments()->count(),
        ]);
    }

    /**
     * Add one or more students to a lecture class inside a transaction, enforcing
     * duplicate checks and remaining class capacity.
     *
     * @param  array<int, int|string>  $studentIds
     * @return array{added: int, skipped_existing: int, skipped_capacity: int}
     */
    public function addStudentsToClass(LectureClass $class, array $studentIds): array
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $studentIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($normalizedIds === []) {
            return [
                'added' => 0,
                'skipped_existing' => 0,
                'skipped_capacity' => 0,
            ];
        }

        return DB::transaction(function () use ($class, $normalizedIds): array {
            /** @var LectureClass $lockedClass */
            $lockedClass = LectureClass::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->findOrFail($class->getKey());

            $existingEnrollments = $lockedClass->enrollments()
                ->get(['student_id', 'student_nim']);

            $existingStudentIds = $existingEnrollments
                ->pluck('student_id')
                ->filter()
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $existingNims = $existingEnrollments
                ->pluck('student_nim')
                ->map(static fn (mixed $nim): string => trim((string) $nim))
                ->all();

            $remainingCapacity = max(0, (int) $lockedClass->capacity - $existingEnrollments->count());

            $students = Student::query()
                ->withoutUnitScope()
                ->with('entryPeriod')
                ->whereIn('id', $normalizedIds)
                ->orderBy('nim')
                ->get();

            $added = 0;
            $skippedExisting = 0;
            $skippedCapacity = 0;

            foreach ($students as $student) {
                $sid = (int) $student->getKey();
                $nim = trim((string) $student->nim);

                if (in_array($sid, $existingStudentIds, true) || in_array($nim, $existingNims, true)) {
                    $skippedExisting++;

                    continue;
                }

                if ($remainingCapacity <= 0) {
                    $skippedCapacity++;

                    continue;
                }

                LectureClassEnrollment::query()->create([
                    'lecture_class_id' => $lockedClass->getKey(),
                    'student_id' => $sid,
                    'student_nim' => $nim,
                    'student_name' => (string) $student->full_name,
                    'study_program_id' => $student->study_program_id,
                    'entry_year' => (string) $student->getCohortYear(),
                    'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                    'group_number' => null,
                    'attended_sessions_count' => 0,
                    'attendance_pct' => 0.00,
                ]);

                $existingStudentIds[] = $sid;
                $existingNims[] = $nim;
                $remainingCapacity--;
                $added++;
            }

            $this->syncEnrolledCount($lockedClass);

            return [
                'added' => $added,
                'skipped_existing' => $skippedExisting,
                'skipped_capacity' => $skippedCapacity,
            ];
        });
    }

    /**
     * Check whether student groups can be generated or modified for this lecture class.
     *
     * For Generate Kelompok ($includeExistingEnrollmentGroups = true), blocks if:
     * - any session is started or completed, OR
     * - any session already has group_number > 1, OR
     * - any enrollment already has group_number set.
     *
     * For Set / Unset Kelompok ($includeExistingEnrollmentGroups = false), allows
     * setting when no started/completed sessions or multi-group sessions exist.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public function canModifyGroups(LectureClass $class, bool $includeExistingEnrollmentGroups = true): array
    {
        $hasStartedOrCompleted = $this->hasRunningOrCompletedSessions($class);
        $hasMultiGroupSessions = $class->sessions()->where('group_number', '>', 1)->exists();
        $hasExistingEnrollmentGroups = $includeExistingEnrollmentGroups
            && $class->enrollments()->whereNotNull('group_number')->exists();

        if ($hasStartedOrCompleted || $hasMultiGroupSessions || $hasExistingEnrollmentGroups) {
            return [
                'allowed' => false,
                'reason' => __('academic.class_data.class_participants.group_blocked.reason'),
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
        ];
    }

    /**
     * Distribute all enrollments of a class evenly into groups 1..$groupCount ordered by NIM, Name, or Random.
     *
     * @return array{updated: int, groups: int}
     */
    public function generateGroups(LectureClass $class, int $groupCount, string $orderBy): array
    {
        $check = $this->canModifyGroups($class, true);

        if (! $check['allowed']) {
            throw new InvalidArgumentException((string) $check['reason']);
        }

        if ($groupCount < 1 || $groupCount > 20) {
            throw new InvalidArgumentException(__('academic.class_data.class_participants.validation.invalid_group_count'));
        }

        if (! in_array($orderBy, ['nim', 'name', 'random'], true)) {
            throw new InvalidArgumentException(__('academic.class_data.class_participants.validation.invalid_order_by'));
        }

        return DB::transaction(static function () use ($class, $groupCount, $orderBy): array {
            $query = LectureClassEnrollment::query()
                ->where('lecture_class_id', $class->getKey());

            if ($orderBy === 'name') {
                $enrollments = $query->orderBy('student_name')->orderBy('student_nim')->get();
            } else {
                $enrollments = $query->orderBy('student_nim')->orderBy('id')->get();
            }

            if ($orderBy === 'random') {
                $enrollments = $enrollments->shuffle()->values();
            }

            $total = $enrollments->count();

            if ($total === 0) {
                return [
                    'updated' => 0,
                    'groups' => $groupCount,
                ];
            }

            $baseSize = intdiv($total, $groupCount);
            $remainder = $total % $groupCount;
            $cursor = 0;
            $updated = 0;

            for ($groupNumber = 1; $groupNumber <= $groupCount; $groupNumber++) {
                $bucketSize = $baseSize + ($groupNumber <= $remainder ? 1 : 0);

                for ($i = 0; $i < $bucketSize && $cursor < $total; $i++, $cursor++) {
                    /** @var LectureClassEnrollment $enrollment */
                    $enrollment = $enrollments->get($cursor);
                    $enrollment->update(['group_number' => $groupNumber]);
                    $updated++;
                }
            }

            return [
                'updated' => $updated,
                'groups' => $groupCount,
            ];
        });
    }

    /**
     * Assign a specific group number to selected enrollments when no started/completed sessions exist.
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     */
    public function setGroupForEnrollments(LectureClass $class, Collection $enrollments, int $groupNumber): int
    {
        $check = $this->canModifyGroups($class, false);

        if (! $check['allowed']) {
            throw new InvalidArgumentException((string) $check['reason']);
        }

        if ($groupNumber < 1 || $groupNumber > 20) {
            throw new InvalidArgumentException(__('academic.class_data.class_participants.validation.invalid_group_number'));
        }

        $ids = $enrollments
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(static fn (): int => LectureClassEnrollment::query()
            ->where('lecture_class_id', $class->getKey())
            ->whereIn('id', $ids)
            ->update(['group_number' => $groupNumber]));
    }

    /**
     * Clear group assignments on selected enrollments when no started/completed sessions exist.
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     */
    public function unsetGroups(LectureClass $class, Collection $enrollments): int
    {
        if ($this->hasRunningOrCompletedSessions($class)) {
            throw new InvalidArgumentException(__('academic.class_data.class_participants.group_blocked.reason'));
        }

        $ids = $enrollments
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(static fn (): int => LectureClassEnrollment::query()
            ->where('lecture_class_id', $class->getKey())
            ->whereIn('id', $ids)
            ->update(['group_number' => null]));
    }

    /**
     * Move selected student enrollments from a source LectureClass to a target LectureClass,
     * enforcing all 4 SEVIMA transfer rules and migrating matching session attendances.
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     * @return array{moved: int, skipped_existing: int, skipped_capacity: int}
     */
    public function moveEnrollmentsToClass(
        LectureClass $sourceClass,
        LectureClass $targetClass,
        Collection $enrollments,
    ): array {
        if ((int) $sourceClass->getKey() === (int) $targetClass->getKey()) {
            throw new InvalidArgumentException(__('academic.class_data.class_participants.move_errors.same_class'));
        }

        $selectedIds = $enrollments
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($selectedIds === []) {
            return [
                'moved' => 0,
                'skipped_existing' => 0,
                'skipped_capacity' => 0,
            ];
        }

        return DB::transaction(function () use ($sourceClass, $targetClass, $selectedIds): array {
            /** @var LectureClass $lockedSource */
            $lockedSource = LectureClass::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->findOrFail($sourceClass->getKey());

            /** @var LectureClass $lockedTarget */
            $lockedTarget = LectureClass::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->findOrFail($targetClass->getKey());

            $rows = LectureClassEnrollment::query()
                ->where('lecture_class_id', $lockedSource->getKey())
                ->whereIn('id', $selectedIds)
                ->orderBy('student_nim')
                ->get();

            if ($rows->isEmpty()) {
                return [
                    'moved' => 0,
                    'skipped_existing' => 0,
                    'skipped_capacity' => 0,
                ];
            }

            // Rule 2: Neither selected source students nor target class students may have groups set
            $hasGroupedSelection = $rows->contains(
                static fn (LectureClassEnrollment $row): bool => $row->group_number !== null,
            );
            $targetHasGroups = $lockedTarget->enrollments()->whereNotNull('group_number')->exists();

            if ($hasGroupedSelection || $targetHasGroups) {
                throw new InvalidArgumentException(__('academic.class_data.class_participants.move_errors.group_assigned'));
            }

            $targetExisting = $lockedTarget->enrollments()->get(['student_id', 'student_nim']);
            $targetStudentIds = $targetExisting
                ->pluck('student_id')
                ->filter()
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $targetNims = $targetExisting
                ->pluck('student_nim')
                ->map(static fn (mixed $nim): string => trim((string) $nim))
                ->all();

            $remainingCapacity = max(0, (int) $lockedTarget->capacity - $targetExisting->count());

            // Preload source & target sessions keyed by session_number for attendance migration
            $sourceSessions = $lockedSource->sessions()->get(['id', 'session_number']);
            $sourceSessionNumberById = $sourceSessions->pluck('session_number', 'id')
                ->mapWithKeys(static fn (mixed $num, mixed $id): array => [(int) $id => (int) $num])
                ->all();
            $sourceSessionIds = array_keys($sourceSessionNumberById);

            $targetSessionIdByNumber = [];

            foreach ($lockedTarget->sessions()->orderBy('group_number')->orderBy('id')->get(['id', 'session_number']) as $targetSession) {
                $num = (int) $targetSession->session_number;

                if (! array_key_exists($num, $targetSessionIdByNumber)) {
                    $targetSessionIdByNumber[$num] = (int) $targetSession->getKey();
                }
            }

            $moved = 0;
            $skippedExisting = 0;
            $skippedCapacity = 0;

            foreach ($rows as $enrollment) {
                $sid = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
                $nim = trim((string) $enrollment->student_nim);

                if (($sid !== null && in_array($sid, $targetStudentIds, true)) || in_array($nim, $targetNims, true)) {
                    $skippedExisting++;

                    continue;
                }

                if ($remainingCapacity <= 0) {
                    $skippedCapacity++;

                    continue;
                }

                // Rule 4: Migrate matching session_number attendances; delete unmatched source attendances
                if ($sourceSessionIds !== []) {
                    $attendances = LectureClassSessionStudentAttendance::query()
                        ->whereIn('lecture_class_session_id', $sourceSessionIds)
                        ->where(static function (Builder $query) use ($sid, $nim): void {
                            if ($sid !== null) {
                                $query->where('student_id', $sid)
                                    ->orWhere('student_nim', $nim);
                            } else {
                                $query->where('student_nim', $nim);
                            }
                        })
                        ->get();

                    $migratedPresentCount = 0;

                    foreach ($attendances as $attendance) {
                        $sessionNumber = $sourceSessionNumberById[(int) $attendance->lecture_class_session_id] ?? null;
                        $targetSessionId = $sessionNumber !== null ? ($targetSessionIdByNumber[$sessionNumber] ?? null) : null;

                        if ($targetSessionId === null) {
                            $attendance->delete();

                            continue;
                        }

                        $duplicateExists = LectureClassSessionStudentAttendance::query()
                            ->where('lecture_class_session_id', $targetSessionId)
                            ->where('student_nim', $nim)
                            ->exists();

                        if ($duplicateExists) {
                            $attendance->delete();
                        } else {
                            $attendance->update(['lecture_class_session_id' => $targetSessionId]);
                        }

                        if ($attendance->status === LectureClassSessionStudentAttendance::STATUS_PRESENT) {
                            $migratedPresentCount++;
                        }
                    }

                    $targetMeetings = max(1, (int) ($lockedTarget->meeting_count ?: 16));
                    $enrollment->attended_sessions_count = $migratedPresentCount;
                    $enrollment->attendance_pct = round(($migratedPresentCount / $targetMeetings) * 100, 2);
                }

                $enrollment->lecture_class_id = $lockedTarget->getKey();
                $enrollment->save();

                if ($sid !== null) {
                    $targetStudentIds[] = $sid;
                }
                $targetNims[] = $nim;
                $remainingCapacity--;
                $moved++;
            }

            $this->syncEnrolledCount($lockedSource);
            $this->syncEnrolledCount($lockedTarget);

            return [
                'moved' => $moved,
                'skipped_existing' => $skippedExisting,
                'skipped_capacity' => $skippedCapacity,
            ];
        });
    }

    /**
     * Build the shared logic-free Top Light-Blue Summary Strip payload for
     * Dosen Pengajar, Peserta Kelas, and Tambah Banyak Peserta pages.
     *
     * @return array{
     *     study_program: string,
     *     course: string,
     *     curriculum: string,
     *     capacity: int,
     *     period: string,
     *     class_name: string,
     *     lecture_system: string,
     *     enrolled_count: int,
     *     approved_count: int,
     *     participants_ratio: string
     * }
     */
    public function buildClassSummaryViewData(LectureClass $class): array
    {
        $class->loadMissing(['academicPeriod', 'studyProgram', 'course', 'lectureSystem']);

        $totalEnrolled = $class->enrollments()->count();
        $approvedCount = $class->enrollments()
            ->where('krs_status', LectureClassEnrollment::KRS_STATUS_APPROVED)
            ->count();

        return [
            'study_program' => (string) ($class->studyProgram?->formatted_name ?? '-'),
            'course' => $class->course_display_label,
            'curriculum' => (string) ($class->curriculum_year ?: '-'),
            'capacity' => (int) $class->capacity,
            'period' => (string) ($class->academicPeriod?->name ?? '-'),
            'class_name' => (string) $class->name,
            'lecture_system' => (string) ($class->lectureSystem?->name ?? '-'),
            'enrolled_count' => $totalEnrolled,
            'approved_count' => $approvedCount,
            'participants_ratio' => sprintf('%d / %d', $approvedCount, $totalEnrolled),
        ];
    }

    /**
     * Build logic-free modal payload for Kesan Perkuliahan Dari Sisi Mahasiswa,
     * merging all enrolled students of the class with any submitted session impression.
     *
     * @return array{
     *     course_label: string,
     *     schedule_label: string,
     *     group_label: string,
     *     rows: list<array{
     *         no: int,
     *         nim: string,
     *         name: string,
     *         impression: string,
     *         has_impression: bool
     *     }>
     * }
     */
    public function buildSessionImpressionsModalData(LectureClass $class, LectureClassSession $session): array
    {
        $class->loadMissing('course');

        $dateLabel = $session->session_date !== null
            ? $session->session_date->copy()->locale(app()->getLocale())->translatedFormat('l, j F Y')
            : '-';

        $start = substr((string) $session->start_time, 0, 5);
        $end = substr((string) $session->end_time, 0, 5);
        $timePart = ($start !== '' && $end !== '')
            ? __('academic.class_data.class_impressions.time_range_display', [
                'start' => $start,
                'end' => $end,
            ])
            : '';

        $scheduleLabel = $timePart !== '' ? sprintf('%s, %s', $dateLabel, $timePart) : $dateLabel;

        $impressionsByEnrollmentId = $session->impressions()
            ->get()
            ->keyBy('lecture_class_enrollment_id');

        $enrollments = $class->enrollments()->get();
        $rows = [];
        $no = 1;

        foreach ($enrollments as $enrollment) {
            $entry = $impressionsByEnrollmentId->get((int) $enrollment->getKey());
            $text = trim((string) ($entry?->impression ?? ''));

            $rows[] = [
                'no' => $no++,
                'nim' => (string) $enrollment->student_nim,
                'name' => (string) $enrollment->student_name,
                'impression' => $text !== '' ? $text : '-',
                'has_impression' => $text !== '',
            ];
        }

        return [
            'course_label' => $class->course_display_label,
            'schedule_label' => $scheduleLabel,
            'group_label' => (int) ($session->group_number ?? 1) > 1
                ? (string) $session->group_number
                : '-',
            'rows' => $rows,
        ];
    }

    /**
     * Build logic-free view-mode data for ManageLectureClassLecturers.
     *
     * @return array{
     *     summary: array<string, mixed>,
     *     has_running_or_completed_sessions: bool,
     *     meeting_count: int,
     *     schedules: list<array{id: int, label: string}>,
     *     rows: list<array{
     *         id: int,
     *         no: int,
     *         employee_id: int,
     *         employee_label: string,
     *         reporting_substitute_label: ?string,
     *         sks_display: string,
     *         sks_numeric: float,
     *         is_primary: bool,
     *         is_questionnaire_active: bool,
     *         assigned_schedules: list<string>,
     *         sessions_label: string
     *     }>
     * }
     */
    public function buildLecturersViewData(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course',
            'lectureSystem',
            'weeklySchedules',
            'lecturers.employee',
            'lecturers.reportingSubstitute',
        ]);

        $scheduleMap = [];
        $schedulesList = [];

        foreach ($class->weeklySchedules as $slot) {
            $label = $this->formatWeeklyScheduleSlotLabel($slot);
            $scheduleMap[(int) $slot->getKey()] = $label;
            $schedulesList[] = [
                'id' => (int) $slot->getKey(),
                'label' => $label,
            ];
        }

        $defaultCredits = $class->effective_credits;
        $rows = [];
        $index = 1;

        foreach ($class->lecturers as $assignment) {
            $effectiveSks = $assignment->sks_load !== null
                ? (float) $assignment->sks_load
                : $defaultCredits;

            $assignedSchedules = [];

            if ($scheduleMap !== []) {
                if ($assignment->schedule_ids === null) {
                    $assignedSchedules = array_values($scheduleMap);
                } else {
                    foreach ($assignment->schedule_ids as $sid) {
                        $intId = (int) $sid;

                        if (array_key_exists($intId, $scheduleMap)) {
                            $assignedSchedules[] = $scheduleMap[$intId];
                        }
                    }
                }
            }

            $rows[] = [
                'id' => (int) $assignment->getKey(),
                'no' => $index++,
                'employee_id' => (int) $assignment->employee_id,
                'employee_label' => $assignment->employee_display_label,
                'reporting_substitute_label' => $assignment->reporting_substitute_display_label,
                'sks_display' => $this->formatIndonesianDecimal($effectiveSks),
                'sks_numeric' => round($effectiveSks, 2),
                'is_primary' => (bool) $assignment->is_primary,
                'is_questionnaire_active' => (bool) $assignment->is_questionnaire_active,
                'assigned_schedules' => $assignedSchedules,
                'sessions_label' => $this->formatSessionsLabel($class, $assignment->session_numbers),
            ];
        }

        return [
            'summary' => $this->buildClassSummaryViewData($class),
            'has_running_or_completed_sessions' => $this->hasRunningOrCompletedSessions($class),
            'meeting_count' => max(1, (int) ($class->meeting_count ?: 16)),
            'schedules' => $schedulesList,
            'rows' => $rows,
        ];
    }

    /**
     * Hydrate editable lecturer form rows for ManageLectureClassLecturers Edit Mode.
     *
     * @return list<array{
     *     employee_id: ?int,
     *     show_reporting_substitute: bool,
     *     reporting_substitute_employee_id: ?int,
     *     sks_load: string,
     *     is_primary: bool,
     *     is_questionnaire_active: bool,
     *     schedule_ids: list<int>,
     *     all_sessions: bool,
     *     session_numbers: list<int>
     * }>
     */
    public function buildLecturersEditRows(LectureClass $class): array
    {
        $class->loadMissing(['course', 'weeklySchedules', 'lecturers']);

        $allScheduleIds = $class->weeklySchedules
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $meetingCount = max(1, (int) ($class->meeting_count ?: 16));
        $allSessionNumbers = range(1, $meetingCount);
        $defaultCredits = $class->effective_credits;

        $rows = [];

        foreach ($class->lecturers as $assignment) {
            $effectiveSks = $assignment->sks_load !== null
                ? (float) $assignment->sks_load
                : $defaultCredits;

            $scheduleIds = $assignment->schedule_ids === null
                ? $allScheduleIds
                : array_values(array_map('intval', $assignment->schedule_ids));

            $isAllSessions = $assignment->session_numbers === null;
            $sessionNumbers = $isAllSessions
                ? $allSessionNumbers
                : $this->normalizeSessionNumbers($assignment->session_numbers, $meetingCount);

            $rows[] = [
                'employee_id' => (int) $assignment->employee_id,
                'show_reporting_substitute' => $assignment->reporting_substitute_employee_id !== null,
                'reporting_substitute_employee_id' => $assignment->reporting_substitute_employee_id !== null
                    ? (int) $assignment->reporting_substitute_employee_id
                    : null,
                'sks_load' => number_format($effectiveSks, 2, '.', ''),
                'is_primary' => (bool) $assignment->is_primary,
                'is_questionnaire_active' => (bool) $assignment->is_questionnaire_active,
                'schedule_ids' => $scheduleIds,
                'all_sessions' => $isAllSessions,
                'session_numbers' => $sessionNumbers,
            ];
        }

        if ($rows === []) {
            $rows[] = $this->makeEmptyLecturerEditRow($class);
        }

        return $rows;
    }

    /**
     * Build a fresh default editable row for "+ Tambah Dosen Pengajar".
     *
     * @return array{
     *     employee_id: ?int,
     *     show_reporting_substitute: bool,
     *     reporting_substitute_employee_id: ?int,
     *     sks_load: string,
     *     is_primary: bool,
     *     is_questionnaire_active: bool,
     *     schedule_ids: list<int>,
     *     all_sessions: bool,
     *     session_numbers: list<int>
     * }
     */
    public function makeEmptyLecturerEditRow(LectureClass $class): array
    {
        $class->loadMissing(['course', 'weeklySchedules']);

        $allScheduleIds = $class->weeklySchedules
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $meetingCount = max(1, (int) ($class->meeting_count ?: 16));

        return [
            'employee_id' => null,
            'show_reporting_substitute' => false,
            'reporting_substitute_employee_id' => null,
            'sks_load' => number_format($class->effective_credits, 2, '.', ''),
            'is_primary' => false,
            'is_questionnaire_active' => true,
            'schedule_ids' => $allScheduleIds,
            'all_sessions' => true,
            'session_numbers' => range(1, $meetingCount),
        ];
    }

    /**
     * Build searchable target LectureClass options for Pindahkan Peserta Kelas modal.
     * Prefers other classes sharing the same academic period and course; falls back
     * to same period & study program when no parallel class exists for the same course.
     *
     * @return array<int, string>
     */
    public function getTargetClassOptionsForMove(LectureClass $sourceClass): array
    {
        $sameCourseClasses = LectureClass::query()
            ->withoutUnitScope()
            ->with('course')
            ->where('ref_academic_period_id', $sourceClass->ref_academic_period_id)
            ->where('course_id', $sourceClass->course_id)
            ->whereKeyNot($sourceClass->getKey())
            ->orderBy('name')
            ->get();

        $candidates = $sameCourseClasses;

        if ($candidates->isEmpty()) {
            $candidates = LectureClass::query()
                ->withoutUnitScope()
                ->with('course')
                ->where('ref_academic_period_id', $sourceClass->ref_academic_period_id)
                ->where('study_program_id', $sourceClass->study_program_id)
                ->whereKeyNot($sourceClass->getKey())
                ->orderBy('course_id')
                ->orderBy('name')
                ->get();
        }

        return $candidates
            ->mapWithKeys(static function (LectureClass $candidate): array {
                $courseCode = (string) ($candidate->course?->code ?? '-');
                $courseName = (string) ($candidate->course?->name ?? '-');

                return [
                    (int) $candidate->getKey() => sprintf(
                        '%s - %s (%s) — %d/%d',
                        $courseCode,
                        $courseName,
                        (string) $candidate->name,
                        (int) $candidate->enrolled_count,
                        (int) $candidate->capacity,
                    ),
                ];
            })
            ->all();
    }

    /**
     * Search active students not yet enrolled in the given LectureClass for the "Satu Peserta" modal.
     *
     * @return array<int, string>
     */
    public function searchAvailableStudentsForClass(LectureClass $class, string $search = '', int $limit = 30): array
    {
        $enrolledStudentIds = $class->enrollments()
            ->whereNotNull('student_id')
            ->pluck('student_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $enrolledNims = $class->enrollments()
            ->pluck('student_nim')
            ->map(static fn (mixed $nim): string => trim((string) $nim))
            ->all();

        $trimmed = trim($search);

        return Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->where('status', 'active')
            ->when($enrolledStudentIds !== [], static fn (Builder $query): Builder => $query->whereNotIn('id', $enrolledStudentIds))
            ->when($enrolledNims !== [], static fn (Builder $query): Builder => $query->whereNotIn('nim', $enrolledNims))
            ->when($trimmed !== '', static function (Builder $query) use ($trimmed): Builder {
                $like = '%'.$trimmed.'%';

                return $query->where(static function (Builder $sub) use ($like): void {
                    $sub->where('nim', 'like', $like)
                        ->orWhere('full_name', 'like', $like);
                });
            })
            ->orderBy('nim')
            ->limit($limit)
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf(
                    '%s - %s (%s)',
                    (string) $student->nim,
                    (string) $student->full_name,
                    (string) ($student->studyProgram?->formatted_name ?? '-'),
                ),
            ])
            ->all();
    }

    /**
     * Resolve display label for a single Student ID in the searchable Select.
     */
    public function getStudentOptionLabel(int|string|null $studentId): ?string
    {
        if (! is_numeric($studentId) || (int) $studentId <= 0) {
            return null;
        }

        $student = Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->find((int) $studentId);

        if (! $student instanceof Student) {
            return null;
        }

        return sprintf(
            '%s - %s (%s)',
            (string) $student->nim,
            (string) $student->full_name,
            (string) ($student->studyProgram?->formatted_name ?? '-'),
        );
    }

    /**
     * Build descending entry-year (Periode Masuk / Angkatan) options for the multi-add student filter.
     *
     * @return array<string, string>
     */
    public function getEntryYearOptions(): array
    {
        $years = array_keys($this->lectureClassService->getCurriculumYearOptions());

        $studentYears = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('cohort_year')
            ->distinct()
            ->pluck('cohort_year')
            ->map(static fn (mixed $year): string => (string) $year)
            ->all();

        $merged = array_values(array_unique(array_filter(
            array_merge($years, $studentYears, ['2026']),
            static fn (string $year): bool => trim($year) !== '',
        )));

        usort($merged, static fn (string $a, string $b): int => strnatcmp($b, $a));

        $options = [];

        foreach ($merged as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Build lecturer SKS load summary lines for every selected employee in Edit Mode.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function buildEditRowsSksSummaries(LectureClass $class, array $rows): array
    {
        $summaries = [];

        foreach ($rows as $idx => $row) {
            $employeeId = isset($row['employee_id']) && is_numeric($row['employee_id'])
                ? (int) $row['employee_id']
                : 0;

            if ($employeeId <= 0) {
                continue;
            }

            try {
                $sks = $this->parseDecimalInput($row['sks_load'] ?? null) ?? $class->effective_credits;
            } catch (InvalidArgumentException) {
                $sks = $class->effective_credits;
            }

            $summaries[$idx] = $this->lectureClassService->getLecturerTeachingSummary(
                employeeId: $employeeId,
                academicPeriodId: (int) $class->ref_academic_period_id,
                excludeClassId: (int) $class->getKey(),
                currentClassCredits: $sks,
            );
        }

        return $summaries;
    }

    /**
     * Normalize an array of session numbers into sorted unique integers within 1..$maxSessions.
     *
     * @param  array<int|string, mixed>  $rawNumbers
     * @return list<int>
     */
    private function normalizeSessionNumbers(array $rawNumbers, int $maxSessions): array
    {
        $normalized = [];

        foreach ($rawNumbers as $value) {
            if (! is_numeric($value)) {
                continue;
            }

            $num = (int) $value;

            if ($num >= 1 && $num <= $maxSessions) {
                $normalized[] = $num;
            }
        }

        $unique = array_values(array_unique($normalized));
        sort($unique, SORT_NUMERIC);

        return $unique;
    }
}
