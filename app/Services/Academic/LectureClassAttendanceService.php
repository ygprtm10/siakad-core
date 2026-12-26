<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business service for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah > Presensi Kelas:
 * - Session attendance modal hydration & transactional save (lecturers + students)
 * - Class enrollment attendance statistics synchronization (attended_sessions_count & attendance_pct)
 * - Batch attendance validation (Validasi Presensi -> Valid / Tidak Valid)
 * - 4 printable A4 attendance report view-model builders (zero @php in Blade)
 */
class LectureClassAttendanceService
{
    public function __construct(
        public readonly LectureSessionService $sessionService,
        public readonly AcademicClassReportService $reportService,
    ) {}

    /**
     * Build view-ready modal payload for "Presensi Peserta Kelas" (lecturers + students).
     *
     * @return array{
     *     session_id: int,
     *     session_number: int,
     *     course_label: string,
     *     schedule_label: string,
     *     lecture_hours: string,
     *     all_lecturers_present: bool,
     *     all_students_present: bool,
     *     lecturers: list<array{
     *         no: int,
     *         employee_id: int,
     *         nip: string,
     *         name: string,
     *         is_substitute: bool,
     *         attendance_status: string,
     *         attendance_notes: string
     *     }>,
     *     students: list<array{
     *         no: int,
     *         row_key: string,
     *         enrollment_id: ?int,
     *         student_id: ?int,
     *         student_nim: string,
     *         student_name: string,
     *         krs_status: string,
     *         status: string,
     *         notes: string
     *     }>
     * }
     */
    public function getSessionAttendanceModalData(LectureClass $class, LectureClassSession $session): array
    {
        $class->loadMissing([
            'course',
            'lecturers.employee',
            'enrollments.student',
        ]);

        $session->loadMissing([
            'sessionLecturers.employee',
            'studentAttendances.student',
        ]);

        $course = $class->course;
        $courseLabel = $course instanceof Course
            ? sprintf('%s - %s (%s)', $course->code, $course->name, $class->name)
            : (string) $class->name;

        $locale = app()->getLocale();
        $datePart = $session->session_date !== null
            ? $session->session_date->copy()->locale($locale)->translatedFormat('l, j F Y')
            : '-';
        $start = substr((string) $session->start_time, 0, 5);
        $end = substr((string) $session->end_time, 0, 5);
        $timePart = ($start !== '' && $end !== '')
            ? __('academic.class_data.class_attendance.time_range_inline', ['start' => $start, 'end' => $end])
            : '-';
        $scheduleLabel = $datePart !== '-' && $timePart !== '-'
            ? sprintf('%s, %s', $datePart, $timePart)
            : $datePart;

        $hoursCount = $session->lecture_hours !== null && $session->lecture_hours > 0
            ? (int) $session->lecture_hours
            : max(1, (int) round($session->effective_credits));

        $lecturers = [];
        $lecturerNo = 1;

        if ($session->sessionLecturers->isNotEmpty()) {
            foreach ($session->sessionLecturers as $row) {
                $employee = $row->employee;
                $lecturers[] = [
                    'no' => $lecturerNo++,
                    'employee_id' => (int) $row->employee_id,
                    'nip' => $this->resolveEmployeeIdentifier($employee),
                    'name' => $employee instanceof Employee
                        ? (string) ($employee->full_name_with_titles ?: $employee->full_name)
                        : '-',
                    'is_substitute' => (bool) $row->is_substitute,
                    'attendance_status' => filled($row->attendance_status) ? (string) $row->attendance_status : '',
                    'attendance_notes' => (string) ($row->attendance_notes ?? ''),
                ];
            }
        } else {
            foreach ($class->lecturers as $assignment) {
                $employee = $assignment->employee;
                $lecturers[] = [
                    'no' => $lecturerNo++,
                    'employee_id' => (int) $assignment->employee_id,
                    'nip' => $this->resolveEmployeeIdentifier($employee),
                    'name' => $employee instanceof Employee
                        ? (string) ($employee->full_name_with_titles ?: $employee->full_name)
                        : '-',
                    'is_substitute' => false,
                    'attendance_status' => '',
                    'attendance_notes' => '',
                ];
            }
        }

        // Index existing session student attendance rows by student_id and student_nim
        $attendanceByStudentId = [];
        $attendanceByNim = [];
        $usedAttendanceIds = [];

        foreach ($session->studentAttendances as $att) {
            if ($att->student_id !== null) {
                $attendanceByStudentId[(int) $att->student_id] = $att;
            }

            $nimKey = $this->normalizeNimKey($att->resolved_nim);
            if ($nimKey !== '') {
                $attendanceByNim[$nimKey] = $att;
            }
        }

        $students = [];
        $studentNo = 1;
        $orderedEnrollments = $class->enrollments
            ->sortBy(static fn (LectureClassEnrollment $item): string => (string) $item->student_nim)
            ->values();

        foreach ($orderedEnrollments as $enrollment) {
            $nim = (string) ($enrollment->student_nim ?: $enrollment->student?->nim ?: '-');
            $nimKey = $this->normalizeNimKey($nim);

            /** @var LectureClassSessionStudentAttendance|null $matched */
            $matched = null;
            if ($enrollment->student_id !== null && isset($attendanceByStudentId[(int) $enrollment->student_id])) {
                $matched = $attendanceByStudentId[(int) $enrollment->student_id];
            } elseif ($nimKey !== '' && isset($attendanceByNim[$nimKey])) {
                $matched = $attendanceByNim[$nimKey];
            }

            if ($matched instanceof LectureClassSessionStudentAttendance) {
                $usedAttendanceIds[(int) $matched->getKey()] = true;
            }

            $students[] = [
                'no' => $studentNo++,
                'row_key' => 'enr_'.$enrollment->getKey(),
                'enrollment_id' => (int) $enrollment->getKey(),
                'student_id' => $enrollment->student_id !== null ? (int) $enrollment->student_id : null,
                'student_nim' => $nim,
                'student_name' => (string) ($enrollment->student_name ?: $enrollment->student?->full_name ?: '-'),
                'krs_status' => (string) ($enrollment->krs_status ?: LectureClassEnrollment::KRS_STATUS_APPROVED),
                'status' => $matched instanceof LectureClassSessionStudentAttendance && filled($matched->status)
                    ? (string) $matched->status
                    : '',
                'notes' => $matched instanceof LectureClassSessionStudentAttendance
                    ? (string) ($matched->notes ?? '')
                    : '',
            ];
        }

        // Preserve any legacy attendance row that is not yet in class enrollments
        foreach ($session->studentAttendances as $att) {
            if (isset($usedAttendanceIds[(int) $att->getKey()])) {
                continue;
            }

            $students[] = [
                'no' => $studentNo++,
                'row_key' => 'att_'.$att->getKey(),
                'enrollment_id' => null,
                'student_id' => $att->student_id !== null ? (int) $att->student_id : null,
                'student_nim' => $att->resolved_nim,
                'student_name' => $att->resolved_name,
                'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                'status' => filled($att->status) ? (string) $att->status : '',
                'notes' => (string) ($att->notes ?? ''),
            ];
        }

        $allLecturersPresent = $lecturers !== []
            && collect($lecturers)->every(static fn (array $row): bool => $row['attendance_status'] === LectureClassSessionLecturer::STATUS_PRESENT);

        $allStudentsPresent = $students !== []
            && collect($students)->every(static fn (array $row): bool => $row['status'] === LectureClassSessionStudentAttendance::STATUS_PRESENT);

        return [
            'session_id' => (int) $session->getKey(),
            'session_number' => (int) $session->session_number,
            'course_label' => $courseLabel,
            'schedule_label' => $scheduleLabel,
            'lecture_hours' => (string) $hoursCount,
            'all_lecturers_present' => $allLecturersPresent,
            'all_students_present' => $allStudentsPresent,
            'lecturers' => $lecturers,
            'students' => $students,
        ];
    }

