<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Reference\RefClassroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service for SIM Akademik Perkuliahan > Data Kelas > Jadwal & Presensi
 * (SEVIMA list-jadwal): session lifecycle transitions, RPS planned topic fallback,
 * bulk lecturer attendance, Monitoring Perkuliahan flag synchronization, room
 * availability search, and transactional session detail updates.
 */
class LectureSessionService
{
    public const BULK_ROLE_LECTURER = 'lecturer';

    public const BULK_ROLE_PIC = 'pic';

    public const BULK_ROLE_PERSON_IN_CHARGE = 'person_in_charge';

    public function __construct(
        public readonly LectureClassService $classService,
        public readonly LectureClassBatchService $batchService,
    ) {}

    /**
     * Localized session status options.
     *
     * @return array<string, string>
     */
    public static function sessionStatusOptions(): array
    {
        return [
            LectureClassSession::STATUS_SCHEDULED => __('academic.class_data.lecture_sessions.statuses.scheduled'),
            LectureClassSession::STATUS_STARTED => __('academic.class_data.lecture_sessions.statuses.started'),
            LectureClassSession::STATUS_COMPLETED => __('academic.class_data.lecture_sessions.statuses.completed'),
            LectureClassSession::STATUS_RESCHEDULED => __('academic.class_data.lecture_sessions.statuses.rescheduled'),
        ];
    }

    /**
     * Localized attendance status options for lecturers and students.
     *
     * @return array<string, string>
     */
    public static function attendanceStatusOptions(): array
    {
        return [
            LectureClassSessionLecturer::STATUS_PRESENT => __('academic.class_data.lecture_sessions.attendance_statuses.present'),
            LectureClassSessionLecturer::STATUS_EXCUSED => __('academic.class_data.lecture_sessions.attendance_statuses.excused'),
            LectureClassSessionLecturer::STATUS_SICK => __('academic.class_data.lecture_sessions.attendance_statuses.sick'),
            LectureClassSessionLecturer::STATUS_ABSENT => __('academic.class_data.lecture_sessions.attendance_statuses.absent'),
        ];
    }

    /**
     * Map session status codes to Filament badge colors.
     */
    public static function statusBadgeColor(string $status): string
    {
        return match ($status) {
            LectureClassSession::STATUS_SCHEDULED => 'info',
            LectureClassSession::STATUS_STARTED => 'warning',
            LectureClassSession::STATUS_COMPLETED => 'success',
            LectureClassSession::STATUS_RESCHEDULED => 'gray',
            default => 'gray',
        };
    }

    /**
     * Map attendance status codes to Filament badge colors.
     */
    public static function attendanceBadgeColor(?string $status): string
    {
        return match ($status) {
            LectureClassSessionLecturer::STATUS_PRESENT => 'success',
            LectureClassSessionLecturer::STATUS_EXCUSED => 'info',
            LectureClassSessionLecturer::STATUS_SICK => 'warning',
            LectureClassSessionLecturer::STATUS_ABSENT => 'danger',
            default => 'gray',
        };
    }

    /**
     * Transition a session to started (Dimulai), preserving an existing started_at timestamp.
     */
    public function startSession(LectureClassSession $session): void
    {
        DB::transaction(static function () use ($session): void {
            $session->update([
                'status' => LectureClassSession::STATUS_STARTED,
                'started_at' => $session->started_at ?? now(),
            ]);
        });
    }

    /**
     * Update a session status and align lifecycle timestamps and completion source.
     */
    public function changeStatus(LectureClassSession $session, string $status): void
    {
        if (! array_key_exists($status, self::sessionStatusOptions())) {
            throw new InvalidArgumentException("Unsupported lecture session status [{$status}].");
        }

        DB::transaction(function () use ($session, $status): void {
            $updates = [
                'status' => $status,
            ];

            if ($status === LectureClassSession::STATUS_STARTED) {
                $updates['started_at'] = $session->started_at ?? now();
            } elseif ($status === LectureClassSession::STATUS_COMPLETED) {
                $updates['started_at'] = $session->started_at ?? now();
                $updates['completed_at'] = $session->completed_at ?? now();
                $updates['completion_source'] = $session->completion_source
                    ?: LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL;
            }

            $session->update($updates);
            $this->recalculateSessionAttendanceFlags($session);
        });
    }

