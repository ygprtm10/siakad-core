<?php

namespace App\Services\Academic;

use App\Enums\SemesterType;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\ShortSemesterConfig;
use App\Models\Academic\ShortSemesterCourse;
use App\Models\Academic\ShortSemesterImportLog;
use App\Models\Academic\ShortSemesterPeriod;
use App\Models\Academic\ShortSemesterRegistration;
use App\Models\Academic\Student;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

/**
 * Reusable domain service for SIM Akademik
 * Perkuliahan > Semester Pendek > Buka Mata Kuliah dan Kelas (list-mkpendek).
 *
 * Handles offering metrics recalculation, registrant staging/saving, 3-sheet Excel
 * template generation, Excel import with persistent audit logging, and logic-free view data.
 * All helper methods are public.
 */
class ShortSemesterCourseService
{
    public function __construct(
        public readonly ShortSemesterPeriodService $periodService,
        public readonly YudisiumService $yudisiumService,
    ) {}

    /**
     * Canonical offering status options for filters and badges.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            ShortSemesterCourse::STATUS_WAITING => __('short_semester.courses.statuses.waiting'),
            ShortSemesterCourse::STATUS_QUOTA_MET => __('short_semester.courses.statuses.quota_met'),
            ShortSemesterCourse::STATUS_HELD => __('short_semester.courses.statuses.held'),
            ShortSemesterCourse::STATUS_CLASS_OPENED => __('short_semester.courses.statuses.class_opened'),
            ShortSemesterCourse::STATUS_CANCELLED => __('short_semester.courses.statuses.cancelled'),
            ShortSemesterCourse::STATUS_CLOSED => __('short_semester.courses.statuses.closed'),
        ];
    }

    /**
     * Resolve localized label for an offering status value.
     */
    public static function statusLabel(?string $status): string
    {
        $options = self::statusOptions();

        return $status !== null && isset($options[$status])
            ? $options[$status]
            : ($status ?: '-');
    }

    /**
     * Resolve Filament semantic badge color for an offering status.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            ShortSemesterCourse::STATUS_QUOTA_MET => 'info',
            ShortSemesterCourse::STATUS_HELD => 'primary',
            ShortSemesterCourse::STATUS_CLASS_OPENED => 'success',
            ShortSemesterCourse::STATUS_CANCELLED,
            ShortSemesterCourse::STATUS_CLOSED => 'danger',
            default => 'warning',
        };
    }

    /**
     * Resolve localized label for a student registration status.
     */
    public static function registrationStatusLabel(?string $status): string
    {
        return match ($status) {
            ShortSemesterRegistration::STATUS_INTERESTED => __('short_semester.courses.registration_statuses.interested'),
            ShortSemesterRegistration::STATUS_PARTICIPANT => __('short_semester.courses.registration_statuses.participant'),
            default => __('short_semester.courses.registration_statuses.registered'),
        };
    }

    /**
     * Resolve Filament semantic badge color for a student registration status.
     */
    public static function registrationStatusColor(?string $status): string
    {
        return match ($status) {
            ShortSemesterRegistration::STATUS_INTERESTED => 'gray',
            ShortSemesterRegistration::STATUS_PARTICIPANT => 'success',
            default => 'info',
        };
    }

