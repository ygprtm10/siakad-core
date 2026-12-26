<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassExam;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisExam;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Business service for SIM Akademik Perkuliahan > Data Kelas > Monitoring Ruang
 * (data-monitorruang) and Rekap Penggunaan Ruang (list-rekapruang).
 *
 * Pre-computes all timeline positioning percentages, stacked event lanes, clickable
 * Filament panel URLs, and weekly room hour aggregations so Blade views stay 100% logic-free.
 */
class RoomMonitoringService
{
    public const TIMELINE_START_HOUR = 7;

    public const TIMELINE_END_HOUR = 22;

    public const TIMELINE_START_MINUTES = 420;

    public const TIMELINE_TOTAL_MINUTES = 900;

    public const TYPE_LECTURE = 'lecture';

    public const TYPE_CLASS_EXAM = 'class_exam';

    public const TYPE_THESIS_EXAM = 'thesis_exam';

    public const TYPE_PROPOSAL_EXAM = 'proposal_exam';

    public const COLOR_LECTURE = '#1D4ED8';

    public const COLOR_CLASS_EXAM = '#D97706';

    public const COLOR_THESIS_EXAM = '#15803D';

    public const COLOR_PROPOSAL_EXAM = '#881337';

    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
        private readonly LectureClassService $lectureClassService,
    ) {}

    /**
     * Hourly timeline column markers from 07:00 through 21:00 (15 slots spanning 07:00-22:00).
     *
     * @return list<string>
     */
    public static function timelineHours(): array
    {
        $hours = [];

        for ($hour = self::TIMELINE_START_HOUR; $hour < self::TIMELINE_END_HOUR; $hour++) {
            $hours[] = sprintf('%02d:00', $hour);
        }

        return $hours;
    }

    /**
     * Room usage status filter options (Semua / Terpakai / Tersedia).
     *
     * @return array<string, string>
     */
    public static function roomStatusOptions(): array
    {
        return [
            '' => __('academic.class_data.room_monitoring.room_statuses.all'),
            'used' => __('academic.class_data.room_monitoring.room_statuses.used'),
            'available' => __('academic.class_data.room_monitoring.room_statuses.available'),
        ];
    }

    /**
     * Activity type filter labels keyed by internal type identifier.
     *
     * @return array<string, string>
     */
    public static function activityTypeOptions(): array
    {
        return [
            self::TYPE_LECTURE => __('academic.class_data.room_monitoring.activity_types.lecture'),
            self::TYPE_CLASS_EXAM => __('academic.class_data.room_monitoring.activity_types.class_exam'),
            self::TYPE_THESIS_EXAM => __('academic.class_data.room_monitoring.activity_types.thesis_exam'),
            self::TYPE_PROPOSAL_EXAM => __('academic.class_data.room_monitoring.activity_types.proposal_exam'),
        ];
    }

    /**
     * Activity type hex color map for checkbox badges and timeline blocks.
     *
     * @return array<string, string>
     */
    public static function activityTypeColors(): array
    {
        return [
            self::TYPE_LECTURE => self::COLOR_LECTURE,
            self::TYPE_CLASS_EXAM => self::COLOR_CLASS_EXAM,
            self::TYPE_THESIS_EXAM => self::COLOR_THESIS_EXAM,
            self::TYPE_PROPOSAL_EXAM => self::COLOR_PROPOSAL_EXAM,
        ];
    }

    /**
     * Default list of enabled activity types.
     *
     * @return list<string>
     */
    public static function defaultActivityTypes(): array
    {
        return [
            self::TYPE_LECTURE,
            self::TYPE_CLASS_EXAM,
            self::TYPE_THESIS_EXAM,
            self::TYPE_PROPOSAL_EXAM,
        ];
    }

    /**
     * Build hierarchical Unit Ruang filter options via StudyProgramSettingService.
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default University unit filter key for Unit Ruang.
     */
    public function resolveDefaultUnitKey(): ?string
    {
        $options = $this->getUnitFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : null;
    }

    /**
     * Build searchable lecturer select options.
     *
     * @return array<int, string>
     */
    public function getEmployeeOptions(): array
    {
        return $this->lectureClassService->getEmployeeOptions();
    }

    /**
     * Build academic period select options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default active academic period ID.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->studyProgramSettingService->resolveDefaultPeriodId();
    }

    /**
     * Resolve study program IDs covered by a hierarchical unit_key ("university:1", "faculty:2",
     * "study_program:3"). Returns null when unfiltered (University or blank).
     *
     * @return list<int>|null
     */
    public function resolveUnitStudyProgramIds(?string $unitKey): ?array
    {
        [$unitType, $unitId] = $this->studyProgramSettingService->parseUnitKey($unitKey);

        if ($unitType === null || $unitId === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return null;
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return [$unitId];
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->where('faculty_id', $unitId)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Resolve RefWorkUnit IDs covered by a hierarchical unit_key for filtering ref_classrooms.
     * Returns null when unfiltered (University or blank).
     *
     * @return list<int>|null
     */
    public function resolveUnitWorkUnitIds(?string $unitKey): ?array
    {
        [$unitType, $unitId] = $this->studyProgramSettingService->parseUnitKey($unitKey);

        if ($unitType === null || $unitId === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return null;
        }

        if (! Schema::hasTable('ref_work_units')) {
            return [];
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return RefWorkUnit::query()
                ->where('ref_study_program_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();
        }

        return RefWorkUnit::query()
            ->where('ref_faculty_id', $unitId)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Build the complete logic-free view payload for Monitoring Ruang horizontal timeline.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     date: string,
     *     formatted_date: string,
     *     hours: list<array{label: string, is_current: bool}>,
     *     rooms: list<array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         display_name: string,
     *         capacity: int,
     *         row_height_px: int,
     *         events_count: int,
     *         events: list<array{
     *             id: string,
     *             type: string,
     *             type_label: string,
     *             title: string,
     *             time_label: string,
     *             lecturer_label: string,
     *             tooltip: string,
     *             color: string,
     *             left_pct: float,
     *             width_pct: float,
     *             lane: int,
     *             top_px: int,
     *             url: ?string
     *         }>
     *     }>,
     *     is_today: bool,
     *     current_hour_label: ?string,
     *     current_time_pct: ?float,
     *     total_rooms: int,
     *     total_events: int
     * }
     */
    public function buildMonitoringTimeline(array $filters): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);

        $date = $this->normalizeDate($filters['date'] ?? null, $now);
        $carbonDate = Carbon::parse($date, $timezone);

        $unitKey = is_string($filters['unit_key'] ?? null) && trim($filters['unit_key']) !== ''
            ? trim($filters['unit_key'])
            : null;
        $employeeId = is_numeric($filters['employee_id'] ?? null) && (int) $filters['employee_id'] > 0
            ? (int) $filters['employee_id']
            : null;
        $minCapacity = is_numeric($filters['min_capacity'] ?? null) && (int) $filters['min_capacity'] > 0
            ? (int) $filters['min_capacity']
            : null;
        $roomStatus = is_string($filters['room_status'] ?? null) ? trim($filters['room_status']) : '';
        $searchRoom = is_string($filters['search_room'] ?? null) ? trim($filters['search_room']) : '';

        $rawActivityTypes = $filters['activity_types'] ?? self::defaultActivityTypes();
        $activityTypes = is_array($rawActivityTypes)
            ? array_values(array_intersect(array_map('strval', $rawActivityTypes), self::defaultActivityTypes()))
            : self::defaultActivityTypes();

        $programIds = $this->resolveUnitStudyProgramIds($unitKey);
        $workUnitIds = $this->resolveUnitWorkUnitIds($unitKey);

        // 1. Load active rooms matching capacity, search, and unit filters
        $rooms = $this->queryMonitoringRooms(
            workUnitIds: $workUnitIds,
            programIds: $programIds,
            minCapacity: $minCapacity,
            searchRoom: $searchRoom,
        );

        $roomIds = $rooms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        // 2. Collect matching activity events grouped by room_id
        $eventsByRoom = [];

        if ($roomIds !== []) {
            if (in_array(self::TYPE_LECTURE, $activityTypes, true)) {
                $this->collectLectureSessionEvents(
                    eventsByRoom: $eventsByRoom,
                    date: $date,
                    roomIds: $roomIds,
                    programIds: $programIds,
                    employeeId: $employeeId,
                );
            }

            if (in_array(self::TYPE_CLASS_EXAM, $activityTypes, true)) {
                $this->collectClassExamEvents(
                    eventsByRoom: $eventsByRoom,
                    date: $date,
                    roomIds: $roomIds,
                    programIds: $programIds,
                    employeeId: $employeeId,
                );
            }

            $includeThesis = in_array(self::TYPE_THESIS_EXAM, $activityTypes, true);
            $includeProposal = in_array(self::TYPE_PROPOSAL_EXAM, $activityTypes, true);

            if ($includeThesis || $includeProposal) {
                $this->collectThesisExamEvents(
                    eventsByRoom: $eventsByRoom,
                    date: $date,
                    rooms: $rooms,
                    employeeId: $employeeId,
                    includeThesis: $includeThesis,
                    includeProposal: $includeProposal,
                );
            }

            if ($includeThesis) {
                $this->collectFinalThesisExamEvents(
                    eventsByRoom: $eventsByRoom,
                    date: $date,
                    roomIds: $roomIds,
                    programIds: $programIds,
                    employeeId: $employeeId,
                );
            }

            if ($includeProposal) {
                $this->collectProposalExamEvents(
                    eventsByRoom: $eventsByRoom,
                    date: $date,
                    roomIds: $roomIds,
                    programIds: $programIds,
                    employeeId: $employeeId,
                );
            }
        }

        // 3. Apply room status filter and assign stacked horizontal lanes
        $roomRows = [];
        $totalEvents = 0;

        foreach ($rooms as $room) {
            $roomId = (int) $room->getKey();
            $roomEvents = $eventsByRoom[$roomId] ?? [];
            $eventsCount = count($roomEvents);

            if ($roomStatus === 'used' && $eventsCount === 0) {
                continue;
            }

            if ($roomStatus === 'available' && $eventsCount > 0) {
                continue;
            }

            [$stackedEvents, $laneCount] = $this->assignEventLanes($roomEvents);
            $rowHeightPx = max(58, 12 + max(1, $laneCount) * 34);

            $roomRows[] = [
                'id' => $roomId,
                'code' => (string) $room->code,
                'name' => (string) $room->name,
                'display_name' => sprintf('%s - %s', (string) $room->code, (string) $room->name),
                'capacity' => (int) $room->capacity,
                'row_height_px' => $rowHeightPx,
                'events_count' => $eventsCount,
                'events' => $stackedEvents,
            ];

            $totalEvents += $eventsCount;
        }

        // 4. Compute current time vertical indicator on today's date
        $isToday = $date === $now->toDateString();
        $currentHourLabel = $isToday ? sprintf('%02d:00', $now->hour) : null;
        $currentTimePct = null;

        if ($isToday) {
            $nowMinutes = ($now->hour * 60) + $now->minute;
            $offset = $nowMinutes - self::TIMELINE_START_MINUTES;

            if ($offset >= 0 && $offset <= self::TIMELINE_TOTAL_MINUTES) {
                $currentTimePct = round(($offset / self::TIMELINE_TOTAL_MINUTES) * 100, 2);
            }
        }

        $hours = [];
        foreach (self::timelineHours() as $hourLabel) {
            $hours[] = [
                'label' => $hourLabel,
                'is_current' => $isToday && $hourLabel === $currentHourLabel,
            ];
        }

        return [
            'date' => $date,
            'formatted_date' => $carbonDate->locale(app()->getLocale())->translatedFormat('l, j F Y'),
            'hours' => $hours,
            'rooms' => $roomRows,
            'is_today' => $isToday,
            'current_hour_label' => $currentHourLabel,
            'current_time_pct' => $currentTimePct,
            'total_rooms' => count($roomRows),
            'total_events' => $totalEvents,
        ];
    }

    /**
     * Build the weekly room usage recap (hours per day Senin..Minggu) for an academic period.
     *
     * @return array{
     *     days: array<int, string>,
     *     rows: list<array{
     *         key: string,
     *         room_label: string,
     *         room_title: string,
     *         days: array<int, string>
     *     }>,
     *     total_rooms: int
     * }
     */
    public function buildRoomUsageRecap(?int $academicPeriodId): array
    {
        $days = LectureClassService::dayOptions();

        if ($academicPeriodId === null || ! Schema::hasTable('lecture_class_weekly_schedules')) {
            return [
                'days' => $days,
                'rows' => [],
                'total_rooms' => 0,
            ];
        }

        $classIdsSubquery = LectureClass::query()
            ->select('id')
            ->where('ref_academic_period_id', $academicPeriodId);

        $schedules = LectureClassWeeklySchedule::query()
            ->with('room')
            ->whereIn('lecture_class_id', $classIdsSubquery)
            ->get();

        if ($schedules->isEmpty()) {
            return [
                'days' => $days,
                'rows' => [],
                'total_rooms' => 0,
            ];
        }

        /** @var array<string, array{room_label: string, room_title: string, sort_key: string, is_unassigned: bool, totals: array<int, float>}> $grouped */
        $grouped = [];

        foreach ($schedules as $schedule) {
            $day = (int) $schedule->day_of_week;

            if ($day < 1 || $day > 7) {
                continue;
            }

            $room = $schedule->room;
            $isUnassigned = ! $room instanceof RefClassroom;
            $key = $isUnassigned ? 'unassigned' : 'room:'.$room->getKey();

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'room_label' => $isUnassigned ? '' : (string) $room->code,
                    'room_title' => $isUnassigned
                        ? __('academic.class_data.room_usage_recap.unassigned_room_tooltip')
                        : sprintf('%s - %s', (string) $room->code, (string) $room->name),
                    'sort_key' => $isUnassigned ? '' : mb_strtolower((string) $room->code),
                    'is_unassigned' => $isUnassigned,
                    'totals' => [1 => 0.0, 2 => 0.0, 3 => 0.0, 4 => 0.0, 5 => 0.0, 6 => 0.0, 7 => 0.0],
                ];
            }

            $grouped[$key]['totals'][$day] += $this->computeSlotHours(
                (string) $schedule->start_time,
                (string) $schedule->end_time,
            );
        }

        uasort($grouped, static function (array $a, array $b): int {
            if ($a['is_unassigned'] !== $b['is_unassigned']) {
                return $a['is_unassigned'] ? -1 : 1;
            }

            return strcmp($a['sort_key'], $b['sort_key']);
        });

        $rows = [];
        foreach ($grouped as $key => $entry) {
            $formattedDays = [];
            for ($day = 1; $day <= 7; $day++) {
                $formattedDays[$day] = $this->formatHourValue($entry['totals'][$day]);
            }

            $rows[] = [
                'key' => $key,
                'room_label' => $entry['room_label'],
                'room_title' => $entry['room_title'],
                'days' => $formattedDays,
            ];
        }

        return [
            'days' => $days,
            'rows' => $rows,
            'total_rooms' => count($rows),
        ];
    }

    /**
     * Compute a schedule slot duration in hours (minimum 1 hour when valid, rounded to 1 decimal).
     */
    public function computeSlotHours(?string $startTime, ?string $endTime): float
    {
        $startMinutes = $this->parseTimeToMinutes($startTime);
        $endMinutes = $this->parseTimeToMinutes($endTime);

        if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
            return 1.0;
        }

        $minutes = $endMinutes - $startMinutes;

        return max(1.0, round($minutes / 60, 1));
    }

    /**
     * Format aggregated hours as blank string when 0, integer when whole number, or 1 decimal place.
     */
    public function formatHourValue(float $hours): string
    {
        $rounded = round($hours, 1);

        if ($rounded <= 0.0) {
            return '';
        }

        if ((float) (int) $rounded === $rounded) {
            return (string) (int) $rounded;
        }

        return rtrim(rtrim(number_format($rounded, 1, '.', ''), '0'), '.');
    }

    /**
     * Compute clamped horizontal percentage positioning [left_pct, width_pct] within 07:00-22:00.
     *
     * @return array{0: float, 1: float}|null
     */
    public function computeTimelineSpan(?string $startTime, ?string $endTime): ?array
    {
        $startMinutes = $this->parseTimeToMinutes($startTime);
        $endMinutes = $this->parseTimeToMinutes($endTime);

        if ($startMinutes === null) {
            return null;
        }

        if ($endMinutes === null || $endMinutes <= $startMinutes) {
            $endMinutes = $startMinutes + 60;
        }

        $windowStart = self::TIMELINE_START_MINUTES;
        $windowEnd = self::TIMELINE_START_MINUTES + self::TIMELINE_TOTAL_MINUTES;

        if ($endMinutes <= $windowStart || $startMinutes >= $windowEnd) {
            return null;
        }

        $clampedStart = max($windowStart, $startMinutes);
        $clampedEnd = min($windowEnd, $endMinutes);

        $leftPct = round((($clampedStart - $windowStart) / self::TIMELINE_TOTAL_MINUTES) * 100, 2);
        $widthPct = round((($clampedEnd - $clampedStart) / self::TIMELINE_TOTAL_MINUTES) * 100, 2);
        $widthPct = max(2.5, min($widthPct, round(100 - $leftPct, 2)));

        return [$leftPct, $widthPct];
    }

    /**
     * Parse an HH:MM or HH:MM:SS string into total minutes since midnight.
     */
    public function parseTimeToMinutes(?string $time): ?int
    {
        $trimmed = trim((string) $time);

        if ($trimmed === '') {
            return null;
        }

        $parts = explode(':', $trimmed);

        if (count($parts) < 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return null;
        }

        $hours = (int) $parts[0];
        $minutes = (int) $parts[1];

        if ($hours < 0 || $hours > 24 || $minutes < 0 || $minutes > 59) {
            return null;
        }

        return ($hours * 60) + $minutes;
    }

    /**
     * Query active classrooms filtered by optional unit work units/classes, capacity, and room search.
     *
     * @param  list<int>|null  $workUnitIds
     * @param  list<int>|null  $programIds
     * @return Collection<int, RefClassroom>
     */
    public function queryMonitoringRooms(
        ?array $workUnitIds,
        ?array $programIds,
        ?int $minCapacity,
        string $searchRoom,
    ): Collection {
        if (! Schema::hasTable('ref_classrooms')) {
            return collect();
        }

        $query = RefClassroom::query()
            ->where('is_active', true);

        if ($minCapacity !== null && $minCapacity > 0) {
            $query->where('capacity', '>=', $minCapacity);
        }

        if ($searchRoom !== '') {
            $like = '%'.$searchRoom.'%';
            $query->where(static function (Builder $subQuery) use ($like): void {
                $subQuery->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        if ($programIds !== null) {
            $unitRoomIds = $this->resolveRoomIdsUsedByPrograms($programIds);
            $matchingWorkUnitIds = $workUnitIds ?? [];

            if ($matchingWorkUnitIds === [] && $unitRoomIds === []) {
                return collect();
            }

            $query->where(static function (Builder $subQuery) use ($matchingWorkUnitIds, $unitRoomIds): void {
                if ($matchingWorkUnitIds !== []) {
                    $subQuery->whereIn('ref_work_unit_id', $matchingWorkUnitIds);
                }

                if ($unitRoomIds !== []) {
                    if ($matchingWorkUnitIds !== []) {
                        $subQuery->orWhereIn('id', $unitRoomIds);
                    } else {
                        $subQuery->whereIn('id', $unitRoomIds);
                    }
                }
            });
        }

        return $query
            ->orderBy('code')
            ->orderBy('name')
            ->get();
    }

    /**
     * Collect room IDs used by classes, sessions, or exams under the specified study programs.
     *
     * @param  list<int>  $programIds
     * @return list<int>
     */
    public function resolveRoomIdsUsedByPrograms(array $programIds): array
    {
        if ($programIds === []) {
            return [];
        }

        $classIds = LectureClass::query()
            ->whereIn('study_program_id', $programIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $roomIds = [];

        if ($classIds !== [] && Schema::hasTable('lecture_class_weekly_schedules')) {
            $roomIds = array_merge(
                $roomIds,
                LectureClassWeeklySchedule::query()
                    ->whereIn('lecture_class_id', $classIds)
                    ->whereNotNull('room_id')
                    ->distinct()
                    ->pluck('room_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all(),
            );
        }

        if ($classIds !== [] && Schema::hasTable('lecture_class_sessions')) {
            $roomIds = array_merge(
                $roomIds,
                LectureClassSession::query()
                    ->whereIn('lecture_class_id', $classIds)
                    ->whereNotNull('room_id')
                    ->distinct()
                    ->pluck('room_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all(),
            );
        }

        if ($classIds !== [] && Schema::hasTable('lecture_class_exams')) {
            $roomIds = array_merge(
                $roomIds,
                LectureClassExam::query()
                    ->whereIn('lecture_class_id', $classIds)
                    ->whereNotNull('room_id')
                    ->distinct()
                    ->pluck('room_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all(),
            );
        }

        if (Schema::hasTable('final_thesis_exams')) {
            $roomIds = array_merge(
                $roomIds,
                FinalThesisExam::query()
                    ->where('room_type', FinalThesisExam::ROOM_TYPE_OFFLINE)
                    ->whereNotNull('room_id')
                    ->whereHas('finalThesis.student', static fn (Builder $query): Builder => $query
                        ->withoutUnitScope()
                        ->whereIn('study_program_id', $programIds))
                    ->distinct()
                    ->pluck('room_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all(),
            );
        }

        if (Schema::hasTable('thesis_proposal_exams')) {
            $roomIds = array_merge(
                $roomIds,
                ThesisProposalExam::query()
                    ->where('room_type', ThesisProposalExam::ROOM_TYPE_OFFLINE)
                    ->whereNotNull('room_id')
                    ->whereHas('proposal.student', static fn (Builder $query): Builder => $query
                        ->withoutUnitScope()
                        ->whereIn('study_program_id', $programIds))
                    ->distinct()
                    ->pluck('room_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all(),
            );
        }

        return array_values(array_unique($roomIds));
    }

    /**
     * Collect Perkuliahan (LectureClassSession) timeline events for a given date.
     *
     * @param  array<int, list<array<string, mixed>>>  $eventsByRoom
     * @param  list<int>  $roomIds
     * @param  list<int>|null  $programIds
     */
    public function collectLectureSessionEvents(
        array &$eventsByRoom,
        string $date,
        array $roomIds,
        ?array $programIds,
        ?int $employeeId,
    ): void {
        if (! Schema::hasTable('lecture_class_sessions')) {
            return;
        }

        $classScopeQuery = LectureClass::query()
            ->select('id')
            ->when($programIds !== null, static fn (Builder $query): Builder => $query->whereIn('study_program_id', $programIds));

        $sessions = LectureClassSession::query()
            ->with(['lectureClass.course', 'sessionLecturers.employee'])
            ->whereDate('session_date', $date)
            ->where('status', '!=', LectureClassSession::STATUS_RESCHEDULED)
            ->whereNotNull('room_id')
            ->whereIn('room_id', $roomIds)
            ->whereIn('lecture_class_id', $classScopeQuery)
            ->when($employeeId !== null, static function (Builder $query) use ($employeeId): void {
                $query->whereHas('sessionLecturers', static fn (Builder $sub): Builder => $sub->where('employee_id', $employeeId));
            })
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $typeLabel = __('academic.class_data.room_monitoring.activity_types.lecture');

        foreach ($sessions as $session) {
            $span = $this->computeTimelineSpan((string) $session->start_time, (string) $session->end_time);

            if ($span === null) {
                continue;
            }

            $class = $session->lectureClass;
            $course = $class?->course;

            $courseCode = $course instanceof Course ? (string) $course->code : '-';
            $courseName = $course instanceof Course ? (string) $course->name : '-';
            $className = $class instanceof LectureClass ? (string) $class->name : '-';

            $title = sprintf('%s - %s (%s)', $courseCode, $courseName, $className);
            $timeLabel = $session->time_range;

            $lecturers = $session->sessionLecturers
                ->map(static fn (LectureClassSessionLecturer $row): ?string => $row->employee instanceof Employee
                    ? ($row->employee->full_name_with_titles ?: $row->employee->full_name)
                    : null)
                ->filter(static fn (?string $name): bool => filled($name))
                ->unique()
                ->values()
                ->all();
            $lecturerLabel = implode(', ', $lecturers);

            $tooltipParts = array_filter([
                $typeLabel.': '.$title,
                $timeLabel,
                $lecturerLabel !== '' ? $lecturerLabel : null,
            ]);

            $eventsByRoom[(int) $session->room_id][] = [
                'id' => 'lecture-'.$session->getKey(),
                'type' => self::TYPE_LECTURE,
                'type_label' => $typeLabel,
                'title' => $title,
                'time_label' => $timeLabel,
                'lecturer_label' => $lecturerLabel,
                'tooltip' => implode(' | ', $tooltipParts),
                'color' => self::COLOR_LECTURE,
                'left_pct' => $span[0],
                'width_pct' => $span[1],
                'url' => LectureClassResource::getUrl(
                    'view-schedule',
                    [
                        'record' => (int) $session->lecture_class_id,
                        'session' => (int) $session->getKey(),
                    ],
                    panel: 'academic',
                ),
            ];
        }
    }

    /**
     * Collect Ujian Kelas (LectureClassExam) timeline events for a given date.
     *
     * @param  array<int, list<array<string, mixed>>>  $eventsByRoom
     * @param  list<int>  $roomIds
     * @param  list<int>|null  $programIds
     */
    public function collectClassExamEvents(
        array &$eventsByRoom,
        string $date,
        array $roomIds,
        ?array $programIds,
        ?int $employeeId,
    ): void {
        if (! Schema::hasTable('lecture_class_exams')) {
            return;
        }

        $classScopeQuery = LectureClass::query()
            ->select('id')
            ->when($programIds !== null, static fn (Builder $query): Builder => $query->whereIn('study_program_id', $programIds));

        $exams = LectureClassExam::query()
            ->with(['lectureClass.course', 'supervisors'])
            ->whereDate('exam_date', $date)
            ->whereNotNull('room_id')
            ->whereIn('room_id', $roomIds)
            ->whereIn('lecture_class_id', $classScopeQuery)
            ->when($employeeId !== null, static function (Builder $query) use ($employeeId): void {
                $query->whereHas('supervisors', static fn (Builder $sub): Builder => $sub->where('academic_lecturers.id', $employeeId));
            })
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $typeLabel = __('academic.class_data.room_monitoring.activity_types.class_exam');

        foreach ($exams as $exam) {
            $span = $this->computeTimelineSpan((string) $exam->start_time, (string) $exam->end_time);

            if ($span === null) {
                continue;
            }

            $class = $exam->lectureClass;
            $course = $class?->course;

            $courseCode = $course instanceof Course ? (string) $course->code : '-';
            $courseName = $course instanceof Course ? (string) $course->name : '-';
            $className = $class instanceof LectureClass ? (string) $class->name : '-';

            $examTypeKey = 'academic.class_data.class_exams.types.'.(string) $exam->exam_type;
            $examTypeLabel = __($examTypeKey) !== $examTypeKey
                ? __($examTypeKey)
                : strtoupper((string) $exam->exam_type);

            $title = sprintf('[%s] %s - %s (%s)', $examTypeLabel, $courseCode, $courseName, $className);
            $timeLabel = $exam->time_range;

            $supervisors = $exam->supervisors
                ->map(static fn (Employee $emp): string => (string) ($emp->full_name_with_titles ?: $emp->full_name))
                ->filter(static fn (string $name): bool => $name !== '')
                ->unique()
                ->values()
                ->all();
            $lecturerLabel = implode(', ', $supervisors);

            $tooltipParts = array_filter([
                $typeLabel.': '.$title,
                $timeLabel,
                $lecturerLabel !== '' ? $lecturerLabel : null,
            ]);

            $eventsByRoom[(int) $exam->room_id][] = [
                'id' => 'class-exam-'.$exam->getKey(),
                'type' => self::TYPE_CLASS_EXAM,
                'type_label' => $typeLabel,
                'title' => $title,
                'time_label' => $timeLabel,
                'lecturer_label' => $lecturerLabel,
                'tooltip' => implode(' | ', $tooltipParts),
                'color' => self::COLOR_CLASS_EXAM,
                'left_pct' => $span[0],
                'width_pct' => $span[1],
                'url' => LectureClassResource::getUrl(
                    'edit-exam',
                    [
                        'record' => (int) $exam->lecture_class_id,
                        'exam' => (int) $exam->getKey(),
                    ],
                    panel: 'academic',
                ),
            ];
        }
    }

    /**
     * Collect Ujian TA and Ujian Proposal TA events gracefully when the thesis_exams table exists.
     *
     * @param  array<int, list<array<string, mixed>>>  $eventsByRoom
     * @param  Collection<int, RefClassroom>  $rooms
     */
    public function collectThesisExamEvents(
        array &$eventsByRoom,
        string $date,
        Collection $rooms,
        ?int $employeeId,
        bool $includeThesis,
        bool $includeProposal,
    ): void {
        if (! Schema::hasTable('thesis_exams')) {
            return;
        }

        // Build lookup map matching room_name against code, name, or "code - name"
        $roomLookup = [];
        foreach ($rooms as $room) {
            $roomId = (int) $room->getKey();
            $code = mb_strtolower(trim((string) $room->code));
            $name = mb_strtolower(trim((string) $room->name));

            if ($code !== '') {
                $roomLookup[$code] = $roomId;
            }
            if ($name !== '') {
                $roomLookup[$name] = $roomId;
            }
            if ($code !== '' && $name !== '') {
                $roomLookup[$code.' - '.$name] = $roomId;
            }
        }

        $exams = ThesisExam::query()
            ->with(['employee', 'student'])
            ->whereDate('exam_date', $date)
            ->whereNotNull('room_name')
            ->when($employeeId !== null, static fn (Builder $query): Builder => $query->where('employee_id', $employeeId))
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        foreach ($exams as $exam) {
            $roomKey = mb_strtolower(trim((string) $exam->room_name));
            $matchedRoomId = $roomLookup[$roomKey] ?? null;

            if ($matchedRoomId === null) {
                continue;
            }

            $isProposal = mb_strtolower(trim((string) $exam->exam_stage)) === mb_strtolower(ThesisExam::STAGE_PROPOSAL);

            if ($isProposal && ! $includeProposal) {
                continue;
            }

            if (! $isProposal && ! $includeThesis) {
                continue;
            }

            $span = $this->computeTimelineSpan((string) $exam->start_time, (string) $exam->end_time);

            if ($span === null) {
                continue;
            }

            $type = $isProposal ? self::TYPE_PROPOSAL_EXAM : self::TYPE_THESIS_EXAM;
            $color = $isProposal ? self::COLOR_PROPOSAL_EXAM : self::COLOR_THESIS_EXAM;
            $typeLabel = $isProposal
                ? __('academic.class_data.room_monitoring.activity_types.proposal_exam')
                : __('academic.class_data.room_monitoring.activity_types.thesis_exam');

            $studentLabel = trim(implode(' - ', array_filter([
                $exam->resolved_student_nim !== '-' ? $exam->resolved_student_nim : null,
                $exam->resolved_student_name,
            ])));

            $title = sprintf(
                '[%s] %s',
                $typeLabel,
                $studentLabel !== '' ? $studentLabel : (string) $exam->title,
            );
            $timeLabel = $exam->time_range;
            $lecturerLabel = $exam->employee instanceof Employee
                ? (string) ($exam->employee->full_name_with_titles ?: $exam->employee->full_name)
                : '';

            $tooltipParts = array_filter([
                $title,
                $timeLabel,
                $lecturerLabel !== '' ? $lecturerLabel : null,
                filled($exam->title) ? (string) $exam->title : null,
            ]);

            $eventsByRoom[$matchedRoomId][] = [
                'id' => $type.'-'.$exam->getKey(),
                'type' => $type,
                'type_label' => $typeLabel,
                'title' => $title,
                'time_label' => $timeLabel,
                'lecturer_label' => $lecturerLabel,
                'tooltip' => implode(' | ', $tooltipParts),
                'color' => $color,
                'left_pct' => $span[0],
                'width_pct' => $span[1],
                'url' => null,
            ];
        }
    }

    /**
     * Collect offline Ujian TA (FinalThesisExam) timeline blocks for a given date,
     * linking directly to FinalThesisResource exam-requirements on the academic panel.
     *
     * @param  array<int, list<array<string, mixed>>>  $eventsByRoom
     * @param  list<int>  $roomIds
     * @param  list<int>|null  $programIds
     */
    public function collectFinalThesisExamEvents(
        array &$eventsByRoom,
        string $date,
        array $roomIds,
        ?array $programIds,
        ?int $employeeId,
    ): void {
        if (! Schema::hasTable('final_thesis_exams')) {
            return;
        }

        $exams = FinalThesisExam::query()
            ->with(['finalThesis.student', 'finalThesis.advisors.lecturer', 'examiners'])
            ->where('room_type', FinalThesisExam::ROOM_TYPE_OFFLINE)
            ->whereDate('exam_date', $date)
            ->whereNotNull('room_id')
            ->whereIn('room_id', $roomIds)
            ->when($programIds !== null, static function (Builder $query) use ($programIds): void {
                $query->whereHas('finalThesis.student', static fn (Builder $sub): Builder => $sub
                    ->withoutUnitScope()
                    ->whereIn('study_program_id', $programIds));
            })
            ->when($employeeId !== null, static function (Builder $query) use ($employeeId): void {
                $query->where(static function (Builder $sub) use ($employeeId): void {
                    $sub->whereHas('examiners', static fn (Builder $q): Builder => $q->where('academic_lecturers.id', $employeeId))
                        ->orWhereHas('finalThesis.advisors', static fn (Builder $q): Builder => $q->where('employee_id', $employeeId));
                });
            })
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $typeLabel = __('academic.class_data.room_monitoring.activity_types.thesis_exam');

        foreach ($exams as $exam) {
            $span = $this->computeTimelineSpan((string) $exam->start_time, (string) $exam->end_time);

            if ($span === null) {
                continue;
            }

            $thesis = $exam->finalThesis;
            $student = $thesis?->student;
            $stageName = filled($exam->stage_name) ? (string) $exam->stage_name : $typeLabel;

            $studentLabel = trim(implode(' - ', array_filter([
                filled($student?->nim) ? (string) $student->nim : null,
                filled($student?->full_name) ? (string) $student->full_name : null,
            ])));

            $plainTitle = filled($thesis?->title)
                ? trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $thesis->title), ENT_QUOTES | ENT_HTML5, 'UTF-8')))
                : '-';

            $title = sprintf(
                '[%s] %s',
                $stageName,
                $studentLabel !== '' ? $studentLabel : $plainTitle,
            );

            $lecturerNames = $exam->examiners
                ->map(static fn (Lecturer $lecturer): string => (string) ($lecturer->full_name_with_titles ?: $lecturer->full_name))
                ->concat(
                    ($thesis?->advisors ?? collect())
                        ->map(static fn (FinalThesisMember $sup): string => (string) ($sup->lecturer?->full_name_with_titles ?? '')),
                )
                ->filter(static fn (string $name): bool => $name !== '')
                ->unique()
                ->values()
                ->all();

            $lecturerLabel = implode(', ', $lecturerNames);
            $timeLabel = $exam->time_range;

            $tooltipParts = array_filter([
                $typeLabel.': '.$title,
                $timeLabel,
                $lecturerLabel !== '' ? $lecturerLabel : null,
                $plainTitle !== '-' ? $plainTitle : null,
            ]);

            $eventsByRoom[(int) $exam->room_id][] = [
                'id' => 'final-thesis-exam-'.$exam->getKey(),
                'type' => self::TYPE_THESIS_EXAM,
                'type_label' => $typeLabel,
                'title' => $title,
                'time_label' => $timeLabel,
                'lecturer_label' => $lecturerLabel,
                'tooltip' => implode(' | ', $tooltipParts),
                'color' => self::COLOR_THESIS_EXAM,
                'left_pct' => $span[0],
                'width_pct' => $span[1],
                'url' => FinalThesisResource::getUrl(
                    'exam-requirements',
                    ['record' => (int) $exam->final_thesis_id],
                    panel: 'academic',
                ),
            ];
        }
    }

    /**
     * Collect offline Ujian Proposal TA (ThesisProposalExam) timeline blocks for a given date,
     * linking directly to ThesisProposalResource edit-exam on the academic panel.
     *
     * @param  array<int, list<array<string, mixed>>>  $eventsByRoom
     * @param  list<int>  $roomIds
     * @param  list<int>|null  $programIds
     */
    public function collectProposalExamEvents(
        array &$eventsByRoom,
        string $date,
        array $roomIds,
        ?array $programIds,
        ?int $employeeId,
    ): void {
        if (! Schema::hasTable('thesis_proposal_exams')) {
            return;
        }

        $exams = ThesisProposalExam::query()
            ->with(['proposal.student', 'proposal.supervisors.lecturer', 'stage', 'examiners'])
            ->where('room_type', ThesisProposalExam::ROOM_TYPE_OFFLINE)
            ->whereDate('exam_date', $date)
            ->whereNotNull('room_id')
            ->whereIn('room_id', $roomIds)
            ->when($programIds !== null, static function (Builder $query) use ($programIds): void {
                $query->whereHas('proposal.student', static fn (Builder $sub): Builder => $sub
                    ->withoutUnitScope()
                    ->whereIn('study_program_id', $programIds));
            })
            ->when($employeeId !== null, static function (Builder $query) use ($employeeId): void {
                $query->where(static function (Builder $sub) use ($employeeId): void {
                    $sub->whereHas('examiners', static fn (Builder $q): Builder => $q->where('academic_lecturers.id', $employeeId))
                        ->orWhereHas('proposal.supervisors', static fn (Builder $q): Builder => $q->where('employee_id', $employeeId));
                });
            })
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $typeLabel = __('academic.class_data.room_monitoring.activity_types.proposal_exam');

        foreach ($exams as $exam) {
            $span = $this->computeTimelineSpan((string) $exam->start_time, (string) $exam->end_time);

            if ($span === null) {
                continue;
            }

            $proposal = $exam->proposal;
            $student = $proposal?->student;
            $stageName = (string) ($exam->stage?->name ?? $typeLabel);

            $studentLabel = trim(implode(' - ', array_filter([
                filled($student?->nim) ? (string) $student->nim : null,
                filled($student?->full_name) ? (string) $student->full_name : null,
            ])));

            $title = sprintf(
                '[%s] %s',
                $stageName,
                $studentLabel !== '' ? $studentLabel : (string) ($proposal?->title ?? '-'),
            );

            $lecturerNames = $exam->examiners
                ->map(static fn (Lecturer $lecturer): string => (string) ($lecturer->full_name_with_titles ?: $lecturer->full_name))
                ->concat(
                    ($proposal?->supervisors ?? collect())
                        ->map(static fn (ThesisProposalSupervisor $sup): string => (string) ($sup->lecturer?->full_name_with_titles ?? '')),
                )
                ->filter(static fn (string $name): bool => $name !== '')
                ->unique()
                ->values()
                ->all();

            $lecturerLabel = implode(', ', $lecturerNames);
            $timeLabel = $exam->time_range;

            $tooltipParts = array_filter([
                $typeLabel.': '.$title,
                $timeLabel,
                $lecturerLabel !== '' ? $lecturerLabel : null,
                filled($proposal?->title) ? (string) $proposal->title : null,
            ]);

            $eventsByRoom[(int) $exam->room_id][] = [
                'id' => 'proposal-exam-'.$exam->getKey(),
                'type' => self::TYPE_PROPOSAL_EXAM,
                'type_label' => $typeLabel,
                'title' => $title,
                'time_label' => $timeLabel,
                'lecturer_label' => $lecturerLabel,
                'tooltip' => implode(' | ', $tooltipParts),
                'color' => self::COLOR_PROPOSAL_EXAM,
                'left_pct' => $span[0],
                'width_pct' => $span[1],
                'url' => ThesisProposalResource::getUrl(
                    'edit-exam',
                    [
                        'record' => (int) $exam->thesis_proposal_id,
                        'exam' => (int) $exam->getKey(),
                    ],
                    panel: 'academic',
                ),
            ];
        }
    }

    /**
     * Assign non-overlapping vertical stacking lanes to events within a single room row.
     *
     * @param  list<array<string, mixed>>  $events
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    public function assignEventLanes(array $events): array
    {
        if ($events === []) {
            return [[], 0];
        }

        usort($events, static function (array $a, array $b): int {
            $leftCompare = ((float) $a['left_pct']) <=> ((float) $b['left_pct']);

            if ($leftCompare !== 0) {
                return $leftCompare;
            }

            return ((float) $b['width_pct']) <=> ((float) $a['width_pct']);
        });

        /** @var list<float> $laneEnds */
        $laneEnds = [];
        $stacked = [];

        foreach ($events as $event) {
            $left = (float) $event['left_pct'];
            $end = $left + (float) $event['width_pct'];
            $assignedLane = null;

            foreach ($laneEnds as $laneIndex => $laneEnd) {
                if ($laneEnd <= $left + 0.1) {
                    $assignedLane = $laneIndex;
                    $laneEnds[$laneIndex] = $end;
                    break;
                }
            }

            if ($assignedLane === null) {
                $assignedLane = count($laneEnds);
                $laneEnds[] = $end;
            }

            $event['lane'] = $assignedLane;
            $event['top_px'] = 6 + ($assignedLane * 34);
            $stacked[] = $event;
        }

        return [$stacked, count($laneEnds)];
    }

    /**
     * Normalize an incoming date string into YYYY-MM-DD, falling back to today in the app timezone.
     */
    public function normalizeDate(mixed $rawDate, Carbon $fallbackNow): string
    {
        if (is_string($rawDate) && trim($rawDate) !== '') {
            try {
                return Carbon::parse(trim($rawDate), $fallbackNow->getTimezone())->toDateString();
            } catch (Throwable) {
                return $fallbackNow->toDateString();
            }
        }

        return $fallbackNow->toDateString();
    }
}
