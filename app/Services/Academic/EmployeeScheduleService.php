<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureSession;
use App\Models\Academic\TeachingSchedule;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Prepares logic-free ViewModels for Portal > Pegawai weekly schedule views
 * and printable A4 teaching/lecture schedule sheets (zero Blade @php needed).
 */
class EmployeeScheduleService
{
    public function __construct(
        private readonly EmployeeManagementService $employeeManagementService,
    ) {}

    public function matchingClass(TeachingSchedule $schedule): ?LectureClass
    {
        if (! $schedule->ref_academic_period_id || ! $schedule->study_program_id || ! $schedule->employee_id
            || blank($schedule->course_code) || blank($schedule->class_name)) {
            return null;
        }

        $classes = LectureClass::query()
            ->where('ref_academic_period_id', $schedule->ref_academic_period_id)
            ->where('study_program_id', $schedule->study_program_id)
            ->where('name', trim($schedule->class_name))
            ->whereHas('course', fn ($q) => $q->where('code', trim($schedule->course_code)))
            ->whereHas('lecturers', fn ($q) => $q->where('employee_id', $schedule->employee_id))
            ->limit(2)->get();

        return $classes->count() === 1 ? $classes->first() : null;
    }

    public function matchingSession(LectureSession $record): ?LectureClassSession
    {
        $schedule = $record->teachingSchedule;
        if (! $schedule || (int) $schedule->employee_id !== (int) $record->employee_id
            || (int) $schedule->ref_academic_period_id !== (int) $record->ref_academic_period_id
            || ! $record->session_date || blank($record->start_time) || blank($record->end_time)) {
            return null;
        }

        $class = $this->matchingClass($schedule);
        if (! $class) {
            return null;
        }

        $sessions = $class->sessions()
            ->whereDate('session_date', $record->session_date->toDateString())
            ->where(fn ($q) => $q->whereDoesntHave('sessionLecturers')
                ->orWhereHas('sessionLecturers', fn ($q) => $q->where('employee_id', $record->employee_id)))
            ->get()
            ->filter(fn ($session) => TeachingSchedule::formatTime($session->start_time) === $record->start_time_formatted
                && TeachingSchedule::formatTime($session->end_time) === $record->end_time_formatted);

        return $sessions->count() === 1 ? $sessions->first()->setRelation('lectureClass', $class) : null;
    }

    /**
     * Resolve the requested academic period or fall back to the active / latest seeded period.
     */
    public function resolveAcademicPeriod(?int $periodId = null): ?AcademicPeriod
    {
        if ($periodId !== null && $periodId > 0) {
            $selected = AcademicPeriod::query()->find($periodId);

            if ($selected instanceof AcademicPeriod) {
                return $selected;
            }
        }

        return AcademicPeriod::query()->active()->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();
    }

    /**
     * Build the 7-day Monday..Sunday structured payload for Jadwal Minggu Ini.
     *
     * @return array{
     *     week_range_label: string,
     *     week_start_date: string,
     *     week_end_date: string,
     *     total_sessions: int,
     *     days: list<array{
     *         iso_day: int,
     *         date_key: string,
     *         heading: string,
     *         is_today: bool,
     *         sessions: list<array{
     *             start_time: string,
     *             end_time: string,
     *             session_type: string,
     *             course_class: string,
     *             topic: string,
     *             room_name: string,
     *             status: string,
     *             status_label: string
     *         }>
     *     }>
     * }
     */
    public function buildWeeklySchedulePayload(Employee $employee, Carbon $weekStart): array
    {
        $monday = $weekStart->copy()->startOfWeek(Carbon::MONDAY);
        $sunday = $monday->copy()->endOfWeek(Carbon::SUNDAY);
        $todayKey = now()->toDateString();

        $sessionsByDate = LectureSession::query()
            ->with(['teachingSchedule'])
            ->where('employee_id', $employee->getKey())
            ->whereBetween('session_date', [$monday->toDateString(), $sunday->toDateString()])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get()
            ->groupBy(static fn (LectureSession $session): string => $session->session_date?->toDateString() ?? '');

        $days = [];
        $totalSessions = 0;

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $monday->copy()->addDays($offset);
            $dateKey = $date->toDateString();
            $isoDay = (int) $date->isoWeekday();
            $dayName = TeachingSchedule::dayName($isoDay);
            $formattedDate = $date->locale(app()->getLocale())->translatedFormat('j F Y');

            $daySessions = ($sessionsByDate->get($dateKey) ?? collect())
                ->map(static function (LectureSession $session): array {
                    return [
                        'start_time' => $session->start_time_formatted,
                        'end_time' => $session->end_time_formatted,
                        'session_type' => (string) ($session->session_type ?: __('academic.employees.schedule.default_session_type')),
                        'course_class' => $session->course_class_label,
                        'topic' => filled($session->topic) ? (string) $session->topic : '-',
                        'room_name' => $session->resolved_print_room_name,
                        'status' => (string) $session->status,
                        'status_label' => $session->status_label,
                    ];
                })
                ->values()
                ->all();

            $totalSessions += count($daySessions);

            $days[] = [
                'iso_day' => $isoDay,
                'date_key' => $dateKey,
                'heading' => sprintf('%s, %s', $dayName, $formattedDate),
                'is_today' => $dateKey === $todayKey,
                'sessions' => $daySessions,
            ];
        }