    /**
     * Determine whether lecturer and student attendance can be edited for this session.
     */
    public function canEditAttendance(LectureClassSession $session): bool
    {
        return self::isAttendanceEditableStatus((string) $session->status);
    }

    /**
     * Determine whether a status value unlocks attendance editing.
     */
    public static function isAttendanceEditableStatus(?string $status): bool
    {
        return in_array(
            (string) $status,
            [LectureClassSession::STATUS_STARTED, LectureClassSession::STATUS_COMPLETED],
            true,
        );
    }

    /**
     * Resolve the displayed/default planned topic from the session column or matching RPS week.
     */
    public function resolveDefaultPlannedTopic(LectureClassSession $session): ?string
    {
        if (filled($session->planned_topic)) {
            return trim((string) $session->planned_topic);
        }

        $course = $session->lectureClass?->course;

        if (! $course instanceof Course || $session->session_number === null) {
            return null;
        }

        $plan = null;

        if ($course->relationLoaded('learningPlans')) {
            $plan = $course->learningPlans->firstWhere('session_number', (int) $session->session_number);
        } elseif (Schema::hasTable('course_learning_plans')) {
            $plan = CourseLearningPlan::query()
                ->where('course_id', $course->getKey())
                ->where('session_number', (int) $session->session_number)
                ->first();
        }

        if (! $plan instanceof CourseLearningPlan) {
            return null;
        }

        foreach ([$plan->material_id, $plan->material_en] as $candidate) {
            $cleaned = trim(html_entity_decode(strip_tags((string) ($candidate ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($cleaned !== '') {
                return $cleaned;
            }
        }

        return null;
    }

    /**
     * Bulk-record attendance status strictly on session-lecturer rows whose parent session is completed.
     *
     * @param  array<int, int|string>  $sessionLecturerIds
     */
    public function saveBulkLecturerAttendance(array $sessionLecturerIds, string $attendanceStatus): int
    {
        if (! array_key_exists($attendanceStatus, self::attendanceStatusOptions())) {
            throw new InvalidArgumentException("Unsupported attendance status [{$attendanceStatus}].");
        }

        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $sessionLecturerIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($normalizedIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($normalizedIds, $attendanceStatus): int {
            $rows = LectureClassSessionLecturer::query()
                ->whereIn('id', $normalizedIds)
                ->whereHas('session', static fn (Builder $query): Builder => $query->where('status', LectureClassSession::STATUS_COMPLETED))
                ->with('session')
                ->get();

            if ($rows->isEmpty()) {
                return 0;
            }

            $now = now();
            $affectedSessions = [];

            foreach ($rows as $row) {
                $row->update([
                    'attendance_status' => $attendanceStatus,
                    'attendance_recorded_at' => $now,
                ]);

                if ($row->session instanceof LectureClassSession) {
                    $affectedSessions[(int) $row->session->getKey()] = $row->session;
                }
            }

            foreach ($affectedSessions as $session) {
                $this->recalculateSessionAttendanceFlags($session);
            }

            return $rows->count();
        });
    }

    /**
     * Recompute has_attendance and is_attendance_on_time on a session so Monitoring Perkuliahan stays in sync.
     */
    public function recalculateSessionAttendanceFlags(LectureClassSession $session): void
    {
        $lecturerRecords = LectureClassSessionLecturer::query()
            ->where('lecture_class_session_id', $session->getKey())
            ->whereNotNull('attendance_status')
            ->where('attendance_status', '!=', '')
            ->get(['attendance_recorded_at', 'updated_at']);

        $studentRecords = Schema::hasTable('lecture_class_session_student_attendances')
            ? LectureClassSessionStudentAttendance::query()
                ->where('lecture_class_session_id', $session->getKey())
                ->whereNotNull('status')
                ->where('status', '!=', '')
                ->get(['recorded_at', 'updated_at'])
            : collect();

        $hasAttendance = $lecturerRecords->isNotEmpty() || $studentRecords->isNotEmpty();
        $isOnTime = false;

        if ($hasAttendance && $session->session_date !== null) {
            $timestamps = $lecturerRecords
                ->map(static fn (LectureClassSessionLecturer $item): ?Carbon => $item->attendance_recorded_at ?? $item->updated_at)
                ->concat(
                    $studentRecords->map(static fn (LectureClassSessionStudentAttendance $item): ?Carbon => $item->recorded_at ?? $item->updated_at),
                )
                ->filter()
                ->values();

            /** @var Carbon $referenceTime */
            $referenceTime = $timestamps->sort()->last() ?? now();
            $deadline = $session->session_date->copy()->addDays(7)->endOfDay();
            $isOnTime = $referenceTime->lte($deadline);
        }

        $session->forceFill([
            'has_attendance' => $hasAttendance,
            'is_attendance_on_time' => $isOnTime,
        ])->saveQuietly();
    }

    /**
     * Find active campus classrooms (ref_classrooms) with no overlapping non-rescheduled session.
     *
     * @return Collection<int, RefClassroom>
     */
    public function findAvailableRooms(
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeSessionId = null,
    ): Collection {
        if (! Schema::hasTable('ref_classrooms')) {
            return collect();
        }

        $normalizedDate = trim($date);
        $normalizedStart = substr(trim($startTime), 0, 5);
        $normalizedEnd = substr(trim($endTime), 0, 5);

        $occupiedRoomIds = [];

        if ($normalizedDate !== '' && $normalizedStart !== '' && $normalizedEnd !== '') {
            $occupiedRoomIds = LectureClassSession::query()
                ->whereDate('session_date', $normalizedDate)
                ->whereNotNull('room_id')
                ->where('status', '!=', LectureClassSession::STATUS_RESCHEDULED)
                ->when($excludeSessionId !== null, static fn (Builder $query): Builder => $query->whereKeyNot($excludeSessionId))
                ->where('start_time', '<', $normalizedEnd)
                ->where('end_time', '>', $normalizedStart)
                ->pluck('room_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        return RefClassroom::query()
            ->where('is_active', true)
            ->when($occupiedRoomIds !== [], static fn (Builder $query): Builder => $query->whereNotIn('id', $occupiedRoomIds))
            ->orderBy('code')
            ->get();
    }

    /**
     * Build the Pengisi Materi display name (employee full name with titles, else user name, else empty).
     */
    public function buildTopicFillerName(LectureClassSession $session): string
    {
        $employee = $session->topicFilledByEmployee;

        if ($employee instanceof Employee) {
            return (string) ($employee->full_name_with_titles ?: $employee->full_name);
        }

        $user = $session->topicFilledByUser;

        if ($user instanceof User) {
            return (string) $user->name;
        }

        return '';
    }

    /**
     * Build the read-only top summary strip payload shared by View and Edit pages.
     *
     * @return array{
     *     study_program: string,
     *     course: string,
     *     curriculum: string,
     *     capacity: string,
     *     period: string,
     *     class_name: string,
     *     lecture_system: string,
     *     is_impactful_campus: bool
     * }
     */
    public function buildSummaryStripData(LectureClassSession $session): array
    {
        $class = $session->lectureClass;
        $course = $class?->course;

        $courseLabel = '-';
        if ($course instanceof Course) {
            $sks = LectureClassService::formatSksNumber($class->effective_credits);
            $courseLabel = sprintf('%s - %s - %s SKS', $course->code, $course->name, $sks);
        }

        return [
            'study_program' => (string) ($class?->studyProgram?->formatted_name ?? '-'),
            'course' => $courseLabel,
            'curriculum' => (string) ($class?->curriculum_year ?? '-'),
            'capacity' => sprintf('%d / %d', (int) ($class?->enrolled_count ?? 0), (int) ($class?->capacity ?? 0)),
            'period' => (string) ($class?->academicPeriod?->name ?? '-'),
            'class_name' => (string) ($class?->name ?? '-'),
            'lecture_system' => (string) ($class?->lectureSystem?->name ?? '-'),
            'is_impactful_campus' => (bool) ($class?->is_impactful_campus ?? false),
        ];
    }

    /**
     * Build the compact summary payload shown inside the "Ganti Status Perkuliahan" modal.
     *
     * @return array{
     *     class_label: string,
     *     meeting_type: string,
     *     study_program: string,
     *     time_range: string,
     *     room: string
     * }
     */
    public function buildChangeStatusSummaryData(LectureClassSession $session): array
    {
        $class = $session->lectureClass;
        $course = $class?->course;

        $classLabel = $course instanceof Course && $class instanceof LectureClass
            ? sprintf('%s - %s (%s)', $course->code, $course->name, $class->name)
            : (string) ($class?->name ?? '-');

        return [
            'class_label' => $classLabel,
            'meeting_type' => (string) ($session->meetingType?->name ?? '-'),
            'study_program' => (string) ($class?->studyProgram?->formatted_name ?? '-'),
            'time_range' => sprintf(
                '%s, %s',
                $session->formatted_session_date ?? '-',
                $session->time_range !== '' ? $session->time_range : '-',
            ),
            'room' => $session->room_display_label ?? '-',
        ];
    }

    /**
     * Build selectable completed-session lecturer rows for the bulk "Presensi Dosen" modal.
     *
     * @param  array<int, int|string>  $sessionIds
     * @return list<array{
     *     session_lecturer_id: int,
     *     selected: bool,
     *     class_name: string,
     *     lecturer_name: string,
     *     attendance_status: ?string,
     *     attendance_label: string,
     *     attendance_color: string
     * }>
     */
    public function buildBulkAttendanceCandidates(
        array $sessionIds,
        string $roleFilter = self::BULK_ROLE_LECTURER,
    ): array {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $sessionIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($normalizedIds === []) {
            return [];
        }

        $completedSessions = LectureClassSession::query()
            ->whereIn('id', $normalizedIds)
            ->where('status', LectureClassSession::STATUS_COMPLETED)
            ->with([
                'lectureClass.course',
                'lectureClass.lecturers',
                'sessionLecturers.employee',
            ])
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $statusLabels = self::attendanceStatusOptions();
        $candidates = [];

        foreach ($completedSessions as $session) {
            $class = $session->lectureClass;
            $course = $class?->course;
            $classLabel = $course instanceof Course && $class instanceof LectureClass
                ? sprintf('%s - %s (%s)', $course->code, $course->name, $class->name)
                : (string) ($class?->name ?? '-');

            $nonSubstituteRows = $session->sessionLecturers
                ->filter(static fn (LectureClassSessionLecturer $row): bool => ! $row->is_substitute)
                ->values();

            if (in_array($roleFilter, [self::BULK_ROLE_PIC, self::BULK_ROLE_PERSON_IN_CHARGE], true)) {
                $primaryEmployeeIds = $class instanceof LectureClass
                    ? $class->lecturers
                        ->filter(static fn (LectureClassLecturer $item): bool => (bool) $item->is_primary)
                        ->pluck('employee_id')
                        ->map(static fn (mixed $id): int => (int) $id)
                        ->all()
                    : [];

                $filteredRows = $primaryEmployeeIds !== []
                    ? $nonSubstituteRows->filter(
                        static fn (LectureClassSessionLecturer $row): bool => in_array((int) $row->employee_id, $primaryEmployeeIds, true),
                    )->values()
                    : collect();

                if ($filteredRows->isEmpty() && $nonSubstituteRows->isNotEmpty()) {
                    $filteredRows = collect([$nonSubstituteRows->first()]);
                }
            } else {
                $filteredRows = $nonSubstituteRows;
            }

            foreach ($filteredRows as $row) {
                $currentStatus = filled($row->attendance_status) ? (string) $row->attendance_status : null;

                $candidates[] = [
                    'session_lecturer_id' => (int) $row->getKey(),
                    'selected' => true,
                    'class_name' => $classLabel,
                    'lecturer_name' => $row->employee_display_label,
                    'attendance_status' => $currentStatus,
                    'attendance_label' => $currentStatus !== null
                        ? ($statusLabels[$currentStatus] ?? $currentStatus)
                        : __('academic.class_data.lecture_sessions.empty.not_recorded'),
                    'attendance_color' => self::attendanceBadgeColor($currentStatus),
                ];
            }
        }

        return $candidates;
    }

    /**
     * Build lightweight scalar CheckboxList options keyed by LectureClassSessionLecturer ID
     * strictly for the given completed session IDs and lecturer role filter.
     *
     * @param  array<int, int|string>  $completedSessionIds
     * @return array<int, string>
     */
    public function buildBulkLecturerCheckboxOptions(
        array $completedSessionIds,
        string $roleFilter = self::BULK_ROLE_LECTURER,
    ): array {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $completedSessionIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($normalizedIds === []) {
            return [];
        }

        $rows = LectureClassSessionLecturer::query()
            ->whereIn('lecture_class_session_id', $normalizedIds)
            ->where('is_substitute', false)
            ->whereHas('session', static fn (Builder $query): Builder => $query->where('status', LectureClassSession::STATUS_COMPLETED))
            ->with([
                'session.lectureClass.course',
                'session.lectureClass.lecturers',
                'employee',
            ])
            ->orderBy('lecture_class_session_id')
            ->orderBy('id')
            ->get();

        $statusLabels = self::attendanceStatusOptions();
        $isPic = in_array($roleFilter, [self::BULK_ROLE_PIC, self::BULK_ROLE_PERSON_IN_CHARGE], true);
        $grouped = $rows->groupBy('lecture_class_session_id');
        $options = [];

        foreach ($grouped as $sessionRows) {
            /** @var LectureClassSessionLecturer|null $first */
            $first = $sessionRows->first();
            $session = $first?->session;
            $class = $session?->lectureClass;
            $course = $class?->course;

            $classLabel = $course instanceof Course && $class instanceof LectureClass
                ? sprintf('%s - %s (%s)', $course->code, $course->name, $class->name)
                : (string) ($class?->name ?? '-');

            if ($isPic) {
                $primaryEmployeeIds = $class instanceof LectureClass
                    ? $class->lecturers
                        ->filter(static fn (LectureClassLecturer $item): bool => (bool) $item->is_primary)
                        ->pluck('employee_id')
                        ->map(static fn (mixed $id): int => (int) $id)
                        ->all()
                    : [];

                $filtered = $primaryEmployeeIds !== []
                    ? $sessionRows->filter(
                        static fn (LectureClassSessionLecturer $row): bool => in_array((int) $row->employee_id, $primaryEmployeeIds, true),
                    )->values()
                    : collect();

                if ($filtered->isEmpty() && $sessionRows->isNotEmpty()) {
                    $filtered = collect([$sessionRows->first()]);
                }
            } else {
                $filtered = $sessionRows;
            }

            foreach ($filtered as $row) {
                $currentStatus = filled($row->attendance_status) ? (string) $row->attendance_status : null;
                $attendanceLabel = $currentStatus !== null
                    ? ($statusLabels[$currentStatus] ?? $currentStatus)
                    : __('academic.class_data.lecture_sessions.empty.not_recorded');

                $options[(int) $row->getKey()] = sprintf(
                    '%s — %s (%s: %s)',
                    $classLabel,
                    $row->employee_display_label,
                    __('academic.class_data.lecture_sessions.bulk_modal.columns.attendance'),
                    $attendanceLabel,
                );
            }
        }

        return $options;
    }

    /**
     * Build logic-free structured rows for ViewLectureSession lecturer & student attendance tables.
     *
     * @return array{
     *     can_edit_attendance: bool,
     *     lecturers: list<array{
     *         no: int,
     *         nip: string,
     *         name: string,
     *         display_label: string,
     *         is_substitute: bool,
     *         status: ?string,
     *         status_label: string,
     *         status_color: string,
     *         notes: string
     *     }>,
     *     students: list<array{
     *         no: int,
     *         nim: string,
     *         name: string,
     *         status: ?string,
     *         status_label: string,
     *         status_color: string,
     *         notes: string
     *     }>
     * }
     */
    public function buildViewAttendanceRows(LectureClassSession $session): array
    {
        $statusLabels = self::attendanceStatusOptions();
        $lecturers = [];
        $no = 1;

        foreach ($session->sessionLecturers as $row) {
            $employee = $row->employee;
            $nip = $employee instanceof Employee
                ? (filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'))
                : '-';
            $name = $employee instanceof Employee
                ? (string) ($employee->full_name_with_titles ?: $employee->full_name)
                : '-';
            $status = filled($row->attendance_status) ? (string) $row->attendance_status : null;

            $lecturers[] = [
                'no' => $no++,
                'nip' => $nip,
                'name' => $name,
                'display_label' => sprintf('%s - %s', $nip, $name),
                'is_substitute' => (bool) $row->is_substitute,
                'status' => $status,
                'status_label' => $status !== null ? ($statusLabels[$status] ?? $status) : '-',
                'status_color' => self::attendanceBadgeColor($status),
                'notes' => (string) ($row->attendance_notes ?? ''),
            ];
        }

        $students = [];
        $studentNo = 1;

        foreach ($session->studentAttendances as $row) {
            $status = filled($row->status) ? (string) $row->status : null;

            $students[] = [
                'no' => $studentNo++,
                'nim' => $row->resolved_nim,
                'name' => $row->resolved_name,
                'status' => $status,
                'status_label' => $status !== null ? ($statusLabels[$status] ?? $status) : '-',
                'status_color' => self::attendanceBadgeColor($status),
                'notes' => (string) ($row->notes ?? ''),
            ];
        }

        return [
            'can_edit_attendance' => $this->canEditAttendance($session),
            'lecturers' => $lecturers,
            'students' => $students,
        ];
    }

    /**
     * Extract virtual form state (session_lecturers, lecturer_attendances, student_attendances,
     * credits fallback, and RPS planned_topic default) for EditLectureSession.
     *
     * @return array<string, mixed>
     */
    public function extractFormStateFromRecord(LectureClassSession $session): array
    {
        $session->loadMissing([
            'lectureClass.course.learningPlans',
            'sessionLecturers.employee',
            'studentAttendances.student',
        ]);

        $sessionLecturers = [];
        $lecturerAttendances = [];
        $no = 1;

        foreach ($session->sessionLecturers as $row) {
            $employee = $row->employee;
            $nip = $employee instanceof Employee
                ? (filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'))
                : '-';
            $name = $employee instanceof Employee
                ? (string) ($employee->full_name_with_titles ?: $employee->full_name)
                : '-';

            $sessionLecturers[] = [
                'employee_id' => (int) $row->employee_id,
                'is_substitute' => (bool) $row->is_substitute,
            ];

            $lecturerAttendances[] = [
                'no' => $no++,
                'employee_id' => (int) $row->employee_id,
                'nip' => $nip,
                'name' => $name,
                'attendance_status' => filled($row->attendance_status) ? (string) $row->attendance_status : null,
                'attendance_notes' => (string) ($row->attendance_notes ?? ''),
            ];
        }

        $studentAttendances = [];
        $studentNo = 1;

        foreach ($session->studentAttendances as $row) {
            $studentAttendances[] = [
                'id' => (int) $row->getKey(),
                'no' => $studentNo++,
                'student_nim' => $row->resolved_nim,
                'student_name' => $row->resolved_name,
                'status' => filled($row->status) ? (string) $row->status : null,
                'notes' => (string) ($row->notes ?? ''),
            ];
        }

        return [
            'start_time' => substr((string) $session->start_time, 0, 5),
            'end_time' => substr((string) $session->end_time, 0, 5),
            'credits' => $session->credits !== null
                ? (float) $session->credits
                : $session->effective_credits,
            'planned_topic' => $this->resolveDefaultPlannedTopic($session),
            'session_lecturers' => $sessionLecturers,
            'lecturer_attendances' => $lecturerAttendances,
            'student_attendances' => $studentAttendances,
        ];
    }

    /**
     * Atomically update session fields, track first-fill Pengisi Materi, sync lecturers
     * and attendance records (when status is Dimulai/Selesai), and recalculate monitoring flags.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSessionFromForm(
        LectureClassSession $session,
        array $data,
        ?User $actor = null,
    ): LectureClassSession {
        return DB::transaction(function () use ($session, $data, $actor): LectureClassSession {
            $wasActualTopicBlank = blank($session->actual_topic);
            $newActualTopic = filled($data['actual_topic'] ?? null) ? trim((string) $data['actual_topic']) : null;
            $newStatus = (string) ($data['status'] ?? $session->status ?? LectureClassSession::STATUS_SCHEDULED);

            if (! array_key_exists($newStatus, self::sessionStatusOptions())) {
                $newStatus = LectureClassSession::STATUS_SCHEDULED;
            }

            $learningMethod = (string) ($data['learning_method'] ?? $session->learning_method ?? LectureClass::LEARNING_METHOD_OFFLINE);
            if (! array_key_exists($learningMethod, LectureClassService::learningMethodOptions())) {
                $learningMethod = LectureClass::LEARNING_METHOD_OFFLINE;
            }

            $updates = [
                'session_number' => max(1, (int) ($data['session_number'] ?? $session->session_number ?? 1)),
                'session_date' => $data['session_date'] ?? $session->session_date,
                'start_time' => substr(trim((string) ($data['start_time'] ?? $session->start_time)), 0, 5),
                'end_time' => substr(trim((string) ($data['end_time'] ?? $session->end_time)), 0, 5),
                'meeting_type_id' => filled($data['meeting_type_id'] ?? null) ? (int) $data['meeting_type_id'] : null,
                'group_number' => filled($data['group_number'] ?? null) ? max(1, (int) $data['group_number']) : 1,
                'learning_method' => $learningMethod,
                'room_id' => filled($data['room_id'] ?? null) ? (int) $data['room_id'] : null,
                'status' => $newStatus,
                'credits' => isset($data['credits']) && $data['credits'] !== '' && is_numeric($data['credits'])
                    ? round((float) $data['credits'], 2)
                    : null,
                'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
                'planned_topic' => filled($data['planned_topic'] ?? null) ? trim((string) $data['planned_topic']) : null,
                'actual_topic' => $newActualTopic,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ];

            if ($newStatus === LectureClassSession::STATUS_STARTED) {
                $updates['started_at'] = $session->started_at ?? now();
            } elseif ($newStatus === LectureClassSession::STATUS_COMPLETED) {
                $updates['started_at'] = $session->started_at ?? now();
                $updates['completed_at'] = $session->completed_at ?? now();
                $updates['completion_source'] = $session->completion_source
                    ?: LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL;
            }

            // Record Pengisi Materi strictly on the first non-empty Realisasi Materi fill
            if ($wasActualTopicBlank && filled($newActualTopic) && $session->topic_filled_at === null) {
                $actorEmployeeId = $actor?->lecturer()->value('id');
                $updates['topic_filled_by_employee_id'] = $actorEmployeeId !== null ? (int) $actorEmployeeId : null;
                $updates['topic_filled_by_user_id'] = $actor instanceof User ? (int) $actor->getKey() : null;
                $updates['topic_filled_at'] = now();
            }

            $session->update($updates);

            $canEditAttendance = self::isAttendanceEditableStatus($newStatus);
            $validAttendanceStatuses = self::attendanceStatusOptions();

            // Build lookup of submitted lecturer attendance keyed by employee_id
            $submittedLecturerAtt = [];
            foreach (is_array($data['lecturer_attendances'] ?? null) ? $data['lecturer_attendances'] : [] as $attRow) {
                if (! is_array($attRow) || ! is_numeric($attRow['employee_id'] ?? null)) {
                    continue;
                }

                $empId = (int) $attRow['employee_id'];
                $rawStatus = filled($attRow['attendance_status'] ?? null) ? (string) $attRow['attendance_status'] : null;
                $statusVal = $rawStatus !== null && array_key_exists($rawStatus, $validAttendanceStatuses) ? $rawStatus : null;

                $submittedLecturerAtt[$empId] = [
                    'attendance_status' => $statusVal,
                    'attendance_notes' => filled($attRow['attendance_notes'] ?? null) ? trim((string) $attRow['attendance_notes']) : null,
                ];
            }

            // Sync sessionLecturers while preserving attendance metadata for retained employees
            $existingLecturerMap = $session->sessionLecturers()->get()->keyBy('employee_id');
            $lecturerRows = is_array($data['session_lecturers'] ?? null) ? $data['session_lecturers'] : [];
            $keptEmployeeIds = [];

            foreach ($lecturerRows as $row) {
                if (! is_array($row) || ! is_numeric($row['employee_id'] ?? null)) {
                    continue;
                }

                $empId = (int) $row['employee_id'];
                if ($empId <= 0 || in_array($empId, $keptEmployeeIds, true)) {
                    continue;
                }

                $keptEmployeeIds[] = $empId;
                $isSubstitute = (bool) ($row['is_substitute'] ?? false);

                /** @var LectureClassSessionLecturer|null $existing */
                $existing = $existingLecturerMap->get($empId);

                $lecturerPayload = [
                    'is_substitute' => $isSubstitute,
                ];

                if ($canEditAttendance && array_key_exists($empId, $submittedLecturerAtt)) {
                    $newAttStatus = $submittedLecturerAtt[$empId]['attendance_status'];
                    $lecturerPayload['attendance_status'] = $newAttStatus;
                    $lecturerPayload['attendance_notes'] = $submittedLecturerAtt[$empId]['attendance_notes'];

                    if ($newAttStatus !== null) {
                        $lecturerPayload['attendance_recorded_at'] = ($existing !== null && $existing->attendance_status === $newAttStatus && $existing->attendance_recorded_at !== null)
                            ? $existing->attendance_recorded_at
                            : now();
                    } else {
                        $lecturerPayload['attendance_recorded_at'] = null;
                    }
                }

                if ($existing instanceof LectureClassSessionLecturer) {
                    $existing->update($lecturerPayload);
                } else {
                    $session->sessionLecturers()->create(array_merge(
                        ['employee_id' => $empId],
                        $lecturerPayload,
                    ));
                }
            }

            // Delete lecturers removed from the Repeater
            $session->sessionLecturers()
                ->when($keptEmployeeIds !== [], static fn (Builder $query): Builder => $query->whereNotIn('employee_id', $keptEmployeeIds))
                ->when($keptEmployeeIds === [], static fn (Builder $query): Builder => $query)
                ->delete();

            // Sync student attendance rows strictly when status is Dimulai or Selesai
            if ($canEditAttendance && Schema::hasTable('lecture_class_session_student_attendances')) {
                $existingStudents = $session->studentAttendances()->get()->keyBy('id');

                foreach (is_array($data['student_attendances'] ?? null) ? $data['student_attendances'] : [] as $studentRow) {
                    if (! is_array($studentRow) || ! is_numeric($studentRow['id'] ?? null)) {
                        continue;
                    }

                    /** @var LectureClassSessionStudentAttendance|null $studentRecord */
                    $studentRecord = $existingStudents->get((int) $studentRow['id']);
                    if (! $studentRecord instanceof LectureClassSessionStudentAttendance) {
                        continue;
                    }

                    $rawStatus = filled($studentRow['status'] ?? null) ? (string) $studentRow['status'] : null;
                    $statusVal = $rawStatus !== null && array_key_exists($rawStatus, $validAttendanceStatuses) ? $rawStatus : null;
                    $notesVal = filled($studentRow['notes'] ?? null) ? trim((string) $studentRow['notes']) : null;

                    $studentRecord->update([
                        'status' => $statusVal,
                        'notes' => $notesVal,
                        'recorded_at' => $statusVal !== null
                            ? ($studentRecord->status === $statusVal && $studentRecord->recorded_at !== null ? $studentRecord->recorded_at : now())
                            : null,
                    ]);
                }
            }

            $this->recalculateSessionAttendanceFlags($session);

            return $session->refresh();
        });
    }
}