    /**
     * Save lecturer and student attendance inputs transactionally for a single session,
     * then refresh session monitoring flags and class enrollment attendance percentages.
     *
     * @param  array<int|string, array<string, mixed>>  $lecturerInputs
     * @param  array<int|string, array<string, mixed>>  $studentInputs
     * @return array{lecturers_saved: int, students_saved: int}
     */
    public function saveSessionAttendance(
        LectureClass $class,
        LectureClassSession $session,
        array $lecturerInputs,
        array $studentInputs,
        string $snapshot,
    ): array {
        $validStatuses = LectureSessionService::attendanceStatusOptions();

        return DB::transaction(function () use ($class, $session, $lecturerInputs, $studentInputs, $validStatuses, $snapshot): array {
            $class = LectureClass::lockForUpdate()->findOrFail($class->getKey());
            $session = $class->sessions()->lockForUpdate()->findOrFail($session->getKey());
            $session->sessionLecturers()->lockForUpdate()->get();
            $session->studentAttendances()->lockForUpdate()->get();
            $current = $this->getSessionAttendanceModalData($class, $session);
            if ($snapshot !== hash('sha256', serialize($current))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'attendance' => __('academic.class_data.class_attendance.stale'),
                ]);
            }

            // Accept editable fields only. Resolve roster identities from the locked session.
            foreach (['lecturers' => &$lecturerInputs, 'students' => &$studentInputs] as $group => &$inputs) {
                $fields = $group === 'lecturers' ? ['attendance_status', 'attendance_notes'] : ['status', 'notes'];
                abort_unless(count($inputs) === count($current[$group]), 422);
                foreach ($current[$group] as $index => $original) {
                    $inputs[$index] = array_intersect_key($inputs[$index], array_flip($fields)) + $original;
                }
            }
            unset($inputs);
            $now = now();
            $lecturersSaved = 0;

            foreach ($lecturerInputs as $row) {
                if (! is_array($row) || ! is_numeric($row['employee_id'] ?? null)) {
                    continue;
                }

                $employeeId = (int) $row['employee_id'];
                if ($employeeId <= 0) {
                    continue;
                }

                $rawStatus = filled($row['attendance_status'] ?? null) ? trim((string) $row['attendance_status']) : null;
                $statusVal = ($rawStatus !== null && array_key_exists($rawStatus, $validStatuses)) ? $rawStatus : null;
                $notesVal = filled($row['attendance_notes'] ?? null) ? trim((string) $row['attendance_notes']) : null;

                $existingLecturer = LectureClassSessionLecturer::query()
                    ->where('lecture_class_session_id', $session->getKey())
                    ->where('employee_id', $employeeId)
                    ->first();

                $payload = [
                    'attendance_status' => $statusVal,
                    'attendance_notes' => $notesVal,
                    'attendance_recorded_at' => $statusVal !== null ? $now : null,
                ];

                if ($existingLecturer instanceof LectureClassSessionLecturer) {
                    $existingLecturer->update($payload);
                } else {
                    $session->sessionLecturers()->create(array_merge([
                        'employee_id' => $employeeId,
                        'is_substitute' => (bool) ($row['is_substitute'] ?? false),
                    ], $payload));
                }

                $lecturersSaved++;
            }

            $enrollments = $class->enrollments()->get();
            $enrollmentsById = $enrollments->keyBy('id');
            $enrollmentsByStudentId = $enrollments->whereNotNull('student_id')->keyBy('student_id');
            $enrollmentsByNim = $enrollments->keyBy(fn (LectureClassEnrollment $e): string => $this->normalizeNimKey($e->student_nim));

            $existingAttendances = $session->studentAttendances()->get();
            $studentsSaved = 0;

            foreach ($studentInputs as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $enrollmentId = is_numeric($row['enrollment_id'] ?? null) ? (int) $row['enrollment_id'] : null;
                $studentId = is_numeric($row['student_id'] ?? null) ? (int) $row['student_id'] : null;
                $studentNim = trim((string) ($row['student_nim'] ?? ''));
                $studentName = trim((string) ($row['student_name'] ?? ''));
                $nimKey = $this->normalizeNimKey($studentNim);

                /** @var LectureClassEnrollment|null $enrollment */
                $enrollment = null;
                if ($enrollmentId !== null && $enrollmentsById->has($enrollmentId)) {
                    $enrollment = $enrollmentsById->get($enrollmentId);
                } elseif ($studentId !== null && $enrollmentsByStudentId->has($studentId)) {
                    $enrollment = $enrollmentsByStudentId->get($studentId);
                } elseif ($nimKey !== '' && $enrollmentsByNim->has($nimKey)) {
                    $enrollment = $enrollmentsByNim->get($nimKey);
                }

                if ($enrollment instanceof LectureClassEnrollment) {
                    $studentId = $enrollment->student_id !== null ? (int) $enrollment->student_id : $studentId;
                    $studentNim = (string) ($enrollment->student_nim ?: $studentNim);
                    $studentName = (string) ($enrollment->student_name ?: $studentName);
                    $nimKey = $this->normalizeNimKey($studentNim);
                }

                if ($studentId === null && $studentNim === '') {
                    continue;
                }

                $rawStatus = filled($row['status'] ?? null) ? trim((string) $row['status']) : null;
                $statusVal = ($rawStatus !== null && array_key_exists($rawStatus, $validStatuses)) ? $rawStatus : null;
                $notesVal = filled($row['notes'] ?? null) ? trim((string) $row['notes']) : null;

                $isApprovedKrs = ! $enrollment instanceof LectureClassEnrollment
                    || (string) $enrollment->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED;

                /** @var LectureClassSessionStudentAttendance|null $existing */
                $existing = $existingAttendances->first(function (LectureClassSessionStudentAttendance $item) use ($studentId, $nimKey): bool {
                    if ($studentId !== null && $item->student_id !== null && (int) $item->student_id === $studentId) {
                        return true;
                    }

                    return $nimKey !== '' && $this->normalizeNimKey($item->student_nim) === $nimKey;
                });

                $attendancePayload = [
                    'student_id' => $studentId,
                    'student_nim' => $studentNim !== '' ? $studentNim : null,
                    'student_name' => $studentName !== '' ? $studentName : null,
                    'status' => $statusVal,
                    'notes' => $notesVal,
                    'is_valid' => $isApprovedKrs,
                    'validated_at' => $isApprovedKrs && $statusVal !== null ? $now : null,
                    'recorded_at' => $statusVal !== null ? $now : null,
                ];

                if ($existing instanceof LectureClassSessionStudentAttendance) {
                    $existing->update($attendancePayload);
                } else {
                    $created = $session->studentAttendances()->create($attendancePayload);
                    $existingAttendances->push($created);
                }

                $studentsSaved++;
            }

            $this->sessionService->recalculateSessionAttendanceFlags($session);
            $this->syncClassEnrollmentAttendanceStats($class);

            return [
                'lecturers_saved' => $lecturersSaved,
                'students_saved' => $studentsSaved,
            ];
        });
    }

    /**
     * Recompute attended_sessions_count and attendance_pct for every enrollment of the class
     * using valid 'present' attendance records so Presensi Kelas, Peserta Kelas, and Nilai stay in sync.
     */
    public function syncClassEnrollmentAttendanceStats(LectureClass $class): void
    {
        if (
            ! Schema::hasTable('lecture_class_enrollments')
            || ! Schema::hasTable('lecture_class_session_student_attendances')
        ) {
            return;
        }

        $enrollments = $class->enrollments()->get();
        if ($enrollments->isEmpty()) {
            return;
        }

        $sessionIds = $class->sessions()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $meetingCount = max(1, (int) ($class->meeting_count ?: 16));

        $validPresentRows = $sessionIds !== []
            ? LectureClassSessionStudentAttendance::query()
                ->whereIn('lecture_class_session_id', $sessionIds)
                ->where('status', LectureClassSessionStudentAttendance::STATUS_PRESENT)
                ->where('is_valid', true)
                ->get(['lecture_class_session_id', 'student_id', 'student_nim'])
            : collect();

        foreach ($enrollments as $enrollment) {
            $enrollmentStudentId = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
            $enrollmentNimKey = $this->normalizeNimKey($enrollment->student_nim);

            $presentSessionIds = [];

            foreach ($validPresentRows as $att) {
                $matchesById = $enrollmentStudentId !== null
                    && $att->student_id !== null
                    && (int) $att->student_id === $enrollmentStudentId;
                $matchesByNim = $enrollmentNimKey !== ''
                    && $this->normalizeNimKey($att->student_nim) === $enrollmentNimKey;

                if ($matchesById || $matchesByNim) {
                    $presentSessionIds[(int) $att->lecture_class_session_id] = true;
                }
            }

            $presentCount = count($presentSessionIds);
            $pct = min(100.00, round(($presentCount / $meetingCount) * 100, 2));

            $enrollment->forceFill([
                'attended_sessions_count' => $presentCount,
                'attendance_pct' => $pct,
            ])->saveQuietly();
        }
    }

    /**
     * Batch-validate student attendance records for a LectureClass:
     * marks attendance rows as is_valid = true for approved-KRS enrollments with >= 1 recorded status.
     *
     * @return array{success: int, failed: int, message: string}
     */
    public function validateClassAttendance(LectureClass $class): array
    {
        $result = DB::transaction(function () use ($class): array {
            $enrollments = $class->enrollments()->orderBy('student_nim')->get();
            $sessionIds = $class->sessions()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            $allAttendances = $sessionIds !== []
                ? LectureClassSessionStudentAttendance::query()
                    ->whereIn('lecture_class_session_id', $sessionIds)
                    ->lockForUpdate()
                    ->get()
                : collect();

            $success = 0;
            $failed = 0;
            $now = now();

            foreach ($enrollments as $enrollment) {
                $studentId = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
                $nimKey = $this->normalizeNimKey($enrollment->student_nim);

                $studentRows = $allAttendances->filter(function (LectureClassSessionStudentAttendance $att) use ($studentId, $nimKey): bool {
                    if ($studentId !== null && $att->student_id !== null && (int) $att->student_id === $studentId) {
                        return true;
                    }

                    return $nimKey !== '' && $this->normalizeNimKey($att->student_nim) === $nimKey;
                });

                $recordedRows = $studentRows->filter(static fn (LectureClassSessionStudentAttendance $att): bool => filled($att->status));
                $isKrsApproved = (string) $enrollment->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED;

                if ($isKrsApproved && $recordedRows->isNotEmpty()) {
                    foreach ($recordedRows as $attRow) {
                        $attRow->update([
                            'is_valid' => true,
                            'validated_at' => $now,
                        ]);
                    }

                    $success++;
                } else {
                    $failed++;
                }
            }

            $this->syncClassEnrollmentAttendanceStats($class);

            return [
                'success' => $success,
                'failed' => $failed,
            ];
        });

        $message = __('academic.class_data.class_attendance.validation_banner', [
            'success' => $result['success'],
            'failed' => $result['failed'],
        ]);

        return [
            'success' => $result['success'],
            'failed' => $result['failed'],
            'message' => $message,
        ];
    }

    /**
     * Build data for ISI PRESENSI DOSEN (/academic/rep-isiabsensidosen/{lectureClass}).
     *
     * @return array<string, mixed>
     */
    public function buildLecturerAttendanceSheetData(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course',
            'lecturers.employee',
            'weeklySchedules.room',
            'sessions.sessionLecturers.employee',
        ]);

        $sessions = $class->sessions->sortBy('session_number')->values();
        $sessionColumns = $this->buildSessionColumns($sessions);
        $lecturers = $this->collectUniqueClassLecturers($class, $sessions);

        $rows = [];
        $no = 1;

        foreach ($lecturers as $empId => $meta) {
            $cells = [];

            foreach ($sessions as $session) {
                $match = $session->sessionLecturers->firstWhere('employee_id', $empId);
                $cells[] = $this->mapAttendanceCode($match?->attendance_status);
            }

            $rows[] = [
                'no' => $no++,
                'nip' => $meta['nip'],
                'name' => $meta['name'],
                'cells' => $cells,
            ];
        }

        return [
            'title' => __('academic.class_data.class_attendance.reports.lecturer_sheet_title'),
            'orientation' => 'landscape',
            'use_kop' => true,
            'kop' => $this->reportService->buildKopHeader(),
            'back_url' => LectureClassResource::getUrl('attendance', ['record' => $class], panel: 'academic'),
            'meta' => $this->buildCommonReportMeta($class),
            'session_columns' => $sessionColumns,
            'rows' => $rows,
        ];
    }

    /**
     * Build data for REKAP PRESENSI DOSEN (/academic/rep-rekapabsendosen/{lectureClass}).
     *
     * @return array<string, mixed>
     */
    public function buildLecturerAttendanceRecapData(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course',
            'lecturers.employee',
            'weeklySchedules.room',
            'sessions.sessionLecturers.employee',
        ]);

        $sessions = $class->sessions->sortBy('session_number')->values();
        $lecturers = $this->collectUniqueClassLecturers($class, $sessions);
        $totalSessions = $sessions->count();

        $rows = [];
        $no = 1;

        foreach ($lecturers as $empId => $meta) {
            $present = 0;
            $absent = 0;
            $assignedSessions = 0;

            foreach ($sessions as $session) {
                $match = $session->sessionLecturers->firstWhere('employee_id', $empId);
                if (! $match instanceof LectureClassSessionLecturer) {
                    continue;
                }

                $assignedSessions++;

                if ($match->attendance_status === LectureClassSessionLecturer::STATUS_PRESENT) {
                    $present++;
                } elseif ($match->attendance_status === LectureClassSessionLecturer::STATUS_ABSENT) {
                    $absent++;
                }
            }

            $denominator = $assignedSessions > 0 ? $assignedSessions : max(1, $totalSessions);
            $pct = $totalSessions > 0 ? round(($present / $denominator) * 100, 2) : 0.00;

            $rows[] = [
                'no' => $no++,
                'nip' => $meta['nip'],
                'name' => $meta['name'],
                'absent' => $absent,
                'present' => $present,
                'percentage' => number_format($pct, 2, '.', ''),
            ];
        }

        return [
            'title' => __('academic.class_data.class_attendance.reports.lecturer_recap_title'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'kop' => $this->reportService->buildKopHeader(),
            'back_url' => LectureClassResource::getUrl('attendance', ['record' => $class], panel: 'academic'),
            'meta' => $this->buildCommonReportMeta($class),
            'rows' => $rows,
            'signatory' => $this->buildKaprodiSignatory($class->studyProgram),
        ];
    }

    /**
     * Build data for ISI PRESENSI MAHASISWA (/academic/rep-isiabsensi/{lectureClass}).
     *
     * @return array<string, mixed>
     */
    public function buildStudentAttendanceSheetData(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course',
            'lecturers.employee',
            'weeklySchedules.room',
            'enrollments.student',
            'sessions.studentAttendances',
        ]);

        $sessions = $class->sessions->sortBy('session_number')->values();
        $sessionColumns = $this->buildSessionColumns($sessions);
        $enrollments = $class->enrollments
            ->sortBy(static fn (LectureClassEnrollment $item): string => (string) $item->student_nim)
            ->values();

        $rows = [];
        $no = 1;

        foreach ($enrollments as $enrollment) {
            $studentId = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
            $nimKey = $this->normalizeNimKey($enrollment->student_nim);
            $cells = [];

            foreach ($sessions as $session) {
                $match = $session->studentAttendances->first(function (LectureClassSessionStudentAttendance $att) use ($studentId, $nimKey): bool {
                    if ($studentId !== null && $att->student_id !== null && (int) $att->student_id === $studentId) {
                        return true;
                    }

                    return $nimKey !== '' && $this->normalizeNimKey($att->student_nim) === $nimKey;
                });

                $cells[] = $this->mapAttendanceCode($match?->status);
            }

            $rows[] = [
                'no' => $no++,
                'nim' => (string) ($enrollment->student_nim ?: $enrollment->student?->nim ?: '-'),
                'name' => (string) ($enrollment->student_name ?: $enrollment->student?->full_name ?: '-'),
                'cells' => $cells,
            ];
        }

        return [
            'title' => __('academic.class_data.class_attendance.reports.student_sheet_title'),
            'orientation' => 'landscape',
            'use_kop' => true,
            'kop' => $this->reportService->buildKopHeader(),
            'back_url' => LectureClassResource::getUrl('attendance', ['record' => $class], panel: 'academic'),
            'meta' => $this->buildCommonReportMeta($class),
            'session_columns' => $sessionColumns,
            'rows' => $rows,
        ];
    }

    /**
     * Build data for LAPORAN PERSENTASE PRESENSI MAHASISWA (/academic/rep-prosentaseabs/{lectureClass}).
     *
     * @return array<string, mixed>
     */
    public function buildStudentAttendancePercentageData(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course',
            'lecturers.employee',
            'weeklySchedules.room',
            'enrollments.student',
            'sessions.studentAttendances',
        ]);

        $sessions = $class->sessions->sortBy('session_number')->values();
        $meetingsTotal = max(1, $sessions->count() > 0 ? $sessions->count() : (int) ($class->meeting_count ?: 16));
        $enrollments = $class->enrollments
            ->sortBy(static fn (LectureClassEnrollment $item): string => (string) $item->student_nim)
            ->values();

        $rows = [];
        $no = 1;

        foreach ($enrollments as $enrollment) {
            $studentId = $enrollment->student_id !== null ? (int) $enrollment->student_id : null;
            $nimKey = $this->normalizeNimKey($enrollment->student_nim);

            $valid = ['absent' => 0, 'present' => 0, 'excused' => 0, 'sick' => 0];
            $invalid = ['absent' => 0, 'present' => 0, 'excused' => 0, 'sick' => 0];

            foreach ($sessions as $session) {
                $match = $session->studentAttendances->first(function (LectureClassSessionStudentAttendance $att) use ($studentId, $nimKey): bool {
                    if ($studentId !== null && $att->student_id !== null && (int) $att->student_id === $studentId) {
                        return true;
                    }

                    return $nimKey !== '' && $this->normalizeNimKey($att->student_nim) === $nimKey;
                });

                if (! $match instanceof LectureClassSessionStudentAttendance || blank($match->status)) {
                    continue;
                }

                $statusKey = (string) $match->status;
                if (! array_key_exists($statusKey, $valid)) {
                    continue;
                }

                if ($match->is_valid) {
                    $valid[$statusKey]++;
                } else {
                    $invalid[$statusKey]++;
                }
            }

            $pct = min(100.00, round(($valid['present'] / $meetingsTotal) * 100, 2));
            $groupLabel = $enrollment->group_number !== null && $enrollment->group_number > 0
                ? sprintf('%s / %d', (string) $class->name, (int) $enrollment->group_number)
                : (string) $class->name;

            $rows[] = [
                'no' => $no++,
                'nim' => (string) ($enrollment->student_nim ?: $enrollment->student?->nim ?: '-'),
                'name' => (string) ($enrollment->student_name ?: $enrollment->student?->full_name ?: '-'),
                'class_group' => $groupLabel,
                'meetings_total' => $meetingsTotal,
                'valid_absent' => $valid['absent'],
                'valid_present' => $valid['present'],
                'valid_excused' => $valid['excused'],
                'valid_sick' => $valid['sick'],
                'invalid_absent' => $invalid['absent'],
                'invalid_present' => $invalid['present'],
                'invalid_excused' => $invalid['excused'],
                'invalid_sick' => $invalid['sick'],
                'percentage' => number_format($pct, 2, '.', '').'%',
            ];
        }

        return [
            'title' => __('academic.class_data.class_attendance.reports.student_percentage_title'),
            'orientation' => 'landscape',
            'use_kop' => true,
            'kop' => $this->reportService->buildKopHeader(),
            'back_url' => LectureClassResource::getUrl('attendance', ['record' => $class], panel: 'academic'),
            'meta' => $this->buildCommonReportMeta($class),
            'rows' => $rows,
            'signatory' => $this->buildKaprodiSignatory($class->studyProgram),
        ];
    }

    /**
     * Build ordered TATAP MUKA session column headers for printable attendance sheets.
     *
     * @param  Collection<int, LectureClassSession>  $sessions
     * @return list<array{session_number: int, date_label: string}>
     */
    private function buildSessionColumns(Collection $sessions): array
    {
        $locale = app()->getLocale();
        $columns = [];

        foreach ($sessions as $session) {
            $columns[] = [
                'session_number' => (int) $session->session_number,
                'date_label' => $session->session_date !== null
                    ? $session->session_date->copy()->locale($locale)->translatedFormat('j M Y')
                    : '-',
            ];
        }

        return $columns;
    }

    /**
     * Collect unique lecturers from both class assignments and session assignments.
     *
     * @param  Collection<int, LectureClassSession>  $sessions
     * @return array<int, array{nip: string, name: string}>
     */
    private function collectUniqueClassLecturers(LectureClass $class, Collection $sessions): array
    {
        $lecturers = [];

        foreach ($class->lecturers as $assignment) {
            $emp = $assignment->employee;
            $empId = (int) $assignment->employee_id;

            if ($empId > 0 && ! isset($lecturers[$empId])) {
                $lecturers[$empId] = [
                    'nip' => $this->resolveEmployeeIdentifier($emp),
                    'name' => $emp instanceof Employee
                        ? (string) ($emp->full_name_with_titles ?: $emp->full_name)
                        : '-',
                ];
            }
        }

        foreach ($sessions as $session) {
            foreach ($session->sessionLecturers as $row) {
                $emp = $row->employee;
                $empId = (int) $row->employee_id;

                if ($empId > 0 && ! isset($lecturers[$empId])) {
                    $lecturers[$empId] = [
                        'nip' => $this->resolveEmployeeIdentifier($emp),
                        'name' => $emp instanceof Employee
                            ? (string) ($emp->full_name_with_titles ?: $emp->full_name)
                            : '-',
                    ];
                }
            }
        }

        return $lecturers;
    }

    /**
     * Build shared report metadata header values for a LectureClass.
     *
     * @return array<string, string>
     */
    private function buildCommonReportMeta(LectureClass $class): array
    {
        $locale = app()->getLocale();
        $course = $class->course;
        $courseLabel = $course instanceof Course
            ? sprintf('%s - %s', $course->code, $course->name)
            : '-';

        $startLabel = $class->start_date?->copy()->locale($locale)->translatedFormat('j M Y');
        $endLabel = $class->end_date?->copy()->locale($locale)->translatedFormat('j M Y');
        $lectureDates = ($startLabel !== null && $endLabel !== null)
            ? sprintf('%s s.d. %s', $startLabel, $endLabel)
            : ($startLabel ?? '-');

        $days = LectureClassService::dayOptions();
        $scheduleParts = [];
        foreach ($class->weeklySchedules as $slot) {
            $day = $days[(int) $slot->day_of_week] ?? (string) $slot->day_of_week;
            $start = substr((string) $slot->start_time, 0, 5);
            $end = substr((string) $slot->end_time, 0, 5);
            $room = $slot->room?->name;
            $scheduleParts[] = $room !== null
                ? sprintf('%s, %s - %s (%s)', $day, $start, $end, $room)
                : sprintf('%s, %s - %s', $day, $start, $end);
        }

        return [
            'period' => (string) ($class->academicPeriod?->name ?? '-'),
            'study_program' => (string) ($class->studyProgram?->formatted_name ?? '-'),
            'course' => $courseLabel,
            'class_name' => (string) $class->name,
            'credits' => LectureClassService::formatSksNumber($class->effective_credits),
            'lecture_dates' => $lectureDates,
            'lecturers' => $class->lecturer_names_summary,
            'schedule' => $scheduleParts !== [] ? implode('; ', $scheduleParts) : '-',
            'meeting_count' => (string) max(1, (int) ($class->meeting_count ?: 16)),
        ];
    }

    /**
     * Build Kaprodi signature block data from StudyProgram with CampusSettings fallback.
     *
     * @return array{date_label: string, title: string, name: string}
     */
    private function buildKaprodiSignatory(?StudyProgram $program): array
    {
        $locale = app()->getLocale();
        $dateLabel = now()->locale($locale)->translatedFormat('j F Y');
        $name = filled($program?->head_of_program_name)
            ? (string) $program->head_of_program_name
            : (string) (app(CampusSettings::class)->signatory_name ?: '........................................');

        return [
            'date_label' => $dateLabel,
            'title' => __('academic.class_data.class_attendance.reports.kaprodi_title', [
                'program' => (string) ($program?->name ?? ''),
            ]),
            'name' => $name,
        ];
    }

    /**
     * Resolve employee NIP/NIDN/NUPTK display string.
     */
    private function resolveEmployeeIdentifier(?Employee $employee): string
    {
        if (! $employee instanceof Employee) {
            return '-';
        }

        if (filled($employee->nip)) {
            return (string) $employee->nip;
        }

        if (filled($employee->nidn)) {
            return (string) $employee->nidn;
        }

        if (filled($employee->nuptk)) {
            return (string) $employee->nuptk;
        }

        return '-';
    }

    /**
     * Map attendance status key to single-letter printable code (H/A/I/S or blank).
     */
    private function mapAttendanceCode(?string $status): string
    {
        return match ($status) {
            LectureClassSessionLecturer::STATUS_PRESENT => 'H',
            LectureClassSessionLecturer::STATUS_ABSENT => 'A',
            LectureClassSessionLecturer::STATUS_EXCUSED => 'I',
            LectureClassSessionLecturer::STATUS_SICK => 'S',
            default => '',
        };
    }

    /**
     * Normalize NIM strings for case-insensitive matching.
     */
    private function normalizeNimKey(?string $nim): string
    {
        return strtoupper(trim((string) ($nim ?? '')));
    }
}