        return [
            'week_range_label' => $this->formatWeekRangeLabel($monday, $sunday),
            'week_start_date' => $monday->toDateString(),
            'week_end_date' => $sunday->toDateString(),
            'total_sessions' => $totalSessions,
            'days' => $days,
        ];
    }

    /**
     * Prepare a complete logic-free ViewModel for printable A4 Jadwal Mengajar (rep-jadwalmengajar).
     *
     * @return array<string, mixed>
     */
    public function buildTeachingSchedulePrintPayload(Employee $employee, ?int $periodId = null): array
    {
        $employee->loadMissing(['homebaseProgram']);
        $period = $this->resolveAcademicPeriod($periodId);
        $letterhead = $this->employeeManagementService->buildLetterheadPayload(forPdf: false);

        $schedules = TeachingSchedule::query()
            ->with(['studyProgram', 'classroom'])
            ->where('employee_id', $employee->getKey())
            ->when(
                $period instanceof AcademicPeriod,
                static fn ($query) => $query->where('ref_academic_period_id', $period->getKey()),
            )
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $totalCredits = 0.0;
        $rows = [];
        $primaryProgramName = null;

        foreach ($schedules as $index => $schedule) {
            $credits = (float) $schedule->credits;
            $totalCredits += $credits;

            if ($primaryProgramName === null && $schedule->studyProgram instanceof StudyProgram) {
                $primaryProgramName = (string) $schedule->studyProgram->name;
            }

            $rows[] = [
                'no' => $index + 1,
                'course_code' => (string) $schedule->course_code,
                'course_name' => (string) $schedule->course_name,
                'credits' => $schedule->formatted_credits_dot,
                'semester_number' => (string) $schedule->semester_number,
                'class_name' => (string) $schedule->class_name,
                'study_program' => $schedule->resolved_study_program_label,
                'day_name' => $schedule->day_name,
                'time_range' => $schedule->time_range,
                'room' => $schedule->resolved_room_label,
            ];
        }

        if ($primaryProgramName === null && $employee->homebaseProgram instanceof StudyProgram) {
            $primaryProgramName = (string) $employee->homebaseProgram->name;
        }

        $periodLabel = $period instanceof AcademicPeriod ? (string) $period->name : '-';
        $heading = __('academic.employees.print.schedule_heading', [
            'period' => mb_strtoupper($periodLabel),
        ]);

        $printDate = now()->locale('id')->translatedFormat('j F Y');
        $headOfProgramTitle = $primaryProgramName !== null && $primaryProgramName !== ''
            ? __('academic.employees.print.head_of_program_with_name', ['program' => $primaryProgramName])
            : __('academic.employees.print.head_of_program');

        return [
            'document_title' => sprintf('%s — %s', __('academic.employees.sub_navigation.teaching_schedule'), $employee->full_name_with_titles),
            'heading' => $heading,
            'letterhead' => $letterhead,
            'identity' => [
                'nip' => $this->valueOrDash($employee->nip),
                'nidn' => $this->valueOrDash($employee->nidn),
                'lecturer_name' => $this->valueOrDash($employee->full_name_with_titles),
            ],
            'rows' => $rows,
            'total_credits' => number_format($totalCredits, 2, '.', ''),
            'signature' => [
                'city_date' => sprintf('%s, %s', $letterhead['campus_city'], $printDate),
                'role_title' => $headOfProgramTitle,
            ],
            'urls' => [
                'back' => url('/academic/list-pegawai/'.$employee->getKey().'/jadwal-mengajar'),
            ],
            'labels' => [
                'toolbar_title' => sprintf('%s — %s', __('academic.employees.sub_navigation.teaching_schedule'), $employee->full_name_with_titles),
                'print' => __('academic.employees.actions.print_now'),
                'back' => __('academic.employees.actions.back'),
                'nip' => __('academic.employees.fields.nip'),
                'nidn' => __('academic.employees.fields.nidn'),
                'lecturer_name' => __('academic.employees.print.lecturer_name'),
                'no' => __('academic.employees.schedule.columns.no'),
                'course_code' => __('academic.employees.schedule.columns.code'),
                'course_name' => __('academic.employees.schedule.columns.course'),
                'credits' => __('academic.employees.print.teaching_credits'),
                'smt' => __('academic.employees.schedule.columns.smt'),
                'class_name' => __('academic.employees.schedule.columns.class'),
                'study_program' => __('academic.employees.schedule.columns.study_program'),
                'day' => __('academic.employees.schedule.columns.day'),
                'time' => __('academic.employees.schedule.columns.time'),
                'room' => __('academic.employees.schedule.columns.room'),
                'total_credits' => __('academic.employees.print.total_credits'),
                'empty' => __('academic.employees.print.empty_teaching_schedule'),
            ],
        ];
    }

    /**
     * Prepare a complete logic-free ViewModel for printable A4 Jadwal Perkuliahan (rep-jadwalajar).
     *
     * @return array<string, mixed>
     */
    public function buildLectureSchedulePrintPayload(
        Employee $employee,
        ?int $periodId = null,
        ?string $sessionDate = null,
    ): array {
        $period = $this->resolveAcademicPeriod($periodId);
        $letterhead = $this->employeeManagementService->buildLetterheadPayload(forPdf: false);
        $normalizedDate = $this->normalizeDateFilter($sessionDate);

        $sessions = LectureSession::query()
            ->with(['teachingSchedule'])
            ->where('employee_id', $employee->getKey())
            ->when(
                $period instanceof AcademicPeriod,
                static fn ($query) => $query->where('ref_academic_period_id', $period->getKey()),
            )
            ->when(
                $normalizedDate !== null,
                static fn ($query) => $query->whereDate('session_date', $normalizedDate),
            )
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        $rows = [];

        foreach ($sessions as $index => $session) {
            $rows[] = [
                'no' => $index + 1,
                'date' => $session->formatted_short_date,
                'day' => $session->session_day_name,
                'start_time' => $session->start_time_formatted,
                'end_time' => $session->end_time_formatted,
                'course_class' => $session->course_class_label,
                'room' => $session->resolved_print_room_name,
            ];
        }

        $periodLabel = $period instanceof AcademicPeriod ? (string) $period->name : '-';
        $heading = __('academic.employees.print.schedule_heading', [
            'period' => mb_strtoupper($periodLabel),
        ]);

        $filteredDateLabel = $normalizedDate !== null
            ? Carbon::parse($normalizedDate)->locale(app()->getLocale())->translatedFormat('j F Y')
            : null;

        return [
            'document_title' => sprintf('%s — %s', __('academic.employees.sub_navigation.lecture_schedule'), $employee->full_name_with_titles),
            'heading' => $heading,
            'filtered_date_label' => $filteredDateLabel,
            'letterhead' => $letterhead,
            'identity' => [
                'nip' => $this->valueOrDash($employee->nip),
                'nidn' => $this->valueOrDash($employee->nidn),
                'lecturer_name' => $this->valueOrDash($employee->full_name_with_titles),
            ],
            'rows' => $rows,
            'urls' => [
                'back' => url('/academic/list-pegawai/'.$employee->getKey().'/jadwal-perkuliahan'),
            ],
            'labels' => [
                'toolbar_title' => sprintf('%s — %s', __('academic.employees.sub_navigation.lecture_schedule'), $employee->full_name_with_titles),
                'print' => __('academic.employees.actions.print_now'),
                'back' => __('academic.employees.actions.back'),
                'nip' => __('academic.employees.fields.nip'),
                'nidn' => __('academic.employees.fields.nidn'),
                'lecturer_name' => __('academic.employees.print.lecturer_name'),
                'filtered_date' => __('academic.employees.filters.lecture_date'),
                'no' => __('academic.employees.schedule.columns.no'),
                'date' => __('academic.employees.print.date'),
                'day' => __('academic.employees.schedule.columns.day'),
                'start_time' => __('academic.employees.print.start_time'),
                'end_time' => __('academic.employees.print.end_time'),
                'lecture' => __('academic.employees.print.lecture'),
                'room' => __('academic.employees.schedule.columns.room'),
                'empty' => __('academic.employees.print.empty_lecture_schedule'),
            ],
        ];
    }

    /**
     * Format a compact Monday-to-Sunday date range label (e.g. "14–20 Des 2026").
     */
    public function formatWeekRangeLabel(Carbon $monday, Carbon $sunday): string
    {
        $locale = app()->getLocale();
        $start = $monday->copy()->locale($locale);
        $end = $sunday->copy()->locale($locale);

        if ($start->year === $end->year && $start->month === $end->month) {
            return sprintf('%d–%d %s %d', $start->day, $end->day, $end->translatedFormat('M'), $end->year);
        }

        if ($start->year === $end->year) {
            return sprintf('%s – %s %d', $start->translatedFormat('j M'), $end->translatedFormat('j M'), $end->year);
        }

        return sprintf('%s – %s', $start->translatedFormat('j M Y'), $end->translatedFormat('j M Y'));
    }

    /**
     * Safely parse and normalize an optional session_date query filter to YYYY-MM-DD.
     */
    private function normalizeDateFilter(?string $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        try {
            return Carbon::parse(trim((string) $date))->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Return a trimmed string value or a dash placeholder when blank.
     */
    private function valueOrDash(mixed $value): string
    {
        $str = is_scalar($value) ? trim((string) $value) : '';

        return $str !== '' ? $str : '-';
    }
}
