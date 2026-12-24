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
                'planned_topic' => filled($data['planned_topic'] ?? null) ? trim((string) $data['planned_topic']) : null,
                'actual_topic' => $newActualTopic,
            ];

            if (array_key_exists('credits', $data)) {
                $updates['credits'] = isset($data['credits']) && $data['credits'] !== '' && is_numeric($data['credits'])
                    ? round((float) $data['credits'], 2)
                    : null;
            }

            if (array_key_exists('location', $data)) {
                $updates['location'] = filled($data['location']) ? trim((string) $data['location']) : null;
            }

            if (array_key_exists('notes', $data)) {
                $updates['notes'] = filled($data['notes']) ? trim((string) $data['notes']) : null;
            }

            if (array_key_exists('room_notes', $data)) {
                $updates['room_notes'] = filled($data['room_notes']) ? trim((string) $data['room_notes']) : null;
            }

            if (array_key_exists('material_attachments', $data)) {
                $attachments = is_array($data['material_attachments'])
                    ? array_values(array_filter(array_map(
                        static fn (mixed $item): string => is_string($item) ? trim($item) : '',
                        $data['material_attachments'],
                    )))
                    : [];
                $updates['material_attachments'] = $attachments !== [] ? $attachments : null;
            }

            if (array_key_exists('material_url', $data)) {
                $updates['material_url'] = filled($data['material_url']) ? trim((string) $data['material_url']) : null;
            }

            if (array_key_exists('attendance_document_path', $data)) {
                $updates['attendance_document_path'] = filled($data['attendance_document_path'])
                    ? trim((string) $data['attendance_document_path'])
                    : null;
            }

            if (array_key_exists('journal_document_path', $data)) {
                $updates['journal_document_path'] = filled($data['journal_document_path'])
                    ? trim((string) $data['journal_document_path'])
                    : null;
            }

            if ($newStatus === LectureClassSession::STATUS_STARTED) {
                $updates['started_at'] = $session->started_at ?? now();
            } elseif ($newStatus === LectureClassSession::STATUS_COMPLETED) {
                $updates['started_at'] = $session->started_at ?? now();
                $updates['completed_at'] = $session->completed_at ?? now();
                $updates['completion_source'] = $session->completion_source
                    ?: LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL;
            }

            // Record Pengisi Materi strictly on the first non-empty Realisasi Materi fill
            $hasNonEmptyActualTopic = $newActualTopic !== null && trim(strip_tags($newActualTopic)) !== '';
            if ($wasActualTopicBlank && $hasNonEmptyActualTopic && $session->topic_filled_at === null) {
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

    /**
     * Format an employee checkbox label as "{NIDN/NUPTK/NIP} - {Full Name With Titles}".
     */
    public function formatLecturerIdentifierLabel(Employee $employee): string
    {
        $identifier = filled($employee->nidn)
            ? (string) $employee->nidn
            : (filled($employee->nuptk)
                ? (string) $employee->nuptk
                : (filled($employee->nip) ? (string) $employee->nip : '-'));

        $name = (string) ($employee->full_name_with_titles ?: $employee->full_name);

        return sprintf('%s - %s', $identifier, $name);
    }

    /**
     * Build checkbox options of class lecturers (falling back to active lecturers when class has none)
     * formatted as "{NIDN/NUPTK/NIP} - {Full Name}".
     *
     * @return array<int, string>
     */
    public function getClassLecturerCheckboxOptions(LectureClass $class): array
    {
        $class->loadMissing('lecturers.employee');

        $options = [];

        foreach ($class->lecturers as $assignment) {
            $employee = $assignment->employee;

            if ($employee instanceof Employee) {
                $options[(int) $employee->getKey()] = $this->formatLecturerIdentifierLabel($employee);
            }
        }

        if ($options !== []) {
            return $options;
        }

        return Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatLecturerIdentifierLabel($employee),
            ])
            ->all();
    }

    /**
     * Generate or update 'scheduled' LectureClassSession rows (1..meeting_count) from the class's
     * weekly schedules, syncing class lecturers (respecting LectureClassLecturer.session_numbers)
     * and pulling default planned_topic from RPS without ever touching started/completed/rescheduled rows.
     *
     * @return array{created: int, updated: int, preserved: int}
     */
    public function generatePlanForClass(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'weeklySchedules',
            'lecturers',
            'course.learningPlans',
            'sessions',
        ]);

        if ($class->weeklySchedules->isEmpty()) {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.no_weekly_schedule'));
        }

        $startDateRaw = $class->start_date?->toDateString()
            ?? $class->academicPeriod?->lecture_start_date?->toDateString();

        if (blank($startDateRaw)) {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.no_start_date'));
        }

        $target = max(1, (int) ($class->meeting_count ?: 16));
        $stepDays = $class->is_biweekly_schedule ? 14 : 7;
        $startDate = Carbon::parse($startDateRaw)->startOfDay();
        $slotCount = max(1, $class->weeklySchedules->count());
        $wavesNeeded = (int) ceil($target / $slotCount) + 1;

        $candidates = [];

        foreach ($class->weeklySchedules as $slot) {
            $slotDay = (int) $slot->day_of_week;

            if ($slotDay < 1 || $slotDay > 7) {
                continue;
            }

            $offsetDays = ($slotDay - $startDate->dayOfWeekIso + 7) % 7;
            $firstDate = $startDate->copy()->addDays($offsetDays);

            for ($wave = 0; $wave < $wavesNeeded; $wave++) {
                $sessionDate = $firstDate->copy()->addDays($wave * $stepDays);
                $candidates[] = [
                    'date' => $sessionDate->toDateString(),
                    'start_time' => substr((string) $slot->start_time, 0, 5),
                    'end_time' => substr((string) $slot->end_time, 0, 5),
                    'meeting_type_id' => $slot->meeting_type_id,
                    'learning_method' => (string) ($slot->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
                    'room_id' => $slot->room_id,
                    'sort_order' => (int) $slot->sort_order,
                ];
            }
        }

        if ($candidates === []) {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.no_weekly_schedule'));
        }

        usort($candidates, static fn (array $a, array $b): int => [$a['date'], $a['start_time'], $a['sort_order']]
            <=> [$b['date'], $b['start_time'], $b['sort_order']]);

        $planned = array_slice($candidates, 0, $target);
        $rpsTopicBySession = $this->resolveRpsTopicsBySessionNumber($class);
        $classLecturers = $class->lecturers;
        $defaultCredits = $class->effective_credits > 0 ? round($class->effective_credits, 2) : null;

        return DB::transaction(function () use ($class, $planned, $rpsTopicBySession, $classLecturers, $defaultCredits): array {
            $existingByNumber = LectureClassSession::query()
                ->where('lecture_class_id', $class->getKey())
                ->where('group_number', 1)
                ->lockForUpdate()
                ->get()
                ->keyBy('session_number');

            $createdCount = 0;
            $updatedCount = 0;
            $preservedCount = 0;

            foreach ($planned as $index => $entry) {
                $sessionNumber = $index + 1;
                $lecturerIds = $this->resolveLecturerIdsForSessionNumber($classLecturers, $sessionNumber);
                $rpsTopic = $rpsTopicBySession[$sessionNumber] ?? null;

                /** @var LectureClassSession|null $existing */
                $existing = $existingByNumber->get($sessionNumber);

                if ($existing instanceof LectureClassSession) {
                    if (in_array((string) $existing->status, LectureClassSession::PROTECTED_STATUSES, true)) {
                        $preservedCount++;

                        continue;
                    }

                    $updatePayload = [
                        'session_date' => $entry['date'],
                        'start_time' => $entry['start_time'],
                        'end_time' => $entry['end_time'],
                        'meeting_type_id' => $entry['meeting_type_id'],
                        'learning_method' => $entry['learning_method'],
                        'room_id' => $entry['room_id'],
                    ];

                    if (blank($existing->planned_topic) && filled($rpsTopic)) {
                        $updatePayload['planned_topic'] = $rpsTopic;
                    }

                    $existing->update($updatePayload);

                    if ($lecturerIds !== []) {
                        $this->syncSessionLecturersPreservingAttendance($existing, $lecturerIds);
                    }

                    $updatedCount++;

                    continue;
                }

                $created = $class->sessions()->create([
                    'session_number' => $sessionNumber,
                    'group_number' => 1,
                    'session_date' => $entry['date'],
                    'start_time' => $entry['start_time'],
                    'end_time' => $entry['end_time'],
                    'meeting_type_id' => $entry['meeting_type_id'],
                    'learning_method' => $entry['learning_method'],
                    'room_id' => $entry['room_id'],
                    'credits' => $defaultCredits,
                    'planned_topic' => $rpsTopic,
                    'status' => LectureClassSession::STATUS_SCHEDULED,
                ]);

                if ($lecturerIds !== []) {
                    $this->syncSessionLecturersPreservingAttendance($created, $lecturerIds);
                }

                $createdCount++;
            }

            return [
                'created' => $createdCount,
                'updated' => $updatedCount,
                'preserved' => $preservedCount,
            ];
        });
    }

    /**
     * Create a single scheduled LectureClassSession for a class inside a database transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSessionForClass(LectureClass $class, array $data): LectureClassSession
    {
        $sessionNumber = max(1, (int) ($data['session_number'] ?? 1));
        $sessionDate = trim((string) ($data['session_date'] ?? ''));
        $startTime = substr(trim((string) ($data['start_time'] ?? '')), 0, 5);
        $endTime = substr(trim((string) ($data['end_time'] ?? '')), 0, 5);

        if ($sessionDate === '' || $startTime === '' || $endTime === '') {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.invalid_schedule_time'));
        }

        if ($endTime <= $startTime) {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.end_time_before_start'));
        }

        $learningMethod = (string) ($data['learning_method'] ?? LectureClass::LEARNING_METHOD_OFFLINE);
        if (! array_key_exists($learningMethod, LectureClassService::learningMethodOptions())) {
            $learningMethod = LectureClass::LEARNING_METHOD_OFFLINE;
        }

        $roomId = filled($data['room_id'] ?? null) && is_numeric($data['room_id'])
            ? (int) $data['room_id']
            : null;

        if ($learningMethod !== LectureClass::LEARNING_METHOD_ONLINE && $roomId === null) {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.room_required_offline'));
        }

        $meetingTypeId = filled($data['meeting_type_id'] ?? null) && is_numeric($data['meeting_type_id'])
            ? (int) $data['meeting_type_id']
            : null;

        $groupNumber = filled($data['group_number'] ?? null) && is_numeric($data['group_number'])
            ? max(1, (int) $data['group_number'])
            : 1;

        $employeeIds = $this->normalizePositiveIntegerIds(is_array($data['employee_ids'] ?? null) ? $data['employee_ids'] : []);
        $rpsTopic = $this->resolveRpsTopicsBySessionNumber($class)[$sessionNumber] ?? null;

        return DB::transaction(function () use (
            $class,
            $sessionNumber,
            $sessionDate,
            $startTime,
            $endTime,
            $meetingTypeId,
            $learningMethod,
            $roomId,
            $groupNumber,
            $employeeIds,
            $rpsTopic,
        ): LectureClassSession {
            $session = $class->sessions()->create([
                'session_number' => $sessionNumber,
                'group_number' => $groupNumber,
                'session_date' => $sessionDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'meeting_type_id' => $meetingTypeId,
                'learning_method' => $learningMethod,
                'room_id' => $learningMethod === LectureClass::LEARNING_METHOD_ONLINE && $roomId === null ? null : $roomId,
                'credits' => $class->effective_credits > 0 ? round($class->effective_credits, 2) : null,
                'planned_topic' => $rpsTopic,
                'status' => LectureClassSession::STATUS_SCHEDULED,
            ]);

            if ($employeeIds !== []) {
                $this->syncSessionLecturersPreservingAttendance($session, $employeeIds);
            }

            return $session->refresh();
        });
    }

    /**
     * Bulk update meeting_type_id for the given lecture session IDs inside a transaction.
     *
     * @param  array<int, int|string>  $sessionIds
     */
    public function bulkUpdateMeetingType(array $sessionIds, int $meetingTypeId): int
    {
        $normalizedIds = $this->normalizePositiveIntegerIds($sessionIds);

        if ($normalizedIds === [] || $meetingTypeId <= 0) {
            return 0;
        }

        return DB::transaction(static fn (): int => LectureClassSession::query()
            ->whereIn('id', $normalizedIds)
            ->update([
                'meeting_type_id' => $meetingTypeId,
                'updated_at' => now(),
            ]));
    }

    /**
     * Bulk update learning_method and room_id for the given lecture session IDs inside a transaction.
     *
     * @param  array<int, int|string>  $sessionIds
     */
    public function bulkUpdateLearningMethod(array $sessionIds, string $learningMethod, ?int $roomId): int
    {
        if (! array_key_exists($learningMethod, LectureClassService::learningMethodOptions())) {
            throw new InvalidArgumentException("Unsupported learning method [{$learningMethod}].");
        }

        $normalizedIds = $this->normalizePositiveIntegerIds($sessionIds);

        if ($normalizedIds === []) {
            return 0;
        }

        $effectiveRoomId = $learningMethod === LectureClass::LEARNING_METHOD_ONLINE && $roomId === null
            ? null
            : ($roomId !== null && $roomId > 0 ? $roomId : null);

        if ($learningMethod !== LectureClass::LEARNING_METHOD_ONLINE && $effectiveRoomId === null) {
            throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.room_required_offline'));
        }

        return DB::transaction(static fn (): int => LectureClassSession::query()
            ->whereIn('id', $normalizedIds)
            ->update([
                'learning_method' => $learningMethod,
                'room_id' => $effectiveRoomId,
                'updated_at' => now(),
            ]));
    }

    /**
     * Bulk synchronize sessionLecturers on selected sessions inside a transaction,
     * preserving existing attendance_status and notes for lecturers who remain assigned.
     *
     * @param  array<int, int|string>  $sessionIds
     * @param  array<int, int|string>  $employeeIds
     */
    public function bulkUpdateSessionLecturers(array $sessionIds, array $employeeIds): int
    {
        $normalizedSessionIds = $this->normalizePositiveIntegerIds($sessionIds);
        $normalizedEmployeeIds = $this->normalizePositiveIntegerIds($employeeIds);

        if ($normalizedSessionIds === [] || $normalizedEmployeeIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($normalizedSessionIds, $normalizedEmployeeIds): int {
            $sessions = LectureClassSession::query()
                ->whereIn('id', $normalizedSessionIds)
                ->lockForUpdate()
                ->get();

            foreach ($sessions as $session) {
                $this->syncSessionLecturersPreservingAttendance($session, $normalizedEmployeeIds);
                $this->recalculateSessionAttendanceFlags($session);
            }

            return $sessions->count();
        });
    }

    /**
     * Save inline bulk-edited schedule rows for a LectureClass strictly on 'scheduled' sessions,
     * rejecting or skipping any started/completed/rescheduled rows cleanly inside a transaction.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return array{updated: int, skipped_protected: int}
     */
    public function saveBulkEditedSessions(LectureClass $class, array $rows): array
    {
        if ($rows === []) {
            return ['updated' => 0, 'skipped_protected' => 0];
        }

        return DB::transaction(function () use ($class, $rows): array {
            $existingSessions = LectureClassSession::query()
                ->where('lecture_class_id', $class->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $updated = 0;
            $skippedProtected = 0;

            foreach ($rows as $key => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $sessionId = is_numeric($row['id'] ?? null)
                    ? (int) $row['id']
                    : (is_numeric($key) ? (int) $key : 0);

                /** @var LectureClassSession|null $session */
                $session = $existingSessions->get($sessionId);

                if (! $session instanceof LectureClassSession) {
                    continue;
                }

                if ((string) $session->status !== LectureClassSession::STATUS_SCHEDULED) {
                    $skippedProtected++;

                    continue;
                }

                $sessionDate = trim((string) ($row['session_date'] ?? ''));
                $startTime = substr(trim((string) ($row['start_time'] ?? '')), 0, 5);
                $endTime = substr(trim((string) ($row['end_time'] ?? '')), 0, 5);

                if ($sessionDate === '' || $startTime === '' || $endTime === '') {
                    throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.bulk_row_missing_time', [
                        'session' => $session->session_number,
                    ]));
                }

                if ($endTime <= $startTime) {
                    throw new InvalidArgumentException(__('academic.class_data.class_schedules.errors.bulk_row_invalid_time', [
                        'session' => $session->session_number,
                    ]));
                }

                $learningMethod = (string) ($row['learning_method'] ?? LectureClass::LEARNING_METHOD_OFFLINE);
                if (! array_key_exists($learningMethod, LectureClassService::learningMethodOptions())) {
                    $learningMethod = LectureClass::LEARNING_METHOD_OFFLINE;
                }

                $roomId = filled($row['room_id'] ?? null) && is_numeric($row['room_id'])
                    ? (int) $row['room_id']
                    : null;

                if ($learningMethod === LectureClass::LEARNING_METHOD_ONLINE && $roomId === null) {
                    $roomId = null;
                }

                $meetingTypeId = filled($row['meeting_type_id'] ?? null) && is_numeric($row['meeting_type_id'])
                    ? (int) $row['meeting_type_id']
                    : null;

                $groupNumber = filled($row['group_number'] ?? null) && is_numeric($row['group_number'])
                    ? max(1, (int) $row['group_number'])
                    : 1;

                $employeeIds = $this->normalizePositiveIntegerIds(
                    is_array($row['employee_ids'] ?? null) ? $row['employee_ids'] : [],
                );

                $session->update([
                    'session_date' => $sessionDate,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'learning_method' => $learningMethod,
                    'room_id' => $roomId,
                    'meeting_type_id' => $meetingTypeId,
                    'group_number' => $groupNumber,
                ]);

                $this->syncSessionLecturersPreservingAttendance($session, $employeeIds);
                $updated++;
            }

            return [
                'updated' => $updated,
                'skipped_protected' => $skippedProtected,
            ];
        });
    }

    /**
     * Build logic-free payload for the Edit Massal inline bulk-edit view on ManageLectureClassSchedules.
     *
     * @return array{
     *     display_rows: list<array<string, mixed>>,
     *     editable_rows: array<int, array<string, mixed>>,
     *     options: array<string, array<int|string, string>>
     * }
     */
    public function buildBulkEditPayload(LectureClass $class): array
    {
        $sessions = $class->sessions()
            ->with(['meetingType', 'room', 'sessionLecturers.employee'])
            ->orderBy('session_number')
            ->orderBy('group_number')
            ->get();

        $statusLabels = self::sessionStatusOptions();
        $methodLabels = LectureClassService::learningMethodOptions();
        $timeSlots = LectureClassService::timeSlotOptions();

        foreach (['11:40', '13:40', '15:20', '17:20'] as $extra) {
            $timeSlots[$extra] = $extra;
        }

        $displayRows = [];
        $editableRows = [];
        $locale = app()->getLocale();

        foreach ($sessions as $session) {
            $sessionId = (int) $session->getKey();
            $start = substr((string) $session->start_time, 0, 5);
            $end = substr((string) $session->end_time, 0, 5);

            if ($start !== '') {
                $timeSlots[$start] = $start;
            }

            if ($end !== '') {
                $timeSlots[$end] = $end;
            }

            $isEditable = (string) $session->status === LectureClassSession::STATUS_SCHEDULED;
            $lecturerNames = $session->sessionLecturers
                ->map(static fn (LectureClassSessionLecturer $item): ?string => $item->employee?->full_name_with_titles ?: $item->employee?->full_name)
                ->filter(static fn (?string $name): bool => filled($name))
                ->values()
                ->all();

            $employeeIds = $session->sessionLecturers
                ->pluck('employee_id')
                ->map(static fn (mixed $id): string => (string) ((int) $id))
                ->unique()
                ->values()
                ->all();

            sort($employeeIds, SORT_NUMERIC);

            $dateDisplay = $session->session_date !== null
                ? $session->session_date->copy()->locale($locale)->translatedFormat('l, j M Y')
                : '-';

            $displayRows[] = [
                'id' => $sessionId,
                'session_number' => (int) $session->session_number,
                'is_editable' => $isEditable,
                'date_display' => $dateDisplay,
                'time_display' => $start !== '' && $end !== ''
                    ? __('academic.class_data.class_schedules.time_range_display', ['start' => $start, 'end' => $end])
                    : '-',
                'learning_method_label' => $methodLabels[(string) $session->learning_method] ?? (string) $session->learning_method,
                'room_display' => $session->room_display_label,
                'meeting_type_label' => (string) ($session->meetingType?->name ?? '-'),
                'lecturer_names' => $lecturerNames,
                'group_display' => (int) ($session->group_number ?? 1) > 1 ? (string) $session->group_number : '-',
                'status' => (string) $session->status,
                'status_label' => $statusLabels[(string) $session->status] ?? (string) $session->status,
                'status_color' => self::statusBadgeColor((string) $session->status),
            ];

            if ($isEditable) {
                $editableRows[$sessionId] = [
                    'id' => $sessionId,
                    'session_date' => $session->session_date?->format('Y-m-d') ?? '',
                    'start_time' => $start,
                    'end_time' => $end,
                    'learning_method' => (string) ($session->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
                    'room_id' => $session->room_id !== null ? (string) ((int) $session->room_id) : '',
                    'meeting_type_id' => $session->meeting_type_id !== null ? (string) ((int) $session->meeting_type_id) : '',
                    'group_number' => (int) ($session->group_number ?? 1) > 1 ? (string) ((int) $session->group_number) : '',
                    'employee_ids' => $employeeIds,
                ];
            }
        }

        ksort($timeSlots);

        $groups = [];
        for ($i = 1; $i <= 10; $i++) {
            $groups[(string) $i] = (string) $i;
        }

        return [
            'display_rows' => $displayRows,
            'editable_rows' => $editableRows,
            'options' => [
                'time_slots' => $timeSlots,
                'learning_methods' => $methodLabels,
                'rooms' => $this->classService->getRoomOptions(),
                'meeting_types' => $this->classService->getMeetingTypeOptions(),
                'lecturers' => $this->getClassLecturerCheckboxOptions($class),
                'groups' => $groups,
            ],
        ];
    }

    /**
     * Synchronize session_lecturers while preserving attendance_status, notes, timestamps,
     * and substitute flag for lecturers who remain assigned to the session.
     *
     * @param  list<int>  $employeeIds
     */
    public function syncSessionLecturersPreservingAttendance(LectureClassSession $session, array $employeeIds): void
    {
        $existingMap = $session->sessionLecturers()->get()->keyBy('employee_id');

        foreach ($employeeIds as $empId) {
            if (! $existingMap->has($empId)) {
                $session->sessionLecturers()->create([
                    'employee_id' => $empId,
                    'is_substitute' => false,
                ]);
            }
        }

        $query = $session->sessionLecturers();

        if ($employeeIds !== []) {
            $query->whereNotIn('employee_id', $employeeIds);
        }

        $query->delete();
    }

    /**
     * Resolve RPS material text keyed by session_number for the class's course.
     *
     * @return array<int, string>
     */
    private function resolveRpsTopicsBySessionNumber(LectureClass $class): array
    {
        $course = $class->course;

        if (! $course instanceof Course || ! Schema::hasTable('course_learning_plans')) {
            return [];
        }

        $plans = $course->relationLoaded('learningPlans')
            ? $course->learningPlans
            : CourseLearningPlan::query()->where('course_id', $course->getKey())->get();

        $map = [];

        foreach ($plans as $plan) {
            foreach ([$plan->material_id, $plan->material_en] as $candidate) {
                $cleaned = trim(html_entity_decode(strip_tags((string) ($candidate ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($cleaned !== '') {
                    $map[(int) $plan->session_number] = $cleaned;

                    break;
                }
            }
        }

        return $map;
    }

    /**
     * Resolve class lecturer employee IDs eligible for a specific session number,
     * honoring LectureClassLecturer.session_numbers when restricted.
     *
     * @param  Collection<int, LectureClassLecturer>  $classLecturers
     * @return list<int>
     */
    private function resolveLecturerIdsForSessionNumber(Collection $classLecturers, int $sessionNumber): array
    {
        $ids = [];

        foreach ($classLecturers as $assignment) {
            $restricted = $assignment->session_numbers;

            if (is_array($restricted) && $restricted !== []) {
                $allowedNumbers = array_map('intval', $restricted);

                if (! in_array($sessionNumber, $allowedNumbers, true)) {
                    continue;
                }
            }

            $empId = (int) $assignment->employee_id;

            if ($empId > 0 && ! in_array($empId, $ids, true)) {
                $ids[] = $empId;
            }
        }

        return $ids;
    }

    /**
     * Normalize an array of raw values into unique positive integer IDs.
     *
     * @param  array<int|string, mixed>  $rawIds
     * @return list<int>
     */
    private function normalizePositiveIntegerIds(array $rawIds): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $rawIds),
            static fn (int $id): bool => $id > 0,
        )));
    }
}
