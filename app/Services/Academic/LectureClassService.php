<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business service for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah
 * (SEVIMA list_kelas): option lookups, hierarchical filters, weekly schedule formatting,
 * live lecturer SKS load calculation, and transactional detail synchronization.
 */
class LectureClassService
{
    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
    ) {}

    /**
     * ISO day-of-week options (1 = Senin .. 7 = Minggu).
     *
     * @return array<int, string>
     */
    public static function dayOptions(): array
    {
        return [
            1 => __('academic.class_data.lecture_classes.days.1'),
            2 => __('academic.class_data.lecture_classes.days.2'),
            3 => __('academic.class_data.lecture_classes.days.3'),
            4 => __('academic.class_data.lecture_classes.days.4'),
            5 => __('academic.class_data.lecture_classes.days.5'),
            6 => __('academic.class_data.lecture_classes.days.6'),
            7 => __('academic.class_data.lecture_classes.days.7'),
        ];
    }

    /**
     * Standard campus schedule time slot options (07:00..21:30).
     *
     * @return array<string, string>
     */
    public static function timeSlotOptions(): array
    {
        $slots = [
            '07:00',
            '07:30',
            '07:50',
            '08:00',
            '08:30',
            '08:40',
            '09:00',
            '09:30',
            '09:40',
            '10:00',
            '10:20',
            '10:30',
            '11:00',
            '11:10',
            '11:20',
            '11:30',
            '12:00',
            '12:10',
            '12:30',
            '13:00',
            '13:30',
            '13:50',
            '14:00',
            '14:30',
            '14:40',
            '15:00',
            '15:30',
            '16:00',
            '16:20',
            '16:30',
            '17:00',
            '17:10',
            '17:30',
            '18:00',
            '18:30',
            '19:00',
            '19:20',
            '19:30',
            '20:00',
            '20:10',
            '20:30',
            '21:00',
            '21:30',
        ];

        $options = [];

        foreach ($slots as $slot) {
            $options[$slot] = $slot;
        }

        return $options;
    }

    /**
     * Learning delivery method options.
     *
     * @return array<string, string>
     */
    public static function learningMethodOptions(): array
    {
        return [
            LectureClass::LEARNING_METHOD_OFFLINE => __('academic.class_data.lecture_classes.learning_methods.offline'),
            LectureClass::LEARNING_METHOD_ONLINE => __('academic.class_data.lecture_classes.learning_methods.online'),
            LectureClass::LEARNING_METHOD_HYBRID => __('academic.class_data.lecture_classes.learning_methods.hybrid'),
        ];
    }

    /**
     * Class type options (Jenis Kelas).
     *
     * @return array<string, string>
     */
    public static function classTypeOptions(): array
    {
        return [
            LectureClass::CLASS_TYPE_CASE_METHOD => __('academic.class_data.lecture_classes.class_types.case_method'),
            LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT => __('academic.class_data.lecture_classes.class_types.team_based_project'),
            LectureClass::CLASS_TYPE_REGULAR => __('academic.class_data.lecture_classes.class_types.regular'),
        ];
    }

    /**
     * Teaching method options (Metode Pengajaran).
     *
     * @return array<string, string>
     */
    public static function teachingMethodOptions(): array
    {
        return [
            LectureClass::TEACHING_METHOD_SINGLE => __('academic.class_data.lecture_classes.teaching_methods.single'),
            LectureClass::TEACHING_METHOD_TEAM => __('academic.class_data.lecture_classes.teaching_methods.team'),
        ];
    }

    /**
     * Status filter options for list-kelas (Jenis Status).
     *
     * @return array<string, string>
     */
    public static function statusFilterOptions(): array
    {
        return [
            'grade_locked' => __('academic.class_data.lecture_classes.status_filters.grade_locked'),
            'grade_unlocked' => __('academic.class_data.lecture_classes.status_filters.grade_unlocked'),
            'grade_published' => __('academic.class_data.lecture_classes.status_filters.grade_published'),
            'grade_hidden' => __('academic.class_data.lecture_classes.status_filters.grade_hidden'),
            'no_lecturer' => __('academic.class_data.lecture_classes.status_filters.no_lecturer'),
            'no_schedule' => __('academic.class_data.lecture_classes.status_filters.no_schedule'),
        ];
    }

    /**
     * Format SKS numeric values cleanly without trailing ".00" for whole integers.
     */
    public static function formatSksNumber(float|int|string|null $value): string
    {
        $numeric = round((float) ($value ?? 0), 2);

        if ((float) (int) $numeric === $numeric) {
            return (string) (int) $numeric;
        }

        return rtrim(rtrim(number_format($numeric, 2, '.', ''), '0'), '.');
    }

    /**
     * Format all weekly schedules of a lecture class as multi-line strings
     * (e.g. "Rabu, 08:40 s.d 10:20") or "-" when empty.
     */
    public function formatWeeklySchedules(LectureClass $class): string
    {
        $schedules = $class->relationLoaded('weeklySchedules')
            ? $class->weeklySchedules
            : $class->weeklySchedules()->get();

        if ($schedules->isEmpty()) {
            return '-';
        }

        $days = self::dayOptions();
        $rangeSeparator = __('academic.class_data.lecture_classes.schedule_range_separator');

        $lines = $schedules
            ->map(static function (LectureClassWeeklySchedule $slot) use ($days, $rangeSeparator): string {
                $dayLabel = $days[(int) $slot->day_of_week] ?? (string) $slot->day_of_week;
                $start = substr((string) $slot->start_time, 0, 5);
                $end = substr((string) $slot->end_time, 0, 5);

                return sprintf('%s, %s %s %s', $dayLabel, $start, $rangeSeparator, $end);
            })
            ->filter(static fn (string $line): bool => $line !== '')
            ->values()
            ->all();

        return $lines !== [] ? implode("\n", $lines) : '-';
    }

    /**
     * Calculate a lecturer's teaching load and taught classes in the same academic period
     * for both the live SKS load banner and the "Lihat Pengajaran" modal.
     *
     * @return array{
     *     employee_id: int,
     *     employee_label: string,
     *     period_name: string,
     *     taught_sks: float,
     *     after_this_class_sks: float,
     *     max_sks: float,
     *     taught_sks_display: string,
     *     after_this_class_sks_display: string,
     *     max_sks_display: string,
     *     is_over_limit: bool,
     *     classes: list<array{
     *         course_label: string,
     *         class_name: string,
     *         sks: string,
     *         schedule: string
     *     }>
     * }
     */
    public function getLecturerTeachingSummary(
        int $employeeId,
        int $academicPeriodId,
        ?int $excludeClassId = null,
        float $currentClassCredits = 0.0,
        float $maxCredits = 16.0,
    ): array {
        $employee = Employee::query()
            ->withoutUnitScope()
            ->with('functionalPosition')
            ->find($employeeId);

        $period = AcademicPeriod::query()->find($academicPeriodId);

        $resolvedMaxCredits = $maxCredits;

        if ($employee instanceof Employee && (int) ($employee->functionalPosition?->max_credits ?? 0) > 0) {
            $resolvedMaxCredits = (float) $employee->functionalPosition->max_credits;
        }

        $otherClasses = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->when($excludeClassId !== null, static fn (Builder $query): Builder => $query->whereKeyNot($excludeClassId))
            ->whereHas('lecturers', static fn (Builder $query): Builder => $query->where('employee_id', $employeeId))
            ->with([
                'course',
                'weeklySchedules',
                'lecturers' => static fn ($query) => $query->where('employee_id', $employeeId),
            ])
            ->orderBy('course_id')
            ->orderBy('name')
            ->get();

        $taughtSks = 0.0;
        $classes = [];

        foreach ($otherClasses as $otherClass) {
            if (! $otherClass instanceof LectureClass) {
                continue;
            }

            /** @var LectureClassLecturer|null $assignment */
            $assignment = $otherClass->lecturers->first();
            $effectiveSks = $assignment instanceof LectureClassLecturer && $assignment->sks_load !== null
                ? (float) $assignment->sks_load
                : $otherClass->effective_credits;

            $taughtSks = round($taughtSks + $effectiveSks, 2);

            $course = $otherClass->course;
            $courseLabel = $course instanceof Course
                ? trim(sprintf('%s %s', (string) $course->code, (string) $course->name))
                : '-';

            $formattedSchedule = $this->formatWeeklySchedules($otherClass);

            $classes[] = [
                'course_label' => $courseLabel,
                'class_name' => (string) $otherClass->name,
                'sks' => self::formatSksNumber($effectiveSks),
                'schedule' => $formattedSchedule === '-' ? '' : $formattedSchedule,
            ];
        }

        $afterThisClassSks = round($taughtSks + max(0.0, $currentClassCredits), 2);
        $employeeLabel = $employee instanceof Employee
            ? $this->formatEmployeeLabel($employee)
            : '-';

        return [
            'employee_id' => $employeeId,
            'employee_label' => $employeeLabel,
            'period_name' => $period instanceof AcademicPeriod ? (string) $period->name : '-',
            'taught_sks' => $taughtSks,
            'after_this_class_sks' => $afterThisClassSks,
            'max_sks' => $resolvedMaxCredits,
            'taught_sks_display' => self::formatSksNumber($taughtSks),
            'after_this_class_sks_display' => self::formatSksNumber($afterThisClassSks),
            'max_sks_display' => self::formatSksNumber($resolvedMaxCredits),
            'is_over_limit' => $afterThisClassSks > $resolvedMaxCredits,
            'classes' => $classes,
        ];
    }

    /**
     * Atomically persist assigned lecturers, weekly schedules, and all three distribution
     * pivots (Sebaran Prodi, Sebaran Sistem Kuliah, Sebaran Kelas Mahasiswa) for a LectureClass.
     *
     * @param  array<string, mixed>  $payload
     */
    public function syncClassDetails(LectureClass $class, array $payload): void
    {
        DB::transaction(function () use ($class, $payload): void {
            $teachingMethod = (string) ($payload['teaching_method'] ?? $class->teaching_method ?? LectureClass::TEACHING_METHOD_SINGLE);

            // 1. Sync assigned lecturers (single or team teaching)
            $class->lecturers()->delete();

            if ($teachingMethod === LectureClass::TEACHING_METHOD_TEAM) {
                $teamRows = is_array($payload['team_lecturers'] ?? null) ? $payload['team_lecturers'] : [];
                $seenEmployeeIds = [];
                $sortOrder = 1;

                foreach ($teamRows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $employeeId = isset($row['employee_id']) && is_numeric($row['employee_id'])
                        ? (int) $row['employee_id']
                        : null;

                    if ($employeeId === null || $employeeId <= 0 || in_array($employeeId, $seenEmployeeIds, true)) {
                        continue;
                    }

                    $seenEmployeeIds[] = $employeeId;

                    $sksLoad = isset($row['sks_load']) && $row['sks_load'] !== '' && is_numeric($row['sks_load'])
                        ? round((float) $row['sks_load'], 2)
                        : null;

                    $class->lecturers()->create([
                        'employee_id' => $employeeId,
                        'is_primary' => $sortOrder === 1,
                        'sks_load' => $sksLoad,
                        'sort_order' => $sortOrder++,
                    ]);
                }
            } else {
                $primaryEmployeeId = isset($payload['primary_employee_id']) && is_numeric($payload['primary_employee_id'])
                    ? (int) $payload['primary_employee_id']
                    : null;

                if ($primaryEmployeeId !== null && $primaryEmployeeId > 0) {
                    $class->lecturers()->create([
                        'employee_id' => $primaryEmployeeId,
                        'is_primary' => true,
                        'sks_load' => null,
                        'sort_order' => 1,
                    ]);
                }
            }

            // 2. Sync weekly schedules
            $class->weeklySchedules()->delete();
            $scheduleRows = is_array($payload['weekly_schedules'] ?? null) ? $payload['weekly_schedules'] : [];
            $scheduleOrder = 1;

            foreach ($scheduleRows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $dayOfWeek = isset($row['day_of_week']) && is_numeric($row['day_of_week'])
                    ? (int) $row['day_of_week']
                    : null;
                $startTime = trim((string) ($row['start_time'] ?? ''));
                $endTime = trim((string) ($row['end_time'] ?? ''));

                if ($dayOfWeek === null || $dayOfWeek < 1 || $dayOfWeek > 7 || $startTime === '' || $endTime === '') {
                    continue;
                }

                $meetingTypeId = isset($row['meeting_type_id']) && is_numeric($row['meeting_type_id'])
                    ? (int) $row['meeting_type_id']
                    : null;
                $roomId = isset($row['room_id']) && is_numeric($row['room_id'])
                    ? (int) $row['room_id']
                    : null;
                $learningMethod = (string) ($row['learning_method'] ?? LectureClass::LEARNING_METHOD_OFFLINE);

                if (! array_key_exists($learningMethod, self::learningMethodOptions())) {
                    $learningMethod = LectureClass::LEARNING_METHOD_OFFLINE;
                }

                $class->weeklySchedules()->create([
                    'day_of_week' => $dayOfWeek,
                    'start_time' => substr($startTime, 0, 5),
                    'end_time' => substr($endTime, 0, 5),
                    'meeting_type_id' => $meetingTypeId,
                    'learning_method' => $learningMethod,
                    'room_id' => $roomId,
                    'sort_order' => $scheduleOrder++,
                ]);
            }

            // 3. Sync Sebaran Program Studi
            $studyProgramIds = $this->normalizeIdList($payload['distributed_study_program_ids'] ?? []);
            $class->distributedStudyPrograms()->sync($studyProgramIds);

            // 4. Sync Sebaran Sistem Kuliah
            $lectureSystemIds = $this->normalizeIdList($payload['distributed_lecture_system_ids'] ?? []);
            $class->distributedLectureSystems()->sync($lectureSystemIds);

            // 5. Sync Sebaran Kelas Mahasiswa
            $studentClassIds = $this->normalizeIdList($payload['distributed_student_class_ids'] ?? []);
            $class->distributedStudentClasses()->sync($studentClassIds);
        });
    }

    /**
     * Build selectable academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default active/latest academic period ID (preferring 2026 Ganjil / active).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->studyProgramSettingService->resolveDefaultPeriodId();
    }

    /**
     * Resolve default lecture dates and meeting count from the selected academic period.
     *
     * @return array{start_date: ?string, end_date: ?string, meeting_count: int}
     */
    public function resolveDefaultPeriodDates(?int $academicPeriodId): array
    {
        if ($academicPeriodId === null) {
            return [
                'start_date' => null,
                'end_date' => null,
                'meeting_count' => 16,
            ];
        }

        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return [
                'start_date' => null,
                'end_date' => null,
                'meeting_count' => 16,
            ];
        }

        $startDate = $period->lecture_start_date ?? $period->start_date;
        $endDate = $period->lecture_end_date ?? $period->end_date;

        return [
            'start_date' => $startDate?->format('Y-m-d'),
            'end_date' => $endDate?->format('Y-m-d'),
            'meeting_count' => (int) ($period->meeting_count ?: 16),
        ];
    }

    /**
     * Build descending curriculum year options from ref_curriculum_years and academic_courses.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = [];

        if (Schema::hasTable('ref_curriculum_years')) {
            $years = array_merge(
                $years,
                RefCurriculumYear::query()
                    ->whereNotNull('year')
                    ->where('year', '!=', '')
                    ->pluck('year')
                    ->map(static fn (mixed $year): string => trim((string) $year))
                    ->all(),
            );
        }

        if (Schema::hasTable('academic_courses') && Schema::hasColumn('academic_courses', 'curriculum_year')) {
            $years = array_merge(
                $years,
                Course::query()
                    ->withoutUnitScope()
                    ->whereNotNull('curriculum_year')
                    ->where('curriculum_year', '!=', '')
                    ->distinct()
                    ->pluck('curriculum_year')
                    ->map(static fn (mixed $year): string => trim((string) $year))
                    ->all(),
            );
        }

        if ($years === []) {
            $years = ['2026'];
        }

        $uniqueYears = array_values(array_unique(array_filter($years, static fn (string $y): bool => $y !== '')));
        usort($uniqueYears, static fn (string $a, string $b): int => strnatcmp($b, $a));

        $options = [];

        foreach ($uniqueYears as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Resolve default curriculum year ("2026" when available, else latest).
     */
    public function resolveDefaultCurriculumYear(): string
    {
        $options = $this->getCurriculumYearOptions();

        if (array_key_exists('2026', $options)) {
            return '2026';
        }

        $first = array_key_first($options);

        return is_string($first) ? $first : '2026';
    }

    /**
     * Build hierarchical University -> Faculty -> Study Program filter options.
     *
     * @return array<string, string>
     */
    public function getProdiFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default hierarchical filter key (University root).
     */
    public function resolveDefaultProdiFilterKey(): ?string
    {
        $options = $this->getProdiFilterOptions();
        $first = array_key_first($options);

        return is_string($first) ? $first : null;
    }

    /**
     * Build flat Study Program options ("S1 - Agribisnis") for Create form selects.
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        return StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => $program->formatted_name,
            ])
            ->all();
    }

    /**
     * Build searchable course options filtered by curriculum year and study program (including MKU).
     *
     * @return array<int, string>
     */
    public function getCourseOptions(?string $curriculumYear, ?int $studyProgramId): array
    {
        return Course::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->when(filled($curriculumYear), static fn (Builder $query): Builder => $query->where('curriculum_year', (string) $curriculumYear))
            ->when($studyProgramId !== null && $studyProgramId > 0, static function (Builder $query) use ($studyProgramId): Builder {
                return $query->where(static function (Builder $subQuery) use ($studyProgramId): void {
                    $subQuery->where('study_program_id', $studyProgramId)
                        ->orWhere('is_mku', true);
                });
            })
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static function (Course $course): array {
                $credits = (float) ($course->credits ?? 0);
                $effective = $credits > 0 ? $credits : (float) ($course->total_credits ?? 0);

                return [
                    (int) $course->getKey() => sprintf(
                        '%s - %s (%s SKS)',
                        $course->code,
                        $course->name,
                        number_format($effective, 2, '.', ''),
                    ),
                ];
            })
            ->all();
    }

    /**
     * Resolve effective numeric credits for a given course ID.
     */
    public function resolveCourseCredits(?int $courseId): float
    {
        if ($courseId === null || $courseId <= 0) {
            return 0.0;
        }

        $course = Course::query()->withoutUnitScope()->find($courseId);

        if (! $course instanceof Course) {
            return 0.0;
        }

        $credits = (float) ($course->credits ?? 0);

        return $credits > 0 ? $credits : (float) ($course->total_credits ?? 0);
    }

    /**
     * Build active Sistem Kuliah options from ref_learning_systems.
     *
     * @return array<int, string>
     */
    public function getLectureSystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->when(Schema::hasColumn('ref_learning_systems', 'is_active'), static fn (Builder $query): Builder => $query->where('is_active', true))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve default Sistem Kuliah ID (preferring "Reguler").
     */
    public function resolveDefaultLectureSystemId(): ?int
    {
        $options = $this->getLectureSystemOptions();

        foreach ($options as $id => $name) {
            if (strcasecmp(trim($name), 'Reguler') === 0) {
                return (int) $id;
            }
        }

        $first = array_key_first($options);

        return is_int($first) ? $first : null;
    }

    /**
     * Build Kelas Mahasiswa / Kelas Perkuliahan options from canonical ref_class_sections.
     *
     * @return array<int, string>
     */
    public function getStudentClassOptions(): array
    {
        if (! Schema::hasTable('ref_class_sections')) {
            return [];
        }

        return RefClassSection::query()
            ->orderBy('code')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build Jenis Pertemuan options from ref_meeting_types.
     *
     * @return array<int, string>
     */
    public function getMeetingTypeOptions(): array
    {
        if (! Schema::hasTable('ref_meeting_types')) {
            return [];
        }

        return RefMeetingType::query()
            ->orderBy('id')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve default Jenis Pertemuan ID (preferring code "K" / "Kuliah").
     */
    public function resolveDefaultMeetingTypeId(): ?int
    {
        if (! Schema::hasTable('ref_meeting_types')) {
            return null;
        }

        $kuliahId = RefMeetingType::query()
            ->where('code', 'K')
            ->orWhere('name', 'Kuliah')
            ->value('id');

        if ($kuliahId !== null) {
            return (int) $kuliahId;
        }

        $firstId = RefMeetingType::query()->orderBy('id')->value('id');

        return $firstId !== null ? (int) $firstId : null;
    }

    /**
     * Build active Ruang Kuliah options from ref_classrooms.
     *
     * @return array<int, string>
     */
    public function getRoomOptions(): array
    {
        if (! Schema::hasTable('ref_classrooms')) {
            return [];
        }

        return RefClassroom::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefClassroom $room): array => [
                (int) $room->getKey() => sprintf('%s - %s', $room->code, $room->name),
            ])
            ->all();
    }

    /**
     * Build searchable active employee/lecturer options formatted as "{nip} - {full_name_with_titles}".
     *
     * @return array<int, string>
     */
    public function getEmployeeOptions(): array
    {
        return Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatEmployeeLabel($employee),
            ])
            ->all();
    }

    /**
     * Format an employee option label cleanly as "{nip} - {full_name_with_titles}".
     */
    public function formatEmployeeLabel(Employee $employee): string
    {
        $identifier = filled($employee->nip)
            ? (string) $employee->nip
            : (filled($employee->nidn) ? (string) $employee->nidn : '-');

        return sprintf('%s - %s', $identifier, $employee->full_name_with_titles);
    }

    /**
     * Build hierarchical University -> Faculty -> Study Program data for the
     * Sebaran Program Studi checkbox tree.
     *
     * @return array{
     *     university_name: string,
     *     all_program_ids: list<int>,
     *     faculties: list<array{
     *         faculty_id: int,
     *         faculty_name: string,
     *         program_ids: list<int>,
     *         programs: array<int, string>
     *     }>
     * }
     */
    public function getFacultyStudyProgramGroups(): array
    {
        $unitOptions = $this->studyProgramSettingService->buildUnitFilterOptions();
        $universityName = (string) (reset($unitOptions) ?: config('app.name', 'Universitas'));

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        $allProgramIds = [];
        $facultyGroups = [];

        foreach ($faculties as $faculty) {
            $programs = [];
            $programIds = [];

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $programId = (int) $program->getKey();
                $programs[$programId] = $program->formatted_name;
                $programIds[] = $programId;
                $allProgramIds[] = $programId;
            }

            if ($programs === []) {
                continue;
            }

            $facultyGroups[] = [
                'faculty_id' => (int) $faculty->getKey(),
                'faculty_name' => (string) $faculty->name,
                'program_ids' => $programIds,
                'programs' => $programs,
            ];
        }

        return [
            'university_name' => $universityName,
            'all_program_ids' => $allProgramIds,
            'faculties' => $facultyGroups,
        ];
    }

    /**
     * Apply hierarchical Prodi Pengampu unit filter to a LectureClass query.
     *
     * @param  Builder<LectureClass>  $query
     * @return Builder<LectureClass>
     */
    public function applyProdiPengampuFilter(Builder $query, ?string $unitFilterKey): Builder
    {
        $programIds = $this->resolveStudyProgramIdsForUnitFilter($unitFilterKey);

        if ($programIds === null) {
            return $query;
        }

        if ($programIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('lecture_classes.study_program_id', $programIds);
    }

    /**
     * Apply hierarchical Prodi Sebaran filter matching classes where either the owning
     * study_program_id OR distributedStudyPrograms matches the selected unit hierarchy.
     *
     * @param  Builder<LectureClass>  $query
     * @return Builder<LectureClass>
     */
    public function applyProdiSebaranFilter(Builder $query, ?string $unitFilterKey): Builder
    {
        $programIds = $this->resolveStudyProgramIdsForUnitFilter($unitFilterKey);

        if ($programIds === null) {
            return $query;
        }

        if ($programIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(static function (Builder $subQuery) use ($programIds): void {
            $subQuery->whereIn('lecture_classes.study_program_id', $programIds)
                ->orWhereHas(
                    'distributedStudyPrograms',
                    static fn (Builder $pivotQuery): Builder => $pivotQuery->whereIn('ref_study_programs.id', $programIds),
                );
        });
    }

    /**
     * Apply Jenis Status filter to a LectureClass query.
     *
     * @param  Builder<LectureClass>  $query
     * @return Builder<LectureClass>
     */
    public function applyStatusFilter(Builder $query, ?string $statusKey): Builder
    {
        return match ($statusKey) {
            'grade_locked' => $query->where('lecture_classes.is_grade_locked', true),
            'grade_unlocked' => $query->where('lecture_classes.is_grade_locked', false),
            'grade_published' => $query->where('lecture_classes.is_grade_published', true),
            'grade_hidden' => $query->where('lecture_classes.is_grade_published', false),
            'no_lecturer' => $query->whereDoesntHave('lecturers'),
            'no_schedule' => $query->whereDoesntHave('weeklySchedules'),
            default => $query,
        };
    }

    /**
     * Resolve matching Study Program IDs for a composite unit key, or null for root University.
     *
     * @return list<int>|null
     */
    public function resolveStudyProgramIdsForUnitFilter(?string $unitFilterKey): ?array
    {
        [$unitType, $unitId] = $this->studyProgramSettingService->parseUnitKey($unitFilterKey);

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
            ->all();
    }

    /**
     * Hydrate virtual form fields (lecturers, weekly schedules, and 3 Sebaran pivots)
     * from an existing LectureClass record for EditLectureClass.
     *
     * @return array<string, mixed>
     */
    public function extractFormStateFromRecord(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course',
            'lecturers',
            'weeklySchedules',
            'distributedStudyPrograms',
            'distributedLectureSystems',
            'distributedStudentClasses',
        ]);

        $lecturerRows = $class->lecturers->values();
        $primaryEmployeeId = $lecturerRows->first()?->employee_id;

        $teamLecturers = $lecturerRows
            ->map(static fn (LectureClassLecturer $row): array => [
                'employee_id' => $row->employee_id,
                'sks_load' => $row->sks_load !== null ? (float) $row->sks_load : null,
            ])
            ->all();

        $weeklySchedules = $class->weeklySchedules
            ->map(static fn (LectureClassWeeklySchedule $slot): array => [
                'day_of_week' => (int) $slot->day_of_week,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
                'meeting_type_id' => $slot->meeting_type_id,
                'learning_method' => (string) $slot->learning_method,
                'room_id' => $slot->room_id,
            ])
            ->all();

        $selectedProgramIds = $class->distributedStudyPrograms
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->values()
            ->all();

        $selectedSystemIds = $class->distributedLectureSystems
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->values()
            ->all();

        $selectedStudentClassIds = $class->distributedStudentClasses
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->values()
            ->all();

        $hierarchy = $this->getFacultyStudyProgramGroups();
        $selectedProgramIntIds = array_map('intval', $selectedProgramIds);

        $facultyFieldStates = [];
        $allProgramsChecked = $hierarchy['all_program_ids'] !== []
            && count(array_intersect($hierarchy['all_program_ids'], $selectedProgramIntIds)) === count($hierarchy['all_program_ids']);

        foreach ($hierarchy['faculties'] as $facultyGroup) {
            $fid = $facultyGroup['faculty_id'];
            $matchingIds = array_values(array_intersect($facultyGroup['program_ids'], $selectedProgramIntIds));
            $facultyFieldStates['sebaran_prodi_faculty_all_'.$fid] = $facultyGroup['program_ids'] !== []
                && count($matchingIds) === count($facultyGroup['program_ids']);
            $facultyFieldStates['sebaran_prodi_faculty_'.$fid] = array_map('strval', $matchingIds);
        }

        $allSystemIds = array_keys($this->getLectureSystemOptions());
        $allSystemsChecked = $allSystemIds !== []
            && count(array_intersect($allSystemIds, array_map('intval', $selectedSystemIds))) === count($allSystemIds);

        $allStudentClassIds = array_keys($this->getStudentClassOptions());
        $allStudentClassesChecked = $allStudentClassIds !== []
            && count(array_intersect($allStudentClassIds, array_map('intval', $selectedStudentClassIds))) === count($allStudentClassIds);

        return array_merge([
            'primary_employee_id' => $primaryEmployeeId,
            'team_lecturers' => $teamLecturers !== [] ? $teamLecturers : [['employee_id' => null, 'sks_load' => null]],
            'weekly_schedules' => $weeklySchedules,
            'sebaran_prodi_all' => $allProgramsChecked,
            'sebaran_sistem_all' => $allSystemsChecked,
            'distributed_lecture_system_ids' => $selectedSystemIds,
            'sebaran_kelas_all' => $allStudentClassesChecked,
            'distributed_student_class_ids' => $selectedStudentClassIds,
        ], $facultyFieldStates);
    }

    /**
     * Collect all selected Sebaran Program Studi IDs from the per-faculty checkbox lists
     * in Filament form state.
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    public function collectDistributedStudyProgramIdsFromForm(array $data): array
    {
        $ids = [];

        foreach ($data as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if ($key === 'distributed_study_program_ids' && is_array($value)) {
                $ids = array_merge($ids, $value);
            }

            if (preg_match('/^sebaran_prodi_faculty_\d+$/', $key) === 1 && is_array($value)) {
                $ids = array_merge($ids, $value);
            }
        }

        return $this->normalizeIdList($ids);
    }

    /**
     * Build pre-computed, logic-free view data for the ViewLectureClass detail tabs.
     *
     * @return array{
     *     teaching_method_label: string,
     *     lecturers: list<array{employee_id: int, label: string}>,
     *     is_biweekly_schedule: bool,
     *     schedules: list<array{
     *         number: int,
     *         day: string,
     *         start_time: string,
     *         end_time: string,
     *         meeting_type: string,
     *         learning_method: string,
     *         room: string
     *     }>,
     *     distributed_study_program_groups: list<array{faculty_name: string, programs: list<string>}>,
     *     distributed_lecture_systems: list<string>,
     *     distributed_student_classes: list<string>
     * }
     */
    public function buildReadOnlyDetailViewData(LectureClass $class): array
    {
        $class->loadMissing([
            'lecturers.employee',
            'weeklySchedules.meetingType',
            'weeklySchedules.room',
            'distributedStudyPrograms.faculty',
            'distributedLectureSystems',
            'distributedStudentClasses',
        ]);

        $lecturers = [];

        foreach ($class->lecturers as $assignment) {
            if (! $assignment->employee instanceof Employee) {
                continue;
            }

            $lecturers[] = [
                'employee_id' => (int) $assignment->employee_id,
                'label' => $this->formatEmployeeLabel($assignment->employee),
            ];
        }

        $days = self::dayOptions();
        $methods = self::learningMethodOptions();
        $schedules = [];
        $index = 1;

        foreach ($class->weeklySchedules as $slot) {
            $schedules[] = [
                'number' => $index++,
                'day' => $days[(int) $slot->day_of_week] ?? (string) $slot->day_of_week,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
                'meeting_type' => $slot->meetingType instanceof RefMeetingType ? (string) $slot->meetingType->name : '-',
                'learning_method' => $methods[(string) $slot->learning_method] ?? (string) $slot->learning_method,
                'room' => $slot->room instanceof RefClassroom
                    ? sprintf('%s - %s', $slot->room->code, $slot->room->name)
                    : '-',
            ];
        }

        $groupedPrograms = [];

        foreach ($class->distributedStudyPrograms->sortBy('code') as $program) {
            if (! $program instanceof StudyProgram) {
                continue;
            }

            $facultyName = (string) ($program->faculty?->name ?? __('academic.class_data.lecture_classes.labels.other_faculty'));
            $groupedPrograms[$facultyName][] = $program->formatted_name;
        }

        $distributedStudyProgramGroups = [];

        foreach ($groupedPrograms as $facultyName => $programLabels) {
            $distributedStudyProgramGroups[] = [
                'faculty_name' => $facultyName,
                'programs' => array_values($programLabels),
            ];
        }

        $distributedLectureSystems = $class->distributedLectureSystems
            ->sortBy('name')
            ->pluck('name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->values()
            ->all();

        $distributedStudentClasses = $class->distributedStudentClasses
            ->sortBy('code')
            ->pluck('name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->values()
            ->all();

        return [
            'teaching_method_label' => $class->teaching_method_label,
            'lecturers' => $lecturers,
            'is_biweekly_schedule' => (bool) $class->is_biweekly_schedule,
            'schedules' => $schedules,
            'distributed_study_program_groups' => $distributedStudyProgramGroups,
            'distributed_lecture_systems' => $distributedLectureSystems,
            'distributed_student_classes' => $distributedStudentClasses,
        ];
    }

    /**
     * Build full master checklist view data for all three Sebaran tabs in ViewLectureClass
     * (comparing all active master records against the class's selected distribution pivots
     * so Blade templates remain 100% logic-free).
     *
     * @return array{
     *     study_programs: array{
     *         university_name: string,
     *         university_all_selected: bool,
     *         faculties: list<array{
     *             name: string,
     *             all_selected: bool,
     *             programs: list<array{label: string, selected: bool}>
     *         }>
     *     },
     *     lecture_systems: array{
     *         all_label: string,
     *         all_selected: bool,
     *         items: list<array{name: string, selected: bool}>
     *     },
     *     student_classes: array{
     *         all_label: string,
     *         all_selected: bool,
     *         items: list<array{name: string, selected: bool}>
     *     }
     * }
     */
    public function buildDistributionViewData(LectureClass $class): array
    {
        $class->loadMissing([
            'distributedStudyPrograms',
            'distributedLectureSystems',
            'distributedStudentClasses',
        ]);

        // 1. Sebaran Program Studi (University -> Active Faculties -> Active Study Programs)
        $unitOptions = $this->studyProgramSettingService->buildUnitFilterOptions();
        $universityName = (string) (reset($unitOptions) ?: config('app.name', 'Universitas'));

        $selectedProgramMap = array_flip(
            $class->distributedStudyPrograms
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
        );

        $activeFaculties = Faculty::query()
            ->when(Schema::hasColumn('ref_faculties', 'is_active'), static fn (Builder $query): Builder => $query->where('is_active', true))
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->when(Schema::hasColumn('ref_study_programs', 'is_active'), static fn ($sub) => $sub->where('is_active', true))
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        $facultyItems = [];
        $totalPrograms = 0;
        $totalSelectedPrograms = 0;

        foreach ($activeFaculties as $faculty) {
            $programItems = [];
            $facultySelectedCount = 0;

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $isSelected = array_key_exists((int) $program->getKey(), $selectedProgramMap);
                $totalPrograms++;

                if ($isSelected) {
                    $facultySelectedCount++;
                    $totalSelectedPrograms++;
                }

                $programItems[] = [
                    'label' => $program->formatted_name,
                    'selected' => $isSelected,
                ];
            }

            if ($programItems === []) {
                continue;
            }

            $facultyItems[] = [
                'name' => (string) $faculty->name,
                'all_selected' => $facultySelectedCount === count($programItems),
                'programs' => $programItems,
            ];
        }

        // 2. Sebaran Sistem Kuliah (All active RefLearningSystem ordered by name)
        $selectedSystemMap = array_flip(
            $class->distributedLectureSystems
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
        );

        $systemItems = [];
        $selectedSystemCount = 0;

        foreach ($this->getLectureSystemOptions() as $systemId => $systemName) {
            $isSelected = array_key_exists((int) $systemId, $selectedSystemMap);

            if ($isSelected) {
                $selectedSystemCount++;
            }

            $systemItems[] = [
                'name' => (string) $systemName,
                'selected' => $isSelected,
            ];
        }

        // 3. Sebaran Kelas Mahasiswa (All active RefClassSection ordered by name)
        $selectedStudentClassMap = array_flip(
            $class->distributedStudentClasses
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
        );

        $studentClassOptions = Schema::hasTable('ref_class_sections')
            ? RefClassSection::query()
                ->when(Schema::hasColumn('ref_class_sections', 'is_active'), static fn (Builder $query): Builder => $query->where('is_active', true))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all()
            : [];

        $studentClassItems = [];
        $selectedStudentClassCount = 0;

        foreach ($studentClassOptions as $classSectionId => $classSectionName) {
            $isSelected = array_key_exists((int) $classSectionId, $selectedStudentClassMap);

            if ($isSelected) {
                $selectedStudentClassCount++;
            }

            $studentClassItems[] = [
                'name' => (string) $classSectionName,
                'selected' => $isSelected,
            ];
        }

        return [
            'study_programs' => [
                'university_name' => $universityName,
                'university_all_selected' => $totalPrograms > 0 && $totalSelectedPrograms === $totalPrograms,
                'faculties' => $facultyItems,
            ],
            'lecture_systems' => [
                'all_label' => __('academic.class_data.lecture_classes.fields.all_lecture_systems'),
                'all_selected' => $systemItems !== [] && $selectedSystemCount === count($systemItems),
                'items' => $systemItems,
            ],
            'student_classes' => [
                'all_label' => __('academic.class_data.lecture_classes.fields.all_student_classes'),
                'all_selected' => $studentClassItems !== [] && $selectedStudentClassCount === count($studentClassItems),
                'items' => $studentClassItems,
            ],
        ];
    }

    /**
     * Normalize an array of numeric IDs into a unique sorted list of positive integers.
     *
     * @param  mixed  $rawIds
     * @return list<int>
     */
    private function normalizeIdList(mixed $rawIds): array
    {
        if (! is_array($rawIds)) {
            return [];
        }

        $normalized = [];

        foreach ($rawIds as $value) {
            if (is_numeric($value) && (int) $value > 0) {
                $normalized[] = (int) $value;
            }
        }

        $unique = array_values(array_unique($normalized));
        sort($unique, SORT_NUMERIC);

        return $unique;
    }
}
