<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmClassSchedule;
use App\Models\Academic\KmStudent;
use App\Models\Academic\KmStudentSemesterHistory;
use App\Models\Academic\LectureClass;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCity;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefCountry;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefDistrict;
use App\Models\Reference\RefProvince;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Core business service for SIM Akademik > Kampus Berdampak:
 * - Reference option providers & cascading region lookups
 * - Transactional class + 4-slot weekly schedule persistence
 * - Student class enrollment with capacity/duplicate guards
 * - Grade entry, scale resolution, lock/unlock & automatic IPS/IPK recalculation
 * - 6-sheet Excel template generator & safe bulk student importer
 */
class KampusBerdampakService
{
    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly CurriculumGradeScaleService $gradeScaleService,
    ) {}

    /**
     * Exact 23 headers for worksheet 1 ("Format Isian") of template_import_mahasiswa_merdeka.xlsx.
     *
     * @return list<string>
     */
    public static function studentImportHeaders(): array
    {
        return [
            'NIM',
            'Nama Mahasiswa',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Kode Agama',
            'Nama Ibu Kandung',
            'Kode Periode Masuk',
            'Kode Program Studi Tujuan',
            'Perguruan Tinggi Asal',
            'Program Studi Asal',
            'Asal Mahasiswa',
            'Kode Negara',
            'NIK',
            'Nomor Paspor',
            'NISN',
            'Email',
            'No. HP',
            'Kode Provinsi',
            'Kota',
            'Kecamatan',
            'Desa / Kelurahan',
            'Dusun',
        ];
    }

    /**
     * Student status select options.
     *
     * @return array<string, string>
     */
    public static function studentStatusOptions(): array
    {
        return [
            KmStudent::STATUS_ACTIVE => __('kampus_berdampak.student_statuses.active'),
            KmStudent::STATUS_COMPLETED => __('kampus_berdampak.student_statuses.completed'),
            KmStudent::STATUS_WITHDRAWN => __('kampus_berdampak.student_statuses.withdrawn'),
            KmStudent::STATUS_INACTIVE => __('kampus_berdampak.student_statuses.inactive'),
        ];
    }

    /**
     * Origin type select options (Dalam Negeri / Luar Negeri).
     *
     * @return array<string, string>
     */
    public static function originTypeOptions(): array
    {
        return [
            KmStudent::ORIGIN_DOMESTIC => __('kampus_berdampak.origin_types.domestic'),
            KmStudent::ORIGIN_INTERNATIONAL => __('kampus_berdampak.origin_types.international'),
        ];
    }

    /**
     * Gender select options.
     *
     * @return array<string, string>
     */
    public static function genderOptions(): array
    {
        return [
            'L' => __('kampus_berdampak.genders.L'),
            'P' => __('kampus_berdampak.genders.P'),
        ];
    }

    /**
     * Religion select options keyed by code (1 Islam..7 Lain-lain), reusing ref_religions when populated.
     *
     * @return array<string, string>
     */
    public static function religionOptions(): array
    {
        if (Schema::hasTable('ref_religions')) {
            $rows = Religion::query()
                ->where('is_active', true)
                ->orderBy('feeder_code')
                ->orderBy('id')
                ->get(['code', 'feeder_code', 'name']);

            $options = [];
            foreach ($rows as $row) {
                $code = trim((string) ($row->feeder_code ?: $row->code));
                if ($code !== '') {
                    $options[$code] = (string) $row->name;
                }
            }

            if ($options !== []) {
                return $options;
            }
        }

        return [
            '1' => __('kampus_berdampak.religions.1'),
            '2' => __('kampus_berdampak.religions.2'),
            '3' => __('kampus_berdampak.religions.3'),
            '4' => __('kampus_berdampak.religions.4'),
            '5' => __('kampus_berdampak.religions.5'),
            '6' => __('kampus_berdampak.religions.6'),
            '7' => __('kampus_berdampak.religions.7'),
        ];
    }

    /**
     * Day-of-week select options (1=Senin..7=Minggu).
     *
     * @return array<int, string>
     */
    public static function dayOptions(): array
    {
        return [
            1 => __('kampus_berdampak.days.1'),
            2 => __('kampus_berdampak.days.2'),
            3 => __('kampus_berdampak.days.3'),
            4 => __('kampus_berdampak.days.4'),
            5 => __('kampus_berdampak.days.5'),
            6 => __('kampus_berdampak.days.6'),
            7 => __('kampus_berdampak.days.7'),
        ];
    }

    /**
     * Meeting type select options.
     *
     * @return array<string, string>
     */
    public static function meetingTypeOptions(): array
    {
        return [
            KmClassSchedule::MEETING_KULIAH => __('kampus_berdampak.meeting_types.kuliah'),
            KmClassSchedule::MEETING_PRAKTIKUM => __('kampus_berdampak.meeting_types.praktikum'),
            KmClassSchedule::MEETING_RESPONSI => __('kampus_berdampak.meeting_types.responsi'),
            KmClassSchedule::MEETING_SEMINAR => __('kampus_berdampak.meeting_types.seminar'),
        ];
    }

    /**
     * Learning method select options.
     *
     * @return array<string, string>
     */
    public static function learningMethodOptions(): array
    {
        return [
            KmClassSchedule::METHOD_OFFLINE => __('kampus_berdampak.learning_methods.offline'),
            KmClassSchedule::METHOD_ONLINE => __('kampus_berdampak.learning_methods.online'),
            KmClassSchedule::METHOD_HYBRID => __('kampus_berdampak.learning_methods.hybrid'),
        ];
    }

    /**
     * Selectable academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve currently active academic period (or latest period fallback).
     */
    public function getActiveAcademicPeriod(): ?AcademicPeriod
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return null;
        }

        return AcademicPeriod::query()->where('is_active', true)->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();
    }

    /**
     * Resolve formatted active academic period label for filter helper text.
     */
    public function getActiveAcademicPeriodLabel(): string
    {
        $period = $this->getActiveAcademicPeriod();

        return $period instanceof AcademicPeriod ? (string) ($period->name ?: $period->code) : '-';
    }

    /**
     * Study program select options.
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return [];
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get(['id', 'degree_level', 'name'])
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => $program->formatted_name,
            ])
            ->all();
    }

    /**
     * Country options keyed by ISO code (e.g., IDN => Indonesia).
     *
     * @return array<string, string>
     */
    public function getCountryOptions(): array
    {
        if (! Schema::hasTable('ref_countries')) {
            return ['IDN' => 'Indonesia'];
        }

        $options = RefCountry::query()
            ->orderBy('name')
            ->pluck('name', 'code')
            ->mapWithKeys(static fn (mixed $name, mixed $code): array => [
                strtoupper(trim((string) $code)) => (string) $name,
            ])
            ->all();

        return $options !== [] ? $options : ['IDN' => 'Indonesia'];
    }

    /**
     * Province options keyed by code from ref_provinces.
     *
     * @return array<string, string>
     */
    public function getProvinceOptions(): array
    {
        if (! Schema::hasTable('ref_provinces')) {
            return [];
        }

        return RefProvince::query()
            ->orderBy('name')
            ->pluck('name', 'code')
            ->mapWithKeys(static fn (mixed $name, mixed $code): array => [
                trim((string) $code) => (string) $name,
            ])
            ->all();
    }

    /**
     * Cascading city options keyed by code from ref_cities for the selected province code.
     *
     * @return array<string, string>
     */
    public function getCityOptions(?string $provinceCode): array
    {
        $code = trim((string) ($provinceCode ?? ''));
        if ($code === '' || ! Schema::hasTable('ref_provinces') || ! Schema::hasTable('ref_cities')) {
            return [];
        }

        $provinceId = RefProvince::query()->where('code', $code)->value('id');
        if ($provinceId === null) {
            return [];
        }

        return RefCity::query()
            ->where('ref_province_id', (int) $provinceId)
            ->orderBy('name')
            ->pluck('name', 'code')
            ->mapWithKeys(static fn (mixed $name, mixed $cityCode): array => [
                trim((string) $cityCode) => (string) $name,
            ])
            ->all();
    }

    /**
     * Cascading district options keyed by code from ref_districts for the selected city code.
     *
     * @return array<string, string>
     */
    public function getDistrictOptions(?string $cityCode): array
    {
        $code = trim((string) ($cityCode ?? ''));
        if ($code === '' || ! Schema::hasTable('ref_cities') || ! Schema::hasTable('ref_districts')) {
            return [];
        }

        $cityId = RefCity::query()->where('code', $code)->value('id');
        if ($cityId === null) {
            return [];
        }

        return RefDistrict::query()
            ->where('ref_city_id', (int) $cityId)
            ->orderBy('name')
            ->pluck('name', 'code')
            ->mapWithKeys(static fn (mixed $name, mixed $districtCode): array => [
                trim((string) $districtCode) => (string) $name,
            ])
            ->all();
    }

    /**
     * Enrich student form data with denormalized province_name, city_name, and district_name.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function enrichStudentRegionNames(array $data): array
    {
        if (filled($data['province_code'] ?? null) && Schema::hasTable('ref_provinces')) {
            $data['province_name'] = RefProvince::query()
                ->where('code', trim((string) $data['province_code']))
                ->value('name') ?? ($data['province_name'] ?? null);
        }

        if (filled($data['city_code'] ?? null) && Schema::hasTable('ref_cities')) {
            $data['city_name'] = RefCity::query()
                ->where('code', trim((string) $data['city_code']))
                ->value('name') ?? ($data['city_name'] ?? null);
        }

        if (filled($data['district_code'] ?? null) && Schema::hasTable('ref_districts')) {
            $data['district_name'] = RefDistrict::query()
                ->where('code', trim((string) $data['district_code']))
                ->value('name') ?? ($data['district_name'] ?? null);
        }

        return $data;
    }

    /**
     * Curriculum year select options.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = [];

        if (Schema::hasTable('ref_curriculum_years')) {
            $years = RefCurriculumYear::query()
                ->orderByDesc('year')
                ->pluck('year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();
        }

        if ($years === [] && Schema::hasTable('academic_courses')) {
            $years = Course::query()
                ->withoutUnitScope()
                ->distinct()
                ->orderByDesc('curriculum_year')
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();
        }

        if ($years === []) {
            $years = ['2026', '2025', '2024'];
        }

        $options = [];
        foreach (array_values(array_unique($years)) as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Course select options optionally scoped by study program and curriculum year.
     *
     * @return array<int, string>
     */
    public function getCourseOptions(?int $studyProgramId = null, ?string $curriculumYear = null): array
    {
        if (! Schema::hasTable('academic_courses')) {
            return [];
        }

        return Course::query()
            ->withoutUnitScope()
            ->when($studyProgramId !== null && $studyProgramId > 0, static fn ($q) => $q->where('study_program_id', $studyProgramId))
            ->when(filled($curriculumYear), static fn ($q) => $q->where('curriculum_year', trim((string) $curriculumYear)))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'credits', 'total_credits'])
            ->mapWithKeys(static function (Course $course): array {
                $sks = Course::formatDecimalNumber($course->credits ?: $course->total_credits);

                return [(int) $course->getKey() => sprintf('%s - %s (%s SKS)', (string) $course->code, (string) $course->name, $sks)];
            })
            ->all();
    }

    /**
     * Classroom select options from ref_classrooms.
     *
     * @return array<int, string>
     */
    public function getClassroomOptions(): array
    {
        if (! Schema::hasTable('ref_classrooms')) {
            return [];
        }

        return RefClassroom::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(static fn (RefClassroom $room): array => [
                (int) $room->getKey() => sprintf('%s - %s', (string) $room->code, (string) $room->name),
            ])
            ->all();
    }

    /**
     * Employee/lecturer select options from academic_lecturers.
     *
     * @return array<int, string>
     */
    public function getEmployeeOptions(): array
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return [];
        }

        return Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'nip', 'nidn', 'full_name', 'front_title', 'back_title'])
            ->mapWithKeys(static function (Employee $emp): array {
                $idNum = trim((string) ($emp->nip ?: $emp->nidn ?: ''));
                $label = $idNum !== '' ? sprintf('%s - %s', $idNum, $emp->full_name_with_titles) : $emp->full_name_with_titles;

                return [(int) $emp->getKey() => $label];
            })
            ->all();
    }

    /**
     * Optional regular lecture class options matching period/course.
     *
     * @return array<int, string>
     */
    public function getRegularLectureClassOptions(?int $periodId = null, ?int $courseId = null): array
    {
        if (! Schema::hasTable('lecture_classes')) {
            return [];
        }

        return LectureClass::query()
            ->withoutUnitScope()
            ->with('course:id,code,name')
            ->when($periodId !== null && $periodId > 0, static fn ($q) => $q->where('ref_academic_period_id', $periodId))
            ->when($courseId !== null && $courseId > 0, static fn ($q) => $q->where('course_id', $courseId))
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'course_id', 'name'])
            ->mapWithKeys(static fn (LectureClass $cls): array => [
                (int) $cls->getKey() => sprintf(
                    '%s - %s (%s)',
                    (string) ($cls->course?->code ?? '-'),
                    (string) ($cls->course?->name ?? '-'),
                    (string) $cls->name,
                ),
            ])
            ->all();
    }

    /**
     * Persist a KmClass together with its 1..4 weekly schedule slots atomically.
     *
     * @param  array<string, mixed>  $classData
     * @param  array<int|string, array<string, mixed>>  $schedulesBySlot
     */
    public function saveClassWithSchedules(array $classData, array $schedulesBySlot, ?KmClass $class = null): KmClass
    {
        return DB::transaction(function () use ($classData, $schedulesBySlot, $class): KmClass {
            $payload = [
                'ref_academic_period_id' => (int) $classData['ref_academic_period_id'],
                'study_program_id' => (int) $classData['study_program_id'],
                'curriculum_year' => trim((string) ($classData['curriculum_year'] ?? '2026')),
                'course_id' => (int) $classData['course_id'],
                'name' => trim((string) $classData['name']),
                'capacity' => max(1, (int) ($classData['capacity'] ?? 30)),
                'meeting_count' => max(1, (int) ($classData['meeting_count'] ?? 16)),
                'registration_close_date' => $classData['registration_close_date'],
                'start_date' => $classData['start_date'] ?? null,
                'end_date' => $classData['end_date'] ?? null,
                'regular_lecture_class_id' => filled($classData['regular_lecture_class_id'] ?? null)
                    ? (int) $classData['regular_lecture_class_id']
                    : null,
            ];

            if ($class instanceof KmClass && $class->exists) {
                $class->fill($payload)->save();
            } else {
                $class = KmClass::query()->create($payload);
            }

            $roomNames = Schema::hasTable('ref_classrooms')
                ? RefClassroom::query()->pluck('name', 'id')->all()
                : [];

            for ($slot = 1; $slot <= 4; $slot++) {
                $raw = $schedulesBySlot[$slot] ?? $schedulesBySlot[(string) $slot] ?? null;

                if (! is_array($raw)) {
                    KmClassSchedule::query()
                        ->where('km_class_id', $class->getKey())
                        ->where('slot_number', $slot)
                        ->delete();

                    continue;
                }

                $dayOfWeek = filled($raw['day_of_week'] ?? null) ? (int) $raw['day_of_week'] : null;
                $startTime = $this->normalizeTimeString($raw['start_time'] ?? null);
                $endTime = $this->normalizeTimeString($raw['end_time'] ?? null);
                $meetingType = filled($raw['meeting_type'] ?? null) ? trim((string) $raw['meeting_type']) : null;
                $learningMethod = filled($raw['learning_method'] ?? null) ? trim((string) $raw['learning_method']) : null;
                $roomId = filled($raw['room_id'] ?? null) ? (int) $raw['room_id'] : null;
                $roomName = filled($raw['room_name'] ?? null)
                    ? trim((string) $raw['room_name'])
                    : ($roomId !== null && isset($roomNames[$roomId]) ? (string) $roomNames[$roomId] : null);

                $isEmptySlot = $dayOfWeek === null
                    && $startTime === null
                    && $endTime === null
                    && $meetingType === null
                    && $learningMethod === null
                    && $roomId === null
                    && $roomName === null;

                if ($isEmptySlot) {
                    KmClassSchedule::query()
                        ->where('km_class_id', $class->getKey())
                        ->where('slot_number', $slot)
                        ->delete();

                    continue;
                }

                KmClassSchedule::query()->updateOrCreate(
                    [
                        'km_class_id' => $class->getKey(),
                        'slot_number' => $slot,
                    ],
                    [
                        'day_of_week' => $dayOfWeek,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'meeting_type' => $meetingType,
                        'learning_method' => $learningMethod,
                        'room_id' => $roomId,
                        'room_name' => $roomName,
                    ],
                );
            }

            return $class->fresh(['schedules', 'course', 'studyProgram', 'academicPeriod']);
        });
    }

    /**
     * Enroll a Kampus Berdampak student into a Kampus Berdampak class with duplicate and capacity checks,
     * then immediately recalculate the student's semester history.
     */
    public function enrollStudentInClass(KmStudent $student, KmClass $class): KmClassEnrollment
    {
        return DB::transaction(function () use ($student, $class): KmClassEnrollment {
            $exists = KmClassEnrollment::query()
                ->where('km_class_id', $class->getKey())
                ->where('km_student_id', $student->getKey())
                ->exists();

            if ($exists) {
                throw new InvalidArgumentException(__('kampus_berdampak.validation.already_enrolled'));
            }

            $enrolledCount = KmClassEnrollment::query()
                ->where('km_class_id', $class->getKey())
                ->count();

            if ($class->capacity > 0 && $enrolledCount >= $class->capacity) {
                throw new InvalidArgumentException(__('kampus_berdampak.validation.class_full', [
                    'enrolled' => $enrolledCount,
                    'capacity' => $class->capacity,
                ]));
            }

            $enrollment = KmClassEnrollment::query()->create([
                'km_class_id' => $class->getKey(),
                'km_student_id' => $student->getKey(),
            ]);

            $this->recalculateStudentSemesterHistory($student, (int) $class->ref_academic_period_id);

            return $enrollment;
        });
    }

    /**
     * Remove a student enrollment and recalculate the student's semester history.
     */
    public function unenrollStudent(KmClassEnrollment $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            $enrollment->loadMissing(['kmStudent', 'kmClass']);
            $student = $enrollment->kmStudent;
            $periodId = (int) ($enrollment->kmClass?->ref_academic_period_id ?? 0);

            $enrollment->delete();

            if ($student instanceof KmStudent && $periodId > 0) {
                $this->recalculateStudentSemesterHistory($student, $periodId);
            }
        });
    }

    /**
     * Resolve letter_grade, grade_point, and is_passed (>= 2.00 / C) for a numeric score
     * using the curriculum grading scale or institutional default scale.
     *
     * @return array{letter_grade: string, grade_point: float, is_passed: bool}
     */
    public function resolveGradeForScore(float $score, ?KmClass $class = null): array
    {
        $clamped = round(max(0.0, min(100.0, $score)), 2);

        $scales = $class instanceof KmClass
            ? $this->gradeScaleService->resolveScalesForTuple(
                studyProgramId: (int) $class->study_program_id,
                curriculumYear: (string) $class->curriculum_year,
                periodId: (int) $class->ref_academic_period_id,
            )['items']
            : $this->gradeScaleService->getUniversityDefaultScales();

        usort($scales, static fn (array $a, array $b): int => ((float) $b['min_score']) <=> ((float) $a['min_score']));

        foreach ($scales as $item) {
            if ($clamped >= (float) $item['min_score'] && $clamped <= (float) $item['max_score']) {
                $point = round((float) $item['grade_point'], 2);

                return [
                    'letter_grade' => (string) $item['grade'],
                    'grade_point' => $point,
                    'is_passed' => $point >= 2.00,
                ];
            }
        }

        // Fallback if score falls between rounding boundaries (e.g. 79.995)
        foreach ($scales as $item) {
            if ($clamped >= (float) $item['min_score']) {
                $point = round((float) $item['grade_point'], 2);

                return [
                    'letter_grade' => (string) $item['grade'],
                    'grade_point' => $point,
                    'is_passed' => $point >= 2.00,
                ];
            }
        }

        return [
            'letter_grade' => 'E',
            'grade_point' => 0.00,
            'is_passed' => false,
        ];
    }

    /**
     * Save numeric scores for class enrollments, resolve letter/point/pass status,
     * and recalculate semester histories for all affected students atomically.
     *
     * @param  array<int|string, mixed>  $scoresByEnrollmentId
     */
    public function saveClassGrades(KmClass $class, array $scoresByEnrollmentId): int
    {
        $class->refresh();

        if ($class->is_grades_locked) {
            throw new InvalidArgumentException(__('kampus_berdampak.validation.grades_locked'));
        }

        return DB::transaction(function () use ($class, $scoresByEnrollmentId): int {
            $enrollments = KmClassEnrollment::query()
                ->with('kmStudent')
                ->where('km_class_id', $class->getKey())
                ->get()
                ->keyBy('id');

            $updatedCount = 0;
            $affectedStudents = [];

            foreach ($scoresByEnrollmentId as $enrollmentId => $rawScore) {
                $enrollment = $enrollments->get((int) $enrollmentId);
                if (! $enrollment instanceof KmClassEnrollment) {
                    continue;
                }

                $trimmed = is_string($rawScore) ? trim(str_replace(',', '.', $rawScore)) : $rawScore;

                if ($trimmed === null || $trimmed === '') {
                    $enrollment->forceFill([
                        'numeric_score' => null,
                        'letter_grade' => null,
                        'grade_point' => null,
                        'is_passed' => null,
                    ])->save();

                    $updatedCount++;
                    if ($enrollment->kmStudent instanceof KmStudent) {
                        $affectedStudents[$enrollment->kmStudent->getKey()] = $enrollment->kmStudent;
                    }

                    continue;
                }

                if (! is_numeric($trimmed)) {
                    throw new InvalidArgumentException(__('kampus_berdampak.validation.score_out_of_range'));
                }

                $numericScore = round((float) $trimmed, 2);
                if ($numericScore < 0.0 || $numericScore > 100.0) {
                    throw new InvalidArgumentException(__('kampus_berdampak.validation.score_out_of_range'));
                }

                $resolved = $this->resolveGradeForScore($numericScore, $class);

                $enrollment->forceFill([
                    'numeric_score' => $numericScore,
                    'letter_grade' => $resolved['letter_grade'],
                    'grade_point' => $resolved['grade_point'],
                    'is_passed' => $resolved['is_passed'],
                ])->save();

                $updatedCount++;
                if ($enrollment->kmStudent instanceof KmStudent) {
                    $affectedStudents[$enrollment->kmStudent->getKey()] = $enrollment->kmStudent;
                }
            }

            foreach ($affectedStudents as $student) {
                $this->recalculateStudentSemesterHistory($student, (int) $class->ref_academic_period_id);
            }

            return $updatedCount;
        });
    }

    /**
     * Lock or unlock grades on a Kampus Berdampak class.
     */
    public function toggleClassGradeLock(KmClass $class, bool $lock, ?int $userId): KmClass
    {
        return DB::transaction(static function () use ($class, $lock, $userId): KmClass {
            $class->forceFill([
                'is_grades_locked' => $lock,
                'grades_locked_at' => $lock ? now() : null,
                'grades_locked_by' => $lock ? $userId : null,
            ])->save();

            return $class->fresh();
        });
    }

    /**
     * Recalculate and upsert a student's KmStudentSemesterHistory (semester_credits, ips, total_credits, ipk)
     * for the target period, and cascade cumulative totals to any chronologically later periods.
     */
    public function recalculateStudentSemesterHistory(KmStudent $student, int $academicPeriodId): KmStudentSemesterHistory
    {
        return DB::transaction(function () use ($student, $academicPeriodId): KmStudentSemesterHistory {
            $allEnrollments = KmClassEnrollment::query()
                ->with(['kmClass.course', 'kmClass.academicPeriod'])
                ->where('km_student_id', $student->getKey())
                ->get();

            $periodIds = $allEnrollments
                ->toBase()
                ->map(static fn (KmClassEnrollment $e): int => (int) ($e->kmClass?->ref_academic_period_id ?? 0))
                ->filter(static fn (int $id): bool => $id > 0)
                ->push($academicPeriodId)
                ->merge(
                    KmStudentSemesterHistory::query()
                        ->where('km_student_id', $student->getKey())
                        ->pluck('ref_academic_period_id')
                        ->map(static fn (mixed $id): int => (int) $id),
                )
                ->unique()
                ->values()
                ->all();

            $periodsById = AcademicPeriod::query()
                ->whereIn('id', $periodIds)
                ->orderBy('code')
                ->get(['id', 'code'])
                ->keyBy('id');

            $orderedPeriodIds = $periodsById->keys()->map(static fn (mixed $id): int => (int) $id)->all();
            if (! in_array($academicPeriodId, $orderedPeriodIds, true)) {
                $orderedPeriodIds[] = $academicPeriodId;
            }

            $cumulativeCredits = 0;
            $cumulativeGradedCredits = 0;
            $cumulativeWeightedPoints = 0.0;
            $targetHistory = null;

            foreach ($orderedPeriodIds as $pid) {
                $periodEnrollments = $allEnrollments->filter(
                    static fn (KmClassEnrollment $e): bool => (int) ($e->kmClass?->ref_academic_period_id ?? 0) === $pid,
                );

                $semesterCredits = 0;
                $semesterGradedCredits = 0;
                $semesterWeightedPoints = 0.0;

                foreach ($periodEnrollments as $enrollment) {
                    $credits = (int) ($enrollment->kmClass?->effective_credits ?? 0);
                    $semesterCredits += $credits;

                    if ($enrollment->grade_point !== null && $credits > 0) {
                        $semesterGradedCredits += $credits;
                        $semesterWeightedPoints += ((float) $enrollment->grade_point * $credits);
                    }
                }

                $ips = $semesterGradedCredits > 0
                    ? round($semesterWeightedPoints / $semesterGradedCredits, 2)
                    : 0.00;

                $cumulativeCredits += $semesterCredits;
                $cumulativeGradedCredits += $semesterGradedCredits;
                $cumulativeWeightedPoints += $semesterWeightedPoints;

                $ipk = $cumulativeGradedCredits > 0
                    ? round($cumulativeWeightedPoints / $cumulativeGradedCredits, 2)
                    : 0.00;

                $existingStatus = KmStudentSemesterHistory::query()
                    ->where('km_student_id', $student->getKey())
                    ->where('ref_academic_period_id', $pid)
                    ->value('status');

                $history = KmStudentSemesterHistory::query()->updateOrCreate(
                    [
                        'km_student_id' => $student->getKey(),
                        'ref_academic_period_id' => $pid,
                    ],
                    [
                        'status' => filled($existingStatus) ? (string) $existingStatus : (string) ($student->status ?: KmStudent::STATUS_ACTIVE),
                        'semester_credits' => $semesterCredits,
                        'ips' => $ips,
                        'total_credits' => $cumulativeCredits,
                        'ipk' => $ipk,
                    ],
                );

                if ($pid === $academicPeriodId) {
                    $targetHistory = $history;
                }
            }

            return $targetHistory ?? KmStudentSemesterHistory::query()->firstOrCreate(
                [
                    'km_student_id' => $student->getKey(),
                    'ref_academic_period_id' => $academicPeriodId,
                ],
                [
                    'status' => (string) ($student->status ?: KmStudent::STATUS_ACTIVE),
                    'semester_credits' => 0,
                    'ips' => 0.00,
                    'total_credits' => 0,
                    'ipk' => 0.00,
                ],
            );
        });
    }

    /**
     * Generate the exact 6-sheet Excel import template matching template_import_mahasiswa_merdeka.xlsx:
     * 1. Format Isian (exact 23 headers from 'NIM' to 'Dusun')
     * 2. Daftar Periode
     * 3. Daftar Program Studi
     * 4. Daftar Agama
     * 5. Daftar Negara
     * 6. Daftar Provinsi
     */
    public function buildStudentImportTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Format Isian
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Format Isian');
        $headers = self::studentImportHeaders();
        $this->writeHeaderRow($sheet1, $headers);

        $activePeriod = $this->getActiveAcademicPeriod();
        $samplePeriodCode = $activePeriod instanceof AcademicPeriod ? (string) $activePeriod->code : '20261';
        $sampleProdiCode = Schema::hasTable('ref_study_programs')
            ? (string) (StudyProgram::query()->withoutUnitScope()->orderBy('code')->value('code') ?? 'TI')
            : 'TI';
        $sampleProvinceCode = Schema::hasTable('ref_provinces')
            ? (string) (RefProvince::query()->orderBy('code')->value('code') ?? '32')
            : '32';

        $sampleRow = [
            'KM20269901',
            'Contoh Mahasiswa Merdeka',
            'L',
            'Bandung',
            '15-08-2004',
            '1',
            'Ibu Contoh Merdeka',
            $samplePeriodCode,
            $sampleProdiCode,
            'Universitas Mitra Nusantara',
            'S1 Teknik Informatika',
            'domestic',
            'IDN',
            '3201011508040001',
            '',
            '0041234567',
            'contoh.merdeka@mitra.ac.id',
            '081234567890',
            $sampleProvinceCode,
            'Kota Bandung',
            'Coblong',
            'Dago',
            'Dusun Contoh',
        ];
        $this->writeDataRows($sheet1, [$sampleRow], 2);

        // Sheet 2: Daftar Periode
        $periodSheet = $spreadsheet->createSheet();
        $periodSheet->setTitle('Daftar Periode');
        $this->writeHeaderRow($periodSheet, ['Kode Periode', 'Nama Periode']);
        $periodRows = Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->orderByDesc('code')->get(['code', 'name'])
                ->map(static fn (AcademicPeriod $p): array => [(string) $p->code, (string) $p->name])->all()
            : [];
        $this->writeDataRows($periodSheet, $periodRows, 2);

        // Sheet 3: Daftar Program Studi
        $prodiSheet = $spreadsheet->createSheet();
        $prodiSheet->setTitle('Daftar Program Studi');
        $this->writeHeaderRow($prodiSheet, ['Kode Program Studi', 'Nama Program Studi']);
        $prodiRows = Schema::hasTable('ref_study_programs')
            ? StudyProgram::query()->withoutUnitScope()->orderBy('code')->get(['code', 'degree_level', 'name'])
                ->map(static fn (StudyProgram $sp): array => [(string) $sp->code, $sp->formatted_name])->all()
            : [];
        $this->writeDataRows($prodiSheet, $prodiRows, 2);

        // Sheet 4: Daftar Agama
        $religionSheet = $spreadsheet->createSheet();
        $religionSheet->setTitle('Daftar Agama');
        $this->writeHeaderRow($religionSheet, ['Kode Agama', 'Nama Agama']);
        $religionRows = [];
        foreach (self::religionOptions() as $code => $name) {
            $religionRows[] = [(string) $code, (string) $name];
        }
        $this->writeDataRows($religionSheet, $religionRows, 2);

        // Sheet 5: Daftar Negara
        $countrySheet = $spreadsheet->createSheet();
        $countrySheet->setTitle('Daftar Negara');
        $this->writeHeaderRow($countrySheet, ['Kode Negara', 'Nama Negara']);
        $countryRows = [];
        foreach ($this->getCountryOptions() as $code => $name) {
            $countryRows[] = [(string) $code, (string) $name];
        }
        $this->writeDataRows($countrySheet, $countryRows, 2);

        // Sheet 6: Daftar Provinsi
        $provinceSheet = $spreadsheet->createSheet();
        $provinceSheet->setTitle('Daftar Provinsi');
        $this->writeHeaderRow($provinceSheet, ['Kode Provinsi', 'Nama Provinsi']);
        $provinceRows = [];
        foreach ($this->getProvinceOptions() as $code => $name) {
            $provinceRows[] = [(string) $code, (string) $name];
        }
        $this->writeDataRows($provinceSheet, $provinceRows, 2);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Parse worksheet "Format Isian" from an uploaded .xlsx/.xls file and upsert KmStudent
     * plus initial KmStudentSemesterHistory inside a single DB::transaction.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importStudentsFromExcel(string $absolutePath): array
    {
        $spreadsheet = IOFactory::load($absolutePath);
        $sheet = $spreadsheet->getSheetByName('Format Isian') ?? $spreadsheet->getSheet(0);

        if (! $sheet instanceof Worksheet) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [__('kampus_berdampak.validation.sheet_missing')],
            ];
        }

        $highestRow = $sheet->getHighestDataRow();
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $headerMap = [];
        for ($col = 1; $col <= $highestColIndex; $col++) {
            $label = strtolower(trim((string) $sheet->getCell([$col, 1])->getFormattedValue()));
            if ($label !== '') {
                $headerMap[$label] = $col;
            }
        }

        $periodsByCode = AcademicPeriod::query()
            ->get(['id', 'code', 'name'])
            ->keyBy(static fn (AcademicPeriod $p): string => strtoupper(trim((string) $p->code)));

        $programsByCode = StudyProgram::query()
            ->withoutUnitScope()
            ->get(['id', 'code', 'name'])
            ->keyBy(static fn (StudyProgram $sp): string => strtoupper(trim((string) $sp->code)));

        $provincesByCode = Schema::hasTable('ref_provinces')
            ? RefProvince::query()->get(['id', 'code', 'name'])->keyBy(static fn (RefProvince $p): string => strtoupper(trim((string) $p->code)))
            : collect();

        $citiesByName = Schema::hasTable('ref_cities')
            ? RefCity::query()->get(['id', 'code', 'name'])->keyBy(static fn (RefCity $c): string => strtolower(trim((string) $c->name)))
            : collect();

        $districtsByName = Schema::hasTable('ref_districts')
            ? RefDistrict::query()->get(['id', 'code', 'name'])->keyBy(static fn (RefDistrict $d): string => strtolower(trim((string) $d->name)))
            : collect();

        $imported = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use (
            $sheet,
            $highestRow,
            $headerMap,
            $periodsByCode,
            $programsByCode,
            $provincesByCode,
            $citiesByName,
            $districtsByName,
            &$imported,
            &$skipped,
            &$errors,
        ): void {
            for ($row = 2; $row <= $highestRow; $row++) {
                $nim = $this->readCellByAliases($sheet, $row, $headerMap, ['nim'], 1);
                $name = $this->readCellByAliases($sheet, $row, $headerMap, ['nama mahasiswa', 'nama'], 2);

                if ($nim === '' && $name === '') {
                    continue;
                }

                $genderRaw = strtoupper($this->readCellByAliases($sheet, $row, $headerMap, ['jenis kelamin', 'jenis kelamin (l/p)', 'jk'], 3));
                $gender = str_starts_with($genderRaw, 'P') ? 'P' : 'L';
                $birthPlace = $this->readCellByAliases($sheet, $row, $headerMap, ['tempat lahir'], 4) ?: '-';
                $birthDateCol = $this->resolveColumnIndex($headerMap, ['tanggal lahir', 'tanggal lahir (dd-mm-yyyy)'], 5);
                $birthDate = $this->parseExcelDate($sheet->getCell([$birthDateCol, $row])->getValue()) ?? '2003-01-01';
                $religionCode = $this->readCellByAliases($sheet, $row, $headerMap, ['kode agama', 'agama'], 6) ?: '1';
                $motherName = $this->readCellByAliases($sheet, $row, $headerMap, ['nama ibu kandung', 'nama ibu'], 7) ?: '-';
                $periodCode = strtoupper($this->readCellByAliases($sheet, $row, $headerMap, ['kode periode masuk', 'kode periode', 'periode masuk'], 8));
                $prodiCode = strtoupper($this->readCellByAliases($sheet, $row, $headerMap, ['kode program studi tujuan', 'kode program studi', 'kode prodi'], 9));

                if ($nim === '' || $name === '' || $periodCode === '' || $prodiCode === '') {
                    $skipped++;
                    $errors[] = __('kampus_berdampak.validation.row_missing_required', ['row' => $row]);

                    continue;
                }

                $period = $periodsByCode->get($periodCode);
                if (! $period instanceof AcademicPeriod) {
                    $skipped++;
                    $errors[] = __('kampus_berdampak.validation.row_period_not_found', ['row' => $row, 'code' => $periodCode]);

                    continue;
                }

                $program = $programsByCode->get($prodiCode);
                if (! $program instanceof StudyProgram) {
                    $skipped++;
                    $errors[] = __('kampus_berdampak.validation.row_prodi_not_found', ['row' => $row, 'code' => $prodiCode]);

                    continue;
                }

                $originUni = $this->readCellByAliases($sheet, $row, $headerMap, ['perguruan tinggi asal', 'nama perguruan tinggi asal'], 10) ?: '-';
                $originProdi = $this->readCellByAliases($sheet, $row, $headerMap, ['program studi asal', 'nama program studi asal'], 11) ?: '-';
                $originTypeRaw = strtolower($this->readCellByAliases($sheet, $row, $headerMap, ['asal mahasiswa', 'asal mahasiswa (domestic/international)'], 12));
                $originType = in_array($originTypeRaw, ['international', 'luar negeri', 'wna'], true)
                    ? KmStudent::ORIGIN_INTERNATIONAL
                    : KmStudent::ORIGIN_DOMESTIC;
                $nationalityCode = strtoupper($this->readCellByAliases($sheet, $row, $headerMap, ['kode negara', 'kewarganegaraan'], 13) ?: 'IDN');
                $nik = $this->readCellByAliases($sheet, $row, $headerMap, ['nik', 'nik / no. ktp'], 14) ?: '0000000000000000';
                $passportNumber = $this->readCellByAliases($sheet, $row, $headerMap, ['nomor paspor', 'no. paspor'], 15) ?: null;
                $nisn = $this->readCellByAliases($sheet, $row, $headerMap, ['nisn'], 16) ?: '0000000000';
                $email = $this->readCellByAliases($sheet, $row, $headerMap, ['email'], 17) ?: sprintf('%s@km.siakad.test', strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nim)));
                $phone = $this->readCellByAliases($sheet, $row, $headerMap, ['no. hp', 'no hp', 'telepon'], 18) ?: null;

                $provinceCode = strtoupper($this->readCellByAliases($sheet, $row, $headerMap, ['kode provinsi', 'provinsi'], 19) ?: '32');
                $provinceModel = $provincesByCode->get($provinceCode);
                $provinceName = $provinceModel instanceof RefProvince ? (string) $provinceModel->name : null;

                $cityRaw = $this->readCellByAliases($sheet, $row, $headerMap, ['kota', 'kota / kabupaten'], 20) ?: '-';
                $cityModel = $citiesByName->get(strtolower($cityRaw));
                $cityCode = $cityModel instanceof RefCity ? (string) $cityModel->code : substr($cityRaw, 0, 20);
                $cityName = $cityModel instanceof RefCity ? (string) $cityModel->name : $cityRaw;

                $districtRaw = $this->readCellByAliases($sheet, $row, $headerMap, ['kecamatan'], 21) ?: '-';
                $districtModel = $districtsByName->get(strtolower($districtRaw));
                $districtCode = $districtModel instanceof RefDistrict ? (string) $districtModel->code : substr($districtRaw, 0, 20);
                $districtName = $districtModel instanceof RefDistrict ? (string) $districtModel->name : $districtRaw;

                $village = $this->readCellByAliases($sheet, $row, $headerMap, ['desa / kelurahan', 'desa', 'kelurahan'], 22) ?: '-';
                $hamlet = $this->readCellByAliases($sheet, $row, $headerMap, ['dusun'], 23) ?: null;

                $student = KmStudent::query()
                    ->withoutUnitScope()
                    ->updateOrCreate(
                        [
                            'nim' => $nim,
                            'entry_academic_period_id' => (int) $period->getKey(),
                        ],
                        [
                            'name' => $name,
                            'gender' => $gender,
                            'birth_place' => $birthPlace,
                            'birth_date' => $birthDate,
                            'religion_code' => $religionCode,
                            'mother_name' => $motherName,
                            'target_study_program_id' => (int) $program->getKey(),
                            'origin_university_name' => $originUni,
                            'origin_study_program_name' => $originProdi,
                            'origin_type' => $originType,
                            'nationality_code' => $nationalityCode,
                            'nik' => $nik,
                            'passport_number' => $passportNumber,
                            'nisn' => $nisn,
                            'province_code' => $provinceCode,
                            'province_name' => $provinceName,
                            'city_code' => $cityCode,
                            'city_name' => $cityName,
                            'district_code' => $districtCode,
                            'district_name' => $districtName,
                            'village' => $village,
                            'hamlet' => $hamlet,
                            'phone' => $phone,
                            'email' => $email,
                            'status' => KmStudent::STATUS_ACTIVE,
                        ],
                    );

                $this->recalculateStudentSemesterHistory($student, (int) $period->getKey());
                $imported++;
            }
        });

        $spreadsheet->disconnectWorksheets();

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Build logic-free summary strip payload for KmStudent sub-navigation pages.
     *
     * @return array<string, string>
     */
    public function buildStudentSummaryStrip(KmStudent $student): array
    {
        $student->loadMissing(['entryAcademicPeriod', 'targetStudyProgram']);

        return [
            'nim' => (string) $student->nim,
            'name' => (string) $student->name,
            'origin_university' => (string) $student->origin_university_name,
            'origin_study_program' => (string) $student->origin_study_program_name,
            'entry_period' => (string) ($student->entryAcademicPeriod?->name ?? '-'),
            'target_study_program' => (string) ($student->targetStudyProgram?->formatted_name ?? '-'),
            'status_label' => $student->status_label,
            'status_color' => $student->status_color,
        ];
    }

    /**
     * Build logic-free summary strip payload for KmClass sub-navigation pages.
     *
     * @return array<string, mixed>
     */
    public function buildClassSummaryStrip(KmClass $class): array
    {
        $class->loadMissing(['academicPeriod', 'studyProgram', 'course']);
        $enrolledCount = $class->enrollments()->count();

        return [
            'period' => (string) ($class->academicPeriod?->name ?? '-'),
            'study_program' => (string) ($class->studyProgram?->formatted_name ?? '-'),
            'course' => sprintf(
                '%s - %s (%d SKS)',
                (string) ($class->course?->code ?? '-'),
                (string) ($class->course?->name ?? '-'),
                $class->effective_credits,
            ),
            'curriculum' => (string) $class->curriculum_year,
            'class_name' => (string) $class->name,
            'capacity' => (string) $class->capacity,
            'enrolled_count' => (string) $enrolledCount,
            'participants_ratio' => sprintf('%d / %d', $enrolledCount, (int) $class->capacity),
            'is_grades_locked' => (bool) $class->is_grades_locked,
        ];
    }

    /**
     * Stream a PhpOffice Spreadsheet instance as an authenticated .xlsx download.
     */
    public function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Normalize time values to HH:MM (5-char string) or null.
     */
    private function normalizeTimeString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})/', $trimmed, $matches) === 1) {
            return sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
        }

        return substr($trimmed, 0, 5);
    }

    /**
     * Parse dd-mm-yyyy, yyyy-mm-dd, or Excel numeric serial date into Y-m-d.
     */
    private function parseExcelDate(mixed $rawValue): ?string
    {
        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (is_numeric($rawValue)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $rawValue))->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $text = trim((string) $rawValue);
        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $text);
                if ($parsed instanceof Carbon) {
                    return $parsed->format('Y-m-d');
                }
            } catch (Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($text)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Resolve column index from normalized header aliases or fallback positional index.
     *
     * @param  array<string, int>  $headerMap
     * @param  list<string>  $aliases
     */
    private function resolveColumnIndex(array $headerMap, array $aliases, int $fallbackCol): int
    {
        foreach ($aliases as $alias) {
            $key = strtolower(trim($alias));
            if (isset($headerMap[$key])) {
                return $headerMap[$key];
            }
        }

        return $fallbackCol;
    }

    /**
     * Read and trim a cell string value by header alias list or positional fallback.
     *
     * @param  array<string, int>  $headerMap
     * @param  list<string>  $aliases
     */
    private function readCellByAliases(Worksheet $sheet, int $row, array $headerMap, array $aliases, int $fallbackCol): string
    {
        $col = $this->resolveColumnIndex($headerMap, $aliases, $fallbackCol);

        return trim((string) $sheet->getCell([$col, $row])->getFormattedValue());
    }

    /**
     * Write styled header row onto row 1 of a template worksheet.
     *
     * @param  list<string>  $headers
     */
    private function writeHeaderRow(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $index => $header) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit([$index + 1, 1], $header, DataType::TYPE_STRING);
            $sheet->getColumnDimension($col)->setWidth(min(36, max(16, mb_strlen($header) + 6)));

            $style = $sheet->getStyle($col.'1');
            $style->getFont()->setBold(true)->getColor()->setRGB('18181B');
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2F8');
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
        }
    }

    /**
     * Write text data rows with thin borders starting at $startRow.
     *
     * @param  list<list<string>>  $rows
     */
    private function writeDataRows(Worksheet $sheet, array $rows, int $startRow): void
    {
        $rowNum = $startRow;
        foreach ($rows as $row) {
            foreach ($row as $index => $value) {
                $col = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValueExplicit([$index + 1, $rowNum], (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle($col.$rowNum)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setRGB('18181B');
            }
            $rowNum++;
        }
    }
}