    /**
     * Safely unwrap BackedEnum, UnitEnum, or scalar values to string without direct Enum casts.
     */
    public static function stringifyEnumOrScalar(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * Determine whether a course is mandatory (Wajib) in a given curriculum year.
     */
    public function resolveCourseIsMandatory(Course $course, string $curriculumYear): bool
    {
        if (Schema::hasTable('study_program_curriculum_courses') && Schema::hasTable('study_program_curricula')) {
            $mapping = StudyProgramCurriculumCourse::query()
                ->where('course_id', (int) $course->getKey())
                ->whereHas('curriculum', static fn ($q) => $q->where('curriculum_year', $curriculumYear))
                ->first();

            if ($mapping instanceof StudyProgramCurriculumCourse) {
                return (bool) $mapping->is_mandatory;
            }
        }

        $courseTypeValue = strtolower(self::stringifyEnumOrScalar($course->course_type));

        if ($courseTypeValue === 'elective' || str_contains($courseTypeValue, 'pilihan')) {
            return false;
        }

        return true;
    }

    /**
     * Recompute interested/registered/participant/classes counts and auto-update status.
     */
    public function recalculateOfferingMetrics(ShortSemesterCourse $offering): ShortSemesterCourse
    {
        $counts = ShortSemesterRegistration::query()
            ->where('short_semester_course_id', (int) $offering->getKey())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $interestedCount = (int) ($counts[ShortSemesterRegistration::STATUS_INTERESTED] ?? 0);
        $registeredCount = (int) ($counts[ShortSemesterRegistration::STATUS_REGISTERED] ?? 0);
        $participantCount = (int) ($counts[ShortSemesterRegistration::STATUS_PARTICIPANT] ?? 0);

        $linkedClassIds = $this->resolveLinkedLectureClassIds($offering);
        $classesCount = count($linkedClassIds);

        $status = (string) $offering->status;

        if ($classesCount > 0) {
            $status = ShortSemesterCourse::STATUS_CLASS_OPENED;
        } elseif (! in_array($status, [
            ShortSemesterCourse::STATUS_CLOSED,
            ShortSemesterCourse::STATUS_CANCELLED,
            ShortSemesterCourse::STATUS_HELD,
        ], true)) {
            $minApplicants = (int) $offering->min_applicants;

            if ($minApplicants > 0 && ($registeredCount + $participantCount) >= $minApplicants) {
                $status = ShortSemesterCourse::STATUS_QUOTA_MET;
            } else {
                $status = ShortSemesterCourse::STATUS_WAITING;
            }
        }

        $offering->update([
            'interested_count' => $interestedCount,
            'registered_count' => $registeredCount,
            'participant_count' => $participantCount,
            'classes_count' => $classesCount,
            'status' => $status,
        ]);

        return $offering->fresh(['period', 'course', 'studyProgram']) ?? $offering;
    }

    /**
     * Resolve unique LectureClass IDs linked to an offering via both the pivot table and registrations.
     *
     * @return list<int>
     */
    public function resolveLinkedLectureClassIds(ShortSemesterCourse $offering): array
    {
        $pivotIds = Schema::hasTable('short_semester_course_classes')
            ? $offering->lectureClasses()
                ->pluck('lecture_classes.id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all()
            : [];

        $regIds = ShortSemesterRegistration::query()
            ->where('short_semester_course_id', (int) $offering->getKey())
            ->whereNotNull('lecture_class_id')
            ->distinct()
            ->pluck('lecture_class_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($pivotIds, $regIds)));
    }

    /**
     * Find or create a canonical RefAcademicPeriod matching the given ShortSemesterPeriod code (e.g. 20263).
     */
    public function ensureAcademicPeriodForShortSemester(ShortSemesterPeriod $spPeriod): AcademicPeriod
    {
        $existing = AcademicPeriod::query()
            ->where('code', (string) $spPeriod->code)
            ->first();

        if ($existing instanceof AcademicPeriod) {
            return $existing;
        }

        /** @var AcademicPeriod $created */
        $created = AcademicPeriod::query()->create([
            'code' => (string) $spPeriod->code,
            'name' => (string) $spPeriod->name,
            'short_name' => $spPeriod->short_name ?: (string) $spPeriod->code,
            'academic_year' => (string) $spPeriod->academic_year,
            'semester_type' => SemesterType::Short,
            'start_date' => $spPeriod->lecture_start_date ?? $spPeriod->offering_start_date,
            'end_date' => $spPeriod->lecture_end_date ?? $spPeriod->offering_end_date,
            'lecture_start_date' => $spPeriod->lecture_start_date,
            'lecture_end_date' => $spPeriod->lecture_end_date,
            'is_active' => false,
        ]);

        return $created;
    }

    /**
     * Mark eligible ShortSemesterCourse offerings as 'held' (Diselenggarakan) and sync participant summaries.
     *
     * @param  Collection<int, ShortSemesterCourse>  $courses
     * @return array{held: int, below_min_warning: int, skipped: int}
     */
    public function holdCourses(Collection $courses): array
    {
        return DB::transaction(function () use ($courses): array {
            $held = 0;
            $belowMinWarning = 0;
            $skipped = 0;
            $participantService = Schema::hasTable('short_semester_participants')
                ? app(ShortSemesterParticipantService::class)
                : null;

            foreach ($courses as $course) {
                if (! $course instanceof ShortSemesterCourse) {
                    continue;
                }

                $offering = ShortSemesterCourse::query()->find($course->getKey());

                if (! $offering instanceof ShortSemesterCourse) {
                    continue;
                }

                if ($offering->status === ShortSemesterCourse::STATUS_CLASS_OPENED) {
                    $skipped++;

                    continue;
                }

                $effectiveApplicants = (int) $offering->registered_count + (int) $offering->participant_count;
                if ((int) $offering->min_applicants > 0 && $effectiveApplicants < (int) $offering->min_applicants) {
                    $belowMinWarning++;
                }

                $offering->update([
                    'status' => ShortSemesterCourse::STATUS_HELD,
                ]);
                $held++;

                if ($participantService instanceof ShortSemesterParticipantService) {
                    $studentIds = ShortSemesterRegistration::query()
                        ->where('short_semester_course_id', (int) $offering->getKey())
                        ->pluck('student_id')
                        ->map(static fn (mixed $id): int => (int) $id)
                        ->unique()
                        ->all();

                    foreach ($studentIds as $studentId) {
                        $participantService->syncParticipantSummary(
                            (int) $offering->short_semester_period_id,
                            $studentId,
                        );
                    }
                }
            }

            return [
                'held' => $held,
                'below_min_warning' => $belowMinWarning,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Cancel selected ShortSemesterCourse offerings when they have zero active opened classes.
     *
     * @param  Collection<int, ShortSemesterCourse>  $courses
     * @return array{cancelled: int, blocked: int}
     */
    public function cancelCourses(Collection $courses): array
    {
        return DB::transaction(function () use ($courses): array {
            $cancelled = 0;
            $blocked = 0;

            foreach ($courses as $course) {
                if (! $course instanceof ShortSemesterCourse) {
                    continue;
                }

                $offering = ShortSemesterCourse::query()->find($course->getKey());

                if (! $offering instanceof ShortSemesterCourse) {
                    continue;
                }

                $activeClassesCount = max(
                    (int) $offering->classes_count,
                    count($this->resolveLinkedLectureClassIds($offering)),
                );

                if ($activeClassesCount > 0) {
                    $blocked++;

                    continue;
                }

                $offering->update([
                    'status' => ShortSemesterCourse::STATUS_CANCELLED,
                ]);
                $cancelled++;
            }

            return [
                'cancelled' => $cancelled,
                'blocked' => $blocked,
            ];
        });
    }

    /**
     * Create real LectureClass records for eligible selected ShortSemesterCourse offerings,
     * link them via short_semester_course_classes, optionally assign a lecturer, and mark class_opened.
     *
     * @param  Collection<int, ShortSemesterCourse>  $courses
     * @param  array<string, mixed>  $options
     * @return array{created: int, skipped: int}
     */
    public function createClassesForCourses(Collection $courses, array $options = []): array
    {
        $prefix = trim((string) ($options['class_name_prefix'] ?? 'SP-A'));
        if ($prefix === '') {
            $prefix = 'SP-A';
        }
        $prefix = substr($prefix, 0, 40);

        $capacity = max(1, (int) ($options['capacity'] ?? 30));
        $requestedSystemId = is_numeric($options['lecture_system_id'] ?? null) && (int) $options['lecture_system_id'] > 0
            ? (int) $options['lecture_system_id']
            : null;
        $requestedLecturerId = is_numeric($options['lecturer_id'] ?? null) && (int) $options['lecturer_id'] > 0
            ? (int) $options['lecturer_id']
            : null;

        if ($requestedLecturerId !== null && ! Employee::query()->withoutUnitScope()->whereKey($requestedLecturerId)->exists()) {
            $requestedLecturerId = null;
        }

        return DB::transaction(function () use ($courses, $prefix, $capacity, $requestedSystemId, $requestedLecturerId): array {
            $created = 0;
            $skipped = 0;

            $eligibleStatuses = [
                ShortSemesterCourse::STATUS_HELD,
                ShortSemesterCourse::STATUS_QUOTA_MET,
                ShortSemesterCourse::STATUS_CLASS_OPENED,
            ];

            foreach ($courses as $course) {
                if (! $course instanceof ShortSemesterCourse) {
                    continue;
                }

                $offering = ShortSemesterCourse::query()
                    ->with(['period', 'course'])
                    ->find($course->getKey());

                if (! $offering instanceof ShortSemesterCourse || ! $offering->period instanceof ShortSemesterPeriod) {
                    $skipped++;

                    continue;
                }

                if (! in_array((string) $offering->status, $eligibleStatuses, true)) {
                    $skipped++;

                    continue;
                }

                $studyProgramId = $offering->study_program_id
                    ?? $offering->course?->study_program_id
                    ?? StudyProgram::query()->withoutUnitScope()->orderBy('id')->value('id');

                if ($studyProgramId === null) {
                    $skipped++;

                    continue;
                }

                $lectureSystemId = $this->resolveLectureSystemIdForOffering((int) $studyProgramId, $requestedSystemId);

                if ($lectureSystemId === null) {
                    $skipped++;

                    continue;
                }

                $academicPeriod = $this->ensureAcademicPeriodForShortSemester($offering->period);
                $className = $this->resolveUniqueLectureClassName(
                    academicPeriodId: (int) $academicPeriod->getKey(),
                    studyProgramId: (int) $studyProgramId,
                    curriculumYear: (string) $offering->curriculum_year,
                    courseId: (int) $offering->course_id,
                    prefix: $prefix,
                );

                /** @var LectureClass $lectureClass */
                $lectureClass = LectureClass::query()->create([
                    'ref_academic_period_id' => (int) $academicPeriod->getKey(),
                    'study_program_id' => (int) $studyProgramId,
                    'curriculum_year' => (string) $offering->curriculum_year,
                    'course_id' => (int) $offering->course_id,
                    'name' => $className,
                    'lecture_system_id' => $lectureSystemId,
                    'capacity' => $capacity,
                    'enrolled_count' => 0,
                    'start_date' => $offering->period->lecture_start_date,
                    'end_date' => $offering->period->lecture_end_date,
                ]);

                if (Schema::hasTable('short_semester_course_classes')) {
                    $offering->lectureClasses()->syncWithoutDetaching([(int) $lectureClass->getKey()]);
                }

                if ($requestedLecturerId !== null) {
                    LectureClassLecturer::query()->firstOrCreate(
                        [
                            'lecture_class_id' => (int) $lectureClass->getKey(),
                            'employee_id' => $requestedLecturerId,
                        ],
                        [
                            'is_primary' => true,
                            'sort_order' => 1,
                        ],
                    );
                }

                $this->recalculateOfferingMetrics($offering);
                $created++;
            }

            return [
                'created' => $created,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Resolve a valid RefLearningSystem ID for creating an SP LectureClass.
     */
    public function resolveLectureSystemIdForOffering(int $studyProgramId, ?int $requestedSystemId): ?int
    {
        if ($requestedSystemId !== null && RefLearningSystem::query()->whereKey($requestedSystemId)->exists()) {
            return $requestedSystemId;
        }

        if (Schema::hasTable('short_semester_configs') && Schema::hasTable('short_semester_config_systems')) {
            $config = ShortSemesterConfig::query()
                ->with('systemRules')
                ->where('study_program_id', $studyProgramId)
                ->first();

            $firstConfigSystemId = $config?->systemRules?->first()?->lecture_system_id;

            if ($firstConfigSystemId !== null) {
                return (int) $firstConfigSystemId;
            }
        }

        $fallbackId = RefLearningSystem::query()->orderBy('id')->value('id');

        if ($fallbackId !== null) {
            return (int) $fallbackId;
        }

        $created = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
            'is_active' => true,
        ]);

        return (int) $created->getKey();
    }

    /**
     * Resolve a unique LectureClass name matching the unique constraint on lecture_classes.
     */
    public function resolveUniqueLectureClassName(
        int $academicPeriodId,
        int $studyProgramId,
        string $curriculumYear,
        int $courseId,
        string $prefix,
    ): string {
        $candidate = substr($prefix, 0, 50);
        $suffix = 2;

        while (LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', $curriculumYear)
            ->where('course_id', $courseId)
            ->where('name', $candidate)
            ->exists()) {
            $candidate = substr($prefix, 0, 44).'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Return active lecture system options for the Buat Kelas modal Select.
     *
     * @return array<int, string>
     */
    public function getLectureSystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Search active lecturers/employees for the Buat Kelas modal Dosen Pengampu Select.
     *
     * @return array<int, string>
     */
    public function searchLecturerOptions(?string $search = null, int $limit = 30): array
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return [];
        }

        $query = Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name');

        $term = trim((string) $search);

        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function ($inner) use ($like): void {
                $inner->where('full_name', 'like', $like)
                    ->orWhere('nip', 'like', $like)
                    ->orWhere('nidn', 'like', $like);
            });
        }

        return $query
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Employee $emp): array => [
                (int) $emp->getKey() => $this->formatLecturerOptionLabel($emp),
            ])
            ->all();
    }

    /**
     * Format lecturer option label as "{nip/nidn} - {full_name_with_titles}".
     */
    public function formatLecturerOptionLabel(Employee $employee): string
    {
        $identifier = filled($employee->nip)
            ? (string) $employee->nip
            : (filled($employee->nidn) ? (string) $employee->nidn : '-');

        return sprintf('%s - %s', $identifier, $employee->full_name_with_titles);
    }

    /**
     * Find or create a ShortSemesterCourse offering and attach missing student registrants atomically.
     *
     * @param  array<int, mixed>  $studentIds
     * @return array{offering: ShortSemesterCourse, added: int, skipped: int}
     */
    public function addRegistrants(
        int $shortSemesterPeriodId,
        string $curriculumYear,
        int $courseId,
        array $studentIds,
        ?int $userId = null,
    ): array {
        $normalizedStudentIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $studentIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($normalizedStudentIds === []) {
            throw ValidationException::withMessages([
                'student_ids' => __('short_semester.courses.validation.students_required'),
            ]);
        }

        $period = ShortSemesterPeriod::query()->find($shortSemesterPeriodId);

        if (! $period instanceof ShortSemesterPeriod) {
            throw ValidationException::withMessages([
                'short_semester_period_id' => __('short_semester.courses.validation.period_required'),
            ]);
        }

        $course = Course::query()->withoutUnitScope()->find($courseId);

        if (! $course instanceof Course) {
            throw ValidationException::withMessages([
                'course_id' => __('short_semester.courses.validation.course_required'),
            ]);
        }

        $normalizedCurriculum = trim($curriculumYear) !== ''
            ? trim($curriculumYear)
            : (string) ($course->curriculum_year ?: $this->resolveLatestCurriculumYear());

        $isMandatory = $this->resolveCourseIsMandatory($course, $normalizedCurriculum);

        return DB::transaction(function () use (
            $period,
            $normalizedCurriculum,
            $course,
            $isMandatory,
            $normalizedStudentIds,
            $userId,
        ): array {
            /** @var ShortSemesterCourse $offering */
            $offering = ShortSemesterCourse::query()->firstOrCreate(
                [
                    'short_semester_period_id' => (int) $period->getKey(),
                    'curriculum_year' => $normalizedCurriculum,
                    'course_id' => (int) $course->getKey(),
                ],
                [
                    'study_program_id' => $course->study_program_id,
                    'is_mandatory' => $isMandatory,
                    'min_applicants' => (int) $period->min_applicants,
                    'status' => ShortSemesterCourse::STATUS_WAITING,
                ],
            );

            $existingStudentIds = ShortSemesterRegistration::query()
                ->where('short_semester_course_id', (int) $offering->getKey())
                ->whereIn('student_id', $normalizedStudentIds)
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();

            $validStudentIds = Student::query()
                ->withoutUnitScope()
                ->whereIn('id', $normalizedStudentIds)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $added = 0;
            $skipped = 0;

            foreach ($validStudentIds as $studentId) {
                if (isset($existingStudentIds[$studentId])) {
                    $skipped++;

                    continue;
                }

                ShortSemesterRegistration::query()->create([
                    'short_semester_course_id' => (int) $offering->getKey(),
                    'student_id' => $studentId,
                    'status' => ShortSemesterRegistration::STATUS_REGISTERED,
                    'registered_by' => $userId,
                ]);

                $added++;
            }

            $offering = $this->recalculateOfferingMetrics($offering);

            if (Schema::hasTable('short_semester_participants')) {
                $participantService = app(ShortSemesterParticipantService::class);
                foreach ($validStudentIds as $studentId) {
                    $participantService->syncParticipantSummary((int) $period->getKey(), $studentId);
                }
            }

            return [
                'offering' => $offering,
                'added' => $added,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Delete a single student registration and recompute offering metrics.
     */
    public function removeRegistration(ShortSemesterRegistration $registration): void
    {
        DB::transaction(function () use ($registration): void {
            $offering = $registration->shortSemesterCourse;
            $studentId = (int) $registration->student_id;
            $registration->delete();

            if ($offering instanceof ShortSemesterCourse) {
                $this->recalculateOfferingMetrics($offering);

                if (Schema::hasTable('short_semester_participants') && $studentId > 0) {
                    app(ShortSemesterParticipantService::class)->syncParticipantSummary(
                        (int) $offering->short_semester_period_id,
                        $studentId,
                    );
                }
            }
        });
    }

    /**
     * Delete a ShortSemesterCourse offering and its cascaded registrations.
     */
    public function deleteOffering(ShortSemesterCourse $offering): void
    {
        DB::transaction(static function () use ($offering): void {
            $offering->delete();
        });
    }

    /**
     * Return descending curriculum year options (e.g., ['2026' => '2026', '2024' => '2024', ...]).
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = [];

        if (Schema::hasTable('ref_curriculum_years')) {
            foreach (RefCurriculumYear::query()->orderByDesc('year')->pluck('year') as $year) {
                $val = trim((string) $year);
                if ($val !== '') {
                    $years[$val] = $val;
                }
            }
        }

        if (Schema::hasTable('academic_courses')) {
            foreach (Course::query()->withoutUnitScope()->distinct()->orderByDesc('curriculum_year')->pluck('curriculum_year') as $year) {
                $val = trim((string) $year);
                if ($val !== '') {
                    $years[$val] = $val;
                }
            }
        }

        if (Schema::hasTable('study_program_curricula')) {
            foreach (StudyProgramCurriculum::query()->withoutUnitScope()->distinct()->orderByDesc('curriculum_year')->pluck('curriculum_year') as $year) {
                $val = trim((string) $year);
                if ($val !== '') {
                    $years[$val] = $val;
                }
            }
        }

        krsort($years, SORT_NATURAL);

        return $years;
    }

    /**
     * Resolve the latest curriculum year string (defaults to '2026' when none exist).
     */
    public function resolveLatestCurriculumYear(): string
    {
        $options = $this->getCurriculumYearOptions();

        if ($options === []) {
            return '2026';
        }

        return (string) array_key_first($options);
    }

    /**
     * Return searchable course options scoped to a curriculum year.
     *
     * @return array<int, string>
     */
    public function getCourseOptionsByCurriculum(string $curriculumYear, ?string $search = null, int $limit = 50): array
    {
        if (! Schema::hasTable('academic_courses')) {
            return [];
        }

        $query = Course::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->when(trim($curriculumYear) !== '', static fn ($q) => $q->where('curriculum_year', trim($curriculumYear)))
            ->orderBy('code')
            ->orderBy('name');

        if ($search !== null && trim($search) !== '') {
            $like = '%'.trim($search).'%';
            $query->where(static function ($inner) use ($like): void {
                $inner->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        return $query
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Course $course): array => [
                (int) $course->getKey() => $this->formatCourseLabel($course),
            ])
            ->all();
    }

    /**
     * Format course label for Select dropdowns: "{code} - {name} ({sks} SKS)".
     */
    public function formatCourseLabel(Course $course): string
    {
        $sks = $course->formatted_credits;
        $prodi = $course->studyProgram?->formatted_name;

        if ($prodi !== null && $prodi !== '') {
            return sprintf('%s - %s (%s SKS) · %s', $course->code, $course->name, $sks, $prodi);
        }

        return sprintf('%s - %s (%s SKS)', $course->code, $course->name, $sks);
    }

    /**
     * Search students by NIM or full name for the staging Select.
     *
     * @param  array<int, int>  $excludeStudentIds
     * @return array<int, string>
     */
    public function searchStudentOptions(string $search, array $excludeStudentIds = [], int $limit = 30): array
    {
        if (! Schema::hasTable('academic_students')) {
            return [];
        }

        $query = Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->orderBy('nim')
            ->orderBy('full_name');

        if ($excludeStudentIds !== []) {
            $query->whereNotIn('id', $excludeStudentIds);
        }

        $trimmed = trim($search);

        if ($trimmed !== '') {
            $like = '%'.$trimmed.'%';
            $query->where(static function ($inner) use ($like): void {
                $inner->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Student $student): array => [
                (int) $student->getKey() => $this->formatStudentOptionLabel($student),
            ])
            ->all();
    }

    /**
     * Format student label for searchable Select: "{nim} - {full_name} ({prodi})".
     */
    public function formatStudentOptionLabel(Student $student): string
    {
        $prodi = $student->studyProgram?->formatted_name ?: '-';

        return sprintf('%s - %s (%s)', $student->nim, $student->full_name, $prodi);
    }

    /**
     * Build logic-free table rows for staged students on CreateShortSemesterRegistrants.
     *
     * @param  array<int, int>  $studentIds
     * @return list<array<string, mixed>>
     */
    public function buildStagedStudentRows(array $studentIds): array
    {
        $normalized = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $studentIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($normalized === []) {
            return [];
        }

        $studentsById = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'lectureSystem', 'entryPeriod'])
            ->whereIn('id', $normalized)
            ->get()
            ->keyBy('id');

        $rows = [];
        $no = 1;

        foreach ($normalized as $studentId) {
            /** @var Student|null $student */
            $student = $studentsById->get($studentId);

            if (! $student instanceof Student) {
                continue;
            }

            $cohort = $student->cohort_year !== null
                ? (string) $student->cohort_year
                : ($student->entryPeriod?->academic_year ?: '-');

            $lectureSystem = $student->lectureSystem?->name
                ?: (filled($student->learning_system) ? (string) $student->learning_system : '-');

            $rows[] = [
                'no' => $no,
                'student_id' => (int) $student->getKey(),
                'nim' => (string) $student->nim,
                'full_name' => (string) $student->full_name,
                'cohort_year' => $cohort,
                'semester' => (int) ($student->current_semester ?? 1),
                'study_program' => $student->studyProgram?->formatted_name ?: '-',
                'lecture_system' => $lectureSystem,
            ];
            $no++;
        }

        return $rows;
    }

    /**
     * Build logic-free summary card and linked SP classes data for ViewShortSemesterCourse.
     *
     * @return array<string, mixed>
     */
    public function buildCourseDetailViewData(ShortSemesterCourse $offering): array
    {
        $offering->loadMissing(['period', 'course', 'studyProgram']);

        $classIds = $this->resolveLinkedLectureClassIds($offering);

        $linkedClasses = [];

        if ($classIds !== []) {
            $classes = LectureClass::query()
                ->withoutUnitScope()
                ->with(['studyProgram', 'lecturers.employee', 'lectureSystem'])
                ->whereIn('id', $classIds)
                ->orderBy('name')
                ->get();

            $no = 1;
            foreach ($classes as $cls) {
                $linkedClasses[] = [
                    'no' => $no,
                    'id' => (int) $cls->getKey(),
                    'name' => (string) $cls->name,
                    'study_program' => $cls->studyProgram?->formatted_name ?: '-',
                    'lecture_system' => $cls->lectureSystem?->name ?: '-',
                    'capacity' => (int) $cls->capacity,
                    'enrolled_count' => (int) $cls->enrolled_count,
                    'lecturers' => $cls->lecturer_names_summary,
                ];
                $no++;
            }
        }

        $course = $offering->course;

        return [
            'id' => (int) $offering->getKey(),
            'period_label' => $offering->period instanceof ShortSemesterPeriod
                ? sprintf('%s - %s', $offering->period->code, $offering->period->name)
                : '-',
            'curriculum_year' => (string) $offering->curriculum_year,
            'course_code' => $course?->code ?: '-',
            'course_name' => $course?->name ?: '-',
            'course_credits' => $course?->formatted_credits ?: '0',
            'study_program' => $offering->studyProgram?->formatted_name ?: '-',
            'course_kind_label' => $offering->is_mandatory
                ? __('short_semester.courses.kinds.mandatory')
                : __('short_semester.courses.kinds.elective'),
            'course_kind_color' => $offering->is_mandatory ? 'primary' : 'gray',
            'min_applicants' => (int) $offering->min_applicants,
            'interested_count' => (int) $offering->interested_count,
            'registered_count' => (int) $offering->registered_count,
            'participant_count' => (int) $offering->participant_count,
            'classes_count' => (int) $offering->classes_count,
            'status_label' => self::statusLabel($offering->status),
            'status_color' => self::statusColor($offering->status),
            'linked_classes' => $linkedClasses,
        ];
    }

    /**
     * Build the exact 3-sheet template_import_data_mk_peserta_sp.xlsx workbook:
     * 1. Format Isian
     * 2. Referensi Mata Kuliah
     * 3. Daftar Periode Akademik
     */
    public function buildImportTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Format Isian
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Format Isian');
        $headers1 = ['ID PERIODE', 'ID KURIKULUM', 'KODE MK', 'NAMA MK', 'SKS MK', 'NIM', 'NAMA'];
        $this->populateSheetHeaders($sheet1, $headers1);

        // Sheet 2: Referensi Mata Kuliah
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Referensi Mata Kuliah');
        $headers2 = ['Program Studi', 'ID Kurikulum', 'Kode Mata Kuliah', 'Mata Kuliah', 'SKS', 'Wajib/Pilihan'];
        $this->populateSheetHeaders($sheet2, $headers2);

        $rowIndex = 2;
        $seenCourseKeys = [];

        if (Schema::hasTable('study_program_curriculum_courses') && Schema::hasTable('study_program_curricula')) {
            $mappings = StudyProgramCurriculumCourse::query()
                ->with(['curriculum.studyProgram', 'course'])
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            foreach ($mappings as $mapping) {
                $course = $mapping->course;
                $curriculum = $mapping->curriculum;

                if (! $course instanceof Course || ! $curriculum instanceof StudyProgramCurriculum) {
                    continue;
                }

                $uniqueKey = sprintf('%s|%s|%d', $curriculum->curriculum_year, $course->code, (int) $curriculum->study_program_id);
                $seenCourseKeys[$uniqueKey] = true;

                $sheet2->setCellValue("A{$rowIndex}", $curriculum->studyProgram?->formatted_name ?: '-');
                $sheet2->setCellValue("B{$rowIndex}", (string) $curriculum->curriculum_year);
                $sheet2->setCellValue("C{$rowIndex}", (string) $course->code);
                $sheet2->setCellValue("D{$rowIndex}", (string) $course->name);
                $sheet2->setCellValue("E{$rowIndex}", (float) ($course->credits ?: $course->total_credits));
                $sheet2->setCellValue("F{$rowIndex}", $mapping->is_mandatory ? 'Wajib' : 'Pilihan');
                $rowIndex++;
            }
        }

        if (Schema::hasTable('academic_courses')) {
            $courses = Course::query()
                ->withoutUnitScope()
                ->with('studyProgram')
                ->orderByDesc('curriculum_year')
                ->orderBy('code')
                ->get();

            foreach ($courses as $course) {
                $uniqueKey = sprintf('%s|%s|%d', (string) $course->curriculum_year, (string) $course->code, (int) ($course->study_program_id ?? 0));

                if (isset($seenCourseKeys[$uniqueKey])) {
                    continue;
                }

                $isMandatory = $this->resolveCourseIsMandatory($course, (string) $course->curriculum_year);
                $sheet2->setCellValue("A{$rowIndex}", $course->studyProgram?->formatted_name ?: '-');
                $sheet2->setCellValue("B{$rowIndex}", (string) $course->curriculum_year);
                $sheet2->setCellValue("C{$rowIndex}", (string) $course->code);
                $sheet2->setCellValue("D{$rowIndex}", (string) $course->name);
                $sheet2->setCellValue("E{$rowIndex}", (float) ($course->credits ?: $course->total_credits));
                $sheet2->setCellValue("F{$rowIndex}", $isMandatory ? 'Wajib' : 'Pilihan');
                $rowIndex++;
            }
        }

        $this->autoSizeColumns($sheet2, count($headers2));

        // Sheet 3: Daftar Periode Akademik
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Daftar Periode Akademik');
        $headers3 = ['Kode Periode Akademik', 'Nama Periode Akademik'];
        $this->populateSheetHeaders($sheet3, $headers3);

        if (Schema::hasTable('short_semester_periods')) {
            $periods = ShortSemesterPeriod::query()
                ->orderByDesc('code')
                ->get(['code', 'name']);

            $pRow = 2;
            foreach ($periods as $period) {
                $sheet3->setCellValue("A{$pRow}", (string) $period->code);
                $sheet3->setCellValue("B{$pRow}", (string) $period->name);
                $pRow++;
            }
        }

        $this->autoSizeColumns($sheet3, count($headers3));
        $this->autoSizeColumns($sheet1, count($headers1));
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Stream a PhpSpreadsheet instance as a downloadable .xlsx response.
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
     * Parse an uploaded Excel file ("Format Isian"), persist ShortSemesterCourse &
     * ShortSemesterRegistration records, and always write an audit row in short_semester_import_logs.
     */
    public function importFromExcel(string $absolutePath, ?int $userId = null): ShortSemesterImportLog
    {
        $startedAt = now();
        $totalRows = 0;
        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        $spreadsheet = null;

        try {
            $spreadsheet = IOFactory::load($absolutePath);
            $sheet = $spreadsheet->getSheetByName('Format Isian') ?? $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestDataRow();

            for ($rowNum = 2; $rowNum <= $highestRow; $rowNum++) {
                $periodCode = trim((string) $sheet->getCell("A{$rowNum}")->getFormattedValue());
                $curriculumYear = trim((string) $sheet->getCell("B{$rowNum}")->getFormattedValue());
                $courseCode = trim((string) $sheet->getCell("C{$rowNum}")->getFormattedValue());
                $nim = trim((string) $sheet->getCell("F{$rowNum}")->getFormattedValue());

                if ($periodCode === '' && $curriculumYear === '' && $courseCode === '' && $nim === '') {
                    continue;
                }

                $totalRows++;

                if ($periodCode === '' || $courseCode === '' || $nim === '') {
                    $failedCount++;
                    $errors[] = __('short_semester.courses.import_errors.missing_required', ['row' => $rowNum]);

                    continue;
                }

                $period = ShortSemesterPeriod::query()
                    ->where('code', $periodCode)
                    ->first();

                if (! $period instanceof ShortSemesterPeriod) {
                    $failedCount++;
                    $errors[] = __('short_semester.courses.import_errors.period_not_found', [
                        'row' => $rowNum,
                        'code' => $periodCode,
                    ]);

                    continue;
                }

                $courseQuery = Course::query()
                    ->withoutUnitScope()
                    ->where('code', $courseCode);

                $course = $curriculumYear !== ''
                    ? (clone $courseQuery)->where('curriculum_year', $curriculumYear)->first()
                        ?? $courseQuery->orderByDesc('curriculum_year')->first()
                    : $courseQuery->orderByDesc('curriculum_year')->first();

                if (! $course instanceof Course) {
                    $failedCount++;
                    $errors[] = __('short_semester.courses.import_errors.course_not_found', [
                        'row' => $rowNum,
                        'code' => $courseCode,
                    ]);

                    continue;
                }

                $student = Student::query()
                    ->withoutUnitScope()
                    ->where('nim', $nim)
                    ->first();

                if (! $student instanceof Student) {
                    $failedCount++;
                    $errors[] = __('short_semester.courses.import_errors.student_not_found', [
                        'row' => $rowNum,
                        'nim' => $nim,
                    ]);

                    continue;
                }

                $effectiveCurriculum = $curriculumYear !== ''
                    ? $curriculumYear
                    : (string) ($course->curriculum_year ?: $this->resolveLatestCurriculumYear());

                try {
                    $this->addRegistrants(
                        shortSemesterPeriodId: (int) $period->getKey(),
                        curriculumYear: $effectiveCurriculum,
                        courseId: (int) $course->getKey(),
                        studentIds: [(int) $student->getKey()],
                        userId: $userId,
                    );
                    $successCount++;
                } catch (Throwable $rowException) {
                    $failedCount++;
                    $errors[] = sprintf('Baris %d: %s', $rowNum, $rowException->getMessage());
                }
            }
        } catch (Throwable $exception) {
            $failedCount = max(1, $failedCount);
            $errors[] = $exception->getMessage();
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }

        $finishedAt = now();
        $durationSeconds = max(0, (int) $startedAt->diffInSeconds($finishedAt));

        $notes = $totalRows === 0 && $errors === []
            ? __('short_semester.courses.import_log.notes_empty_file')
            : __('short_semester.courses.import_log.notes_summary', [
                'success' => $successCount,
                'failed' => $failedCount,
            ]);

        /** @var ShortSemesterImportLog $log */
        $log = ShortSemesterImportLog::query()->create([
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'duration_seconds' => $durationSeconds,
            'total_rows' => $totalRows,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'notes' => $notes,
            'error_details' => $errors !== [] ? array_slice($errors, 0, 50) : null,
            'created_by' => $userId,
        ]);

        return $log;
    }

    /**
     * Build logic-free rows for the neutral fi-ta-* Log Import modal.
     *
     * @return list<array<string, mixed>>
     */
    public function buildImportLogsViewData(int $limit = 50): array
    {
        if (! Schema::hasTable('short_semester_import_logs')) {
            return [];
        }

        return ShortSemesterImportLog::query()
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static function (ShortSemesterImportLog $log): array {
                $errors = is_array($log->error_details) ? $log->error_details : [];
                $durationSeconds = (int) $log->duration_seconds;

                return [
                    'id' => (int) $log->getKey(),
                    'started_at_label' => $log->started_at?->format('d-m-Y H:i:s') ?? '-',
                    'total_rows' => (int) $log->total_rows,
                    'success_count' => (int) $log->success_count,
                    'failed_count' => (int) $log->failed_count,
                    'notes' => (string) ($log->notes ?: '-'),
                    'errors_summary' => $errors !== [] ? implode(' | ', array_slice($errors, 0, 3)) : '',
                    'duration_label' => sprintf('%d %s', $durationSeconds, __('short_semester.courses.import_log.seconds_unit')),
                ];
            })
            ->all();
    }

    /**
     * Style header row (row 1) cleanly on a PhpSpreadsheet worksheet.
     *
     * @param  list<string>  $headers
     */
    public function populateSheetHeaders(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $index => $label) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$col}1", $label);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    /**
     * Auto-size columns A..N on a worksheet.
     */
    public function autoSizeColumns(Worksheet $sheet, int $columnCount): void
    {
        for ($i = 1; $i <= $columnCount; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
