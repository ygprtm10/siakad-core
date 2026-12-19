<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseLecturer;
use App\Models\Academic\CourseRps;
use App\Models\Academic\CourseRpsDeveloper;
use App\Models\Academic\Employee;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\TeachingSchedule;
use App\Models\Reference\RefCourseGroup;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum > Mata Kuliah
 * operations: dynamic curriculum year options, hierarchical Prodi Pengampu filtering,
 * transactional cross-year course copying, and bulk course type updates.
 */
class CourseCatalogService
{
    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
    ) {}

    /**
     * Build dynamic descending curriculum year options combining existing course years
     * and baseline curriculum years (including 2026 and 2017).
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = array_keys($this->studyProgramSettingService->buildCurriculumYearOptions());
        $years = array_map(static fn (int|string $year): string => (string) $year, $years);

        if (Schema::hasTable('ref_curriculum_years')) {
            $refYears = RefCurriculumYear::query()
                ->whereNotNull('year')
                ->where('year', '!=', '')
                ->pluck('year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();

            $years = array_merge($years, $refYears);
        }

        if (Schema::hasTable('academic_courses') && Schema::hasColumn('academic_courses', 'curriculum_year')) {
            $courseYears = Course::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();

            $years = array_merge($years, $courseYears);
        }

        $uniqueYears = array_values(array_unique($years));
        usort($uniqueYears, static fn (string $a, string $b): int => strnatcmp($b, $a));

        $options = [];

        foreach ($uniqueYears as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Build dynamic Jenis Mata Kuliah options ordered alphabetically by name.
     *
     * @return array<int, string>
     */
    public function getCourseTypeOptions(): array
    {
        if (! Schema::hasTable('ref_course_types')) {
            return [];
        }

        return RefCourseType::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build dynamic Kelompok Mata Kuliah options ordered alphabetically by name.
     *
     * @return array<int, string>
     */
    public function getCourseGroupOptions(): array
    {
        if (! Schema::hasTable('ref_course_groups')) {
            return [];
        }

        return RefCourseGroup::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build hierarchical Prodi Pengampu select options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getProdiFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve the default Prodi Pengampu filter key (root University node).
     */
    public function resolveDefaultProdiFilterKey(): ?string
    {
        $options = $this->getProdiFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : null;
    }

    /**
     * Resolve matching study program IDs for a composite Prodi Pengampu filter key.
     * Returns null when the filter represents the root University (all accessible study programs).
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

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return null;
    }

    /**
     * Scope a Course query to the selected hierarchical University / Faculty / Study Program node.
     *
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function applyProdiFilter(Builder $query, ?string $unitFilterKey): Builder
    {
        $studyProgramIds = $this->resolveStudyProgramIdsForUnitFilter($unitFilterKey);

        if ($studyProgramIds === null) {
            return $query;
        }

        if ($studyProgramIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('study_program_id', $studyProgramIds);
    }

    /**
     * Copy courses from one curriculum year to another inside a transaction, respecting
     * the active Prodi Pengampu filter scope and skipping existing duplicates cleanly.
     *
     * @return array{copied: int, skipped: int, total: int}
     */
    public function copyCoursesToCurriculumYear(
        string $sourceYear,
        string $targetYear,
        ?string $activeUnitFilterKey = null,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if ($sourceYear === '' || $targetYear === '' || $sourceYear === $targetYear) {
            throw new InvalidArgumentException(__('academic.curriculum_management.courses.validation.different_years'));
        }

        return DB::transaction(function () use ($sourceYear, $targetYear, $activeUnitFilterKey): array {
            $sourceQuery = Course::query()
                ->where('curriculum_year', $sourceYear);

            $this->applyProdiFilter($sourceQuery, $activeUnitFilterKey);

            $sourceCourses = $sourceQuery
                ->orderBy('study_program_id')
                ->orderBy('code')
                ->get();

            if ($sourceCourses->isEmpty()) {
                return [
                    'copied' => 0,
                    'skipped' => 0,
                    'total' => 0,
                ];
            }

            $targetExistingKeys = Course::query()
                ->withoutUnitScope()
                ->where('curriculum_year', $targetYear)
                ->get(['study_program_id', 'code'])
                ->mapWithKeys(static fn (Course $course): array => [
                    self::buildDuplicateKey((int) $course->study_program_id, (string) $course->code) => true,
                ])
                ->all();

            $copied = 0;
            $skipped = 0;

            foreach ($sourceCourses as $sourceCourse) {
                $duplicateKey = self::buildDuplicateKey(
                    (int) $sourceCourse->study_program_id,
                    (string) $sourceCourse->code,
                );

                if (isset($targetExistingKeys[$duplicateKey])) {
                    $skipped++;

                    continue;
                }

                Course::query()->create([
                    'study_program_id' => $sourceCourse->study_program_id,
                    'curriculum_year' => $targetYear,
                    'code' => trim((string) $sourceCourse->code),
                    'name' => $sourceCourse->name,
                    'name_en' => $sourceCourse->name_en,
                    'theory_credits' => $sourceCourse->theory_credits,
                    'practice_credits' => $sourceCourse->practice_credits,
                    'total_credits' => $sourceCourse->total_credits,
                    'credits' => $sourceCourse->credits,
                    'sks_face_to_face' => $sourceCourse->sks_face_to_face,
                    'sks_practicum' => $sourceCourse->sks_practicum,
                    'sks_field_practice' => $sourceCourse->sks_field_practice,
                    'sks_simulation' => $sourceCourse->sks_simulation,
                    'course_type' => $sourceCourse->course_type,
                    'course_type_id' => $sourceCourse->course_type_id,
                    'course_group_id' => $sourceCourse->course_group_id,
                    'course_cluster' => $sourceCourse->course_cluster,
                    'coordinator_id' => $sourceCourse->coordinator_id,
                    'is_active' => $sourceCourse->is_active,
                    'is_mku' => $sourceCourse->is_mku,
                    'has_sap' => $sourceCourse->has_sap,
                    'has_syllabus' => $sourceCourse->has_syllabus,
                    'has_teaching_material' => $sourceCourse->has_teaching_material,
                    'has_textbook' => $sourceCourse->has_textbook,
                    'default_semester' => $sourceCourse->default_semester,
                    'is_locked_in_curriculum' => false,
                    'has_cpl' => false,
                    'has_cpmk' => false,
                    'feeder_id' => null,
                    'feeder_synced_at' => null,
                ]);

                $targetExistingKeys[$duplicateKey] = true;
                $copied++;
            }

            return [
                'copied' => $copied,
                'skipped' => $skipped,
                'total' => $sourceCourses->count(),
            ];
        });
    }

    /**
     * Transactionally update the Jenis Mata Kuliah (course_type_id) for selected courses.
     *
     * @param  Collection<int, Course>  $courses
     */
    public function bulkUpdateCourseType(Collection $courses, int $courseTypeId): int
    {
        if ($courses->isEmpty()) {
            return 0;
        }

        $courseType = RefCourseType::query()->findOrFail($courseTypeId);

        return DB::transaction(static function () use ($courses, $courseType): int {
            $updated = 0;

            foreach ($courses as $course) {
                if (! $course instanceof Course) {
                    continue;
                }

                $course->update([
                    'course_type_id' => $courseType->getKey(),
                ]);

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Build searchable employee select options formatted as "{nip/nidn} - {full_name_with_titles}".
     *
     * @return array<int, string>
     */
    public function getEmployeeSelectOptions(): array
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return [];
        }

        return Employee::query()
            ->withoutUnitScope()
            ->orderBy('full_name')
            ->get(['id', 'nip', 'nidn', 'full_name', 'front_title', 'back_title'])
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatEmployeeDisplay($employee),
            ])
            ->all();
    }

    /**
     * Format an Employee record as "{nip/nidn} - {full_name_with_titles}".
     */
    public function formatEmployeeDisplay(?Employee $employee): string
    {
        if (! $employee instanceof Employee) {
            return '-';
        }

        $identifier = trim((string) ($employee->nip ?: $employee->nidn ?: ''));
        $name = trim((string) ($employee->full_name_with_titles ?: $employee->full_name));

        if ($identifier === '') {
            return $name !== '' ? $name : '-';
        }

        return sprintf('%s - %s', $identifier, $name);
    }

    /**
     * Build accessible study program select options formatted as "{degree_level} - {name}".
     *
     * @return array<int, string>
     */
    public function getStudyProgramSelectOptions(): array
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return [];
        }

        return StudyProgram::query()
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get(['id', 'degree_level', 'name'])
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => $program->formatted_name,
            ])
            ->all();
    }

    /**
     * Resolve display labels for all RPS developers assigned to a course.
     *
     * @return list<string>
     */
    public function resolveCourseRpsDevelopersDisplay(Course $course): array
    {
        $course->loadMissing(['rpsDevelopers.employee']);

        return $course->rpsDevelopers
            ->map(fn (CourseRpsDeveloper $developer): ?string => $developer->employee instanceof Employee
                ? $this->formatEmployeeDisplay($developer->employee)
                : null)
            ->filter(static fn (?string $label): bool => filled($label))
            ->values()
            ->all();
    }

    /**
     * Resolve display labels for assigned course lecturers, falling back to teaching_schedules
     * matching the course code when explicit course_lecturers rows are empty.
     *
     * @return list<string>
     */
    public function resolveCourseLecturersDisplay(Course $course): array
    {
        $course->loadMissing(['courseLecturers.employee']);

        $assigned = $course->courseLecturers
            ->map(fn (CourseLecturer $lecturer): ?string => $lecturer->employee instanceof Employee
                ? $this->formatEmployeeDisplay($lecturer->employee)
                : null)
            ->filter(static fn (?string $label): bool => filled($label))
            ->values()
            ->all();

        if ($assigned !== []) {
            return $assigned;
        }

        if (! Schema::hasTable('teaching_schedules')) {
            return [];
        }

        $code = mb_strtolower(trim((string) $course->code));

        if ($code === '') {
            return [];
        }

        $scheduleEmployeeIds = TeachingSchedule::query()
            ->whereRaw('LOWER(TRIM(course_code)) = ?', [$code])
            ->when(
                $course->study_program_id !== null,
                static fn (Builder $query): Builder => $query->where(static function (Builder $subQuery) use ($course): void {
                    $subQuery->where('study_program_id', $course->study_program_id)
                        ->orWhereNull('study_program_id');
                }),
            )
            ->distinct()
            ->pluck('employee_id')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($scheduleEmployeeIds === []) {
            return [];
        }

        return Employee::query()
            ->withoutUnitScope()
            ->whereIn('id', $scheduleEmployeeIds)
            ->orderBy('full_name')
            ->get(['id', 'nip', 'nidn', 'full_name', 'front_title', 'back_title'])
            ->map(fn (Employee $employee): string => $this->formatEmployeeDisplay($employee))
            ->values()
            ->all();
    }

    /**
     * Build logic-free ViewModel payload for the compact Course Summary Header strip.
     *
     * @return array{
     *     labels: array{code: string, name: string, curriculum_year: string, credits: string, course_type: string, study_program: string},
     *     summary: array{code: string, name: string, curriculum_year: string, credits: string, course_type: string, study_program: string}
     * }
     */
    public function buildSummaryStripData(Course $course): array
    {
        $course->loadMissing(['courseType', 'studyProgram']);

        return [
            'labels' => [
                'code' => __('academic.curriculum_management.courses.summary.code'),
                'name' => __('academic.curriculum_management.courses.summary.name'),
                'curriculum_year' => __('academic.curriculum_management.courses.summary.curriculum_year'),
                'credits' => __('academic.curriculum_management.courses.summary.credits'),
                'course_type' => __('academic.curriculum_management.courses.summary.course_type'),
                'study_program' => __('academic.curriculum_management.courses.summary.study_program'),
            ],
            'summary' => [
                'code' => (string) $course->code,
                'name' => (string) $course->name,
                'curriculum_year' => $course->curriculum_year_label,
                'credits' => $course->formatted_credits,
                'course_type' => (string) ($course->courseType?->name ?: '-'),
                'study_program' => (string) ($course->studyProgram?->formatted_name ?: '-'),
            ],
        ];
    }

    /**
     * Safely delete a course record after checking academic curriculum/class references.
     *
     * @return array{deleted: bool, message: string}
     */
    public function deleteCourseSafely(Course $course): array
    {
        if (
            $course->is_locked_in_curriculum
            || $course->curriculumCourses()->exists()
            || $course->curriculumMappings()->exists()
        ) {
            return [
                'deleted' => false,
                'message' => __('academic.curriculum_management.courses.notifications.delete_blocked_curriculum'),
            ];
        }

        if ($course->courseClasses()->exists()) {
            return [
                'deleted' => false,
                'message' => __('academic.curriculum_management.courses.notifications.delete_blocked_classes'),
            ];
        }

        try {
            $course->delete();
        } catch (QueryException) {
            return [
                'deleted' => false,
                'message' => __('academic.curriculum_management.courses.notifications.delete_blocked_referenced'),
            ];
        }

        return [
            'deleted' => true,
            'message' => __('academic.curriculum_management.courses.notifications.deleted'),
        ];
    }

    /**
     * Sync CPL mappings for a course transactionally against valid StudyProgramCpl records.
     *
     * @param  list<int|string>  $cplIds
     */
    public function syncCourseCplMappings(Course $course, array $cplIds): int
    {
        $validIds = StudyProgramCpl::query()
            ->where('study_program_id', $course->study_program_id)
            ->where('curriculum_year', $course->curriculum_year_label)
            ->whereIn('id', array_map('intval', $cplIds))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return DB::transaction(static function () use ($course, $validIds): int {
            if ($validIds === []) {
                CourseCplMapping::query()
                    ->where('course_id', $course->getKey())
                    ->delete();
            } else {
                CourseCplMapping::query()
                    ->where('course_id', $course->getKey())
                    ->whereNotIn('study_program_cpl_id', $validIds)
                    ->delete();

                foreach ($validIds as $cplId) {
                    CourseCplMapping::query()->firstOrCreate([
                        'course_id' => $course->getKey(),
                        'study_program_cpl_id' => $cplId,
                    ]);
                }
            }

            $course->update([
                'has_cpl' => $validIds !== [],
            ]);

            return count($validIds);
        });
    }

    /**
     * Transactionally sync CourseCpmk records for a course (update/insert active items, delete removed).
     *
     * @param  array<int, array{id?: int|string|null, code?: string|null, description_id?: string|null, description_en?: string|null}>  $items
     */
    public function syncCourseCpmks(Course $course, array $items): int
    {
        return DB::transaction(static function () use ($course, $items): int {
            $retainedIds = [];
            $sortOrder = 1;

            foreach ($items as $item) {
                $code = trim((string) ($item['code'] ?? ''));
                $descriptionId = trim((string) ($item['description_id'] ?? ''));
                $descriptionEn = trim((string) ($item['description_en'] ?? ''));

                if ($code === '' || $descriptionId === '') {
                    continue;
                }

                $existing = null;

                if (filled($item['id'] ?? null)) {
                    $existing = CourseCpmk::query()
                        ->where('course_id', $course->getKey())
                        ->whereKey((int) $item['id'])
                        ->first();
                }

                if (! $existing instanceof CourseCpmk) {
                    $existing = CourseCpmk::query()
                        ->where('course_id', $course->getKey())
                        ->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($code)])
                        ->first();
                }

                if ($existing instanceof CourseCpmk) {
                    $existing->update([
                        'code' => $code,
                        'description_id' => $descriptionId,
                        'description_en' => $descriptionEn !== '' ? $descriptionEn : null,
                        'sort_order' => $sortOrder,
                    ]);
                    $retainedIds[] = (int) $existing->getKey();
                } else {
                    $created = CourseCpmk::query()->create([
                        'course_id' => $course->getKey(),
                        'code' => $code,
                        'description_id' => $descriptionId,
                        'description_en' => $descriptionEn !== '' ? $descriptionEn : null,
                        'sort_order' => $sortOrder,
                    ]);
                    $retainedIds[] = (int) $created->getKey();
                }

                $sortOrder++;
            }

            if ($retainedIds === []) {
                CourseCpmk::query()
                    ->where('course_id', $course->getKey())
                    ->delete();
            } else {
                CourseCpmk::query()
                    ->where('course_id', $course->getKey())
                    ->whereNotIn('id', $retainedIds)
                    ->delete();
            }

            $course->update([
                'has_cpmk' => $retainedIds !== [],
            ]);

            return count($retainedIds);
        });
    }

    /**
     * List sibling courses (same study program and course code across other curriculum years)
     * that already have a saved CourseRps record for the Salin - Detail RPS modal.
     *
     * @return array<int, string>
     */
    public function getSiblingCoursesWithRps(Course $course): array
    {
        $code = mb_strtolower(trim((string) $course->code));

        if ($code === '') {
            return [];
        }

        return Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', $course->study_program_id)
            ->whereRaw('LOWER(TRIM(code)) = ?', [$code])
            ->where('curriculum_year', '!=', $course->curriculum_year_label)
            ->whereKeyNot($course->getKey())
            ->whereHas('rps')
            ->orderByDesc('curriculum_year')
            ->get(['id', 'curriculum_year', 'code', 'name'])
            ->mapWithKeys(static fn (Course $sibling): array => [
                (int) $sibling->getKey() => sprintf('%s — %s (%s)', $sibling->curriculum_year_label, $sibling->code, $sibling->name),
            ])
            ->all();
    }

    /**
     * Build read-only preview payload for a chosen source sibling course in the Salin - Detail RPS modal.
     *
     * @return array<string, string>|null
     */
    public function buildRpsPreviewData(?int $sourceCourseId): ?array
    {
        if ($sourceCourseId === null || $sourceCourseId <= 0) {
            return null;
        }

        $source = Course::query()
            ->withoutUnitScope()
            ->with('rps')
            ->find($sourceCourseId);

        if (! $source instanceof Course || ! $source->rps instanceof CourseRps) {
            return null;
        }

        $rps = $source->rps;
        $empty = __('academic.curriculum_management.courses.rps.empty_value');

        return [
            'curriculum_year' => $source->curriculum_year_label,
            'compiled_date' => $rps->compiled_date?->locale(app()->getLocale())->translatedFormat('d F Y') ?? $empty,
            'rps_version' => filled($rps->rps_version) ? (string) $rps->rps_version : $empty,
            'description_id' => filled($rps->description_id) ? (string) $rps->description_id : $empty,
            'description_en' => filled($rps->description_en) ? (string) $rps->description_en : $empty,
            'objectives' => filled($rps->objectives) ? (string) $rps->objectives : $empty,
            'learning_materials' => filled($rps->learning_materials) ? (string) $rps->learning_materials : $empty,
            'primary_references' => filled($rps->primary_references) ? (string) $rps->primary_references : $empty,
            'secondary_references' => filled($rps->secondary_references) ? (string) $rps->secondary_references : $empty,
            'software_media' => filled($rps->software_media) ? (string) $rps->software_media : $empty,
            'hardware_media' => filled($rps->hardware_media) ? (string) $rps->hardware_media : $empty,
            'document_name' => $rps->document_display_name ?? $empty,
        ];
    }

    /**
     * Transactionally overwrite the target course's RPS record with data copied from a sibling course.
     */
    public function copyRpsFromCourse(Course $sourceCourse, Course $targetCourse): CourseRps
    {
        $sourceRps = $sourceCourse->rps()->first();

        if (! $sourceRps instanceof CourseRps) {
            throw new InvalidArgumentException(__('academic.curriculum_management.courses.rps.copy_source_missing'));
        }

        return DB::transaction(static function () use ($sourceRps, $targetCourse): CourseRps {
            return CourseRps::query()->updateOrCreate(
                ['course_id' => $targetCourse->getKey()],
                [
                    'compiled_date' => $sourceRps->compiled_date,
                    'rps_version' => $sourceRps->rps_version,
                    'description_id' => $sourceRps->description_id,
                    'description_en' => $sourceRps->description_en,
                    'objectives' => $sourceRps->objectives,
                    'learning_materials' => $sourceRps->learning_materials,
                    'primary_references' => $sourceRps->primary_references,
                    'secondary_references' => $sourceRps->secondary_references,
                    'software_media' => $sourceRps->software_media,
                    'hardware_media' => $sourceRps->hardware_media,
                    'document_path' => $sourceRps->document_path,
                    'document_original_filename' => $sourceRps->document_original_filename,
                ],
            );
        });
    }

    /**
     * Build dynamic Jenis Pertemuan (ref_meeting_types) options ordered by code ascending.
     *
     * @return array<int, string>
     */
    public function getMeetingTypeOptions(): array
    {
        if (! Schema::hasTable('ref_meeting_types')) {
            return [];
        }

        return RefMeetingType::query()
            ->orderBy('code')
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(static fn (RefMeetingType $meetingType): array => [
                (int) $meetingType->getKey() => sprintf('%s - %s', $meetingType->code, $meetingType->name),
            ])
            ->all();
    }

    /**
     * Compute the next default session number for a course's Rencana Pembelajaran.
     */
    public function getNextLearningPlanSessionNumber(Course $course): int
    {
        $maxSession = CourseLearningPlan::query()
            ->where('course_id', $course->getKey())
            ->max('session_number');

        return ((int) $maxSession) + 1;
    }

    /**
     * Transactionally create or update a CourseLearningPlan and sync its mapped CPMK IDs.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int|string>  $cpmkIds
     */
    public function saveCourseLearningPlan(
        Course $course,
        ?int $planId,
        array $data,
        array $cpmkIds,
    ): CourseLearningPlan {
        $validCpmkIds = CourseCpmk::query()
            ->where('course_id', $course->getKey())
            ->whereIn('id', array_map('intval', $cpmkIds))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return DB::transaction(static function () use ($course, $planId, $data, $validCpmkIds): CourseLearningPlan {
            $attributes = [
                'course_id' => $course->getKey(),
                'session_number' => (int) $data['session_number'],
                'meeting_type_id' => (int) $data['meeting_type_id'],
                'material_id' => (string) $data['material_id'],
                'material_en' => filled($data['material_en'] ?? null) ? (string) $data['material_en'] : null,
                'assessment_indicator' => filled($data['assessment_indicator'] ?? null) ? (string) $data['assessment_indicator'] : null,
                'assessment_criteria' => filled($data['assessment_criteria'] ?? null) ? (string) $data['assessment_criteria'] : null,
                'offline_method' => filled($data['offline_method'] ?? null) ? (string) $data['offline_method'] : null,
                'online_method' => filled($data['online_method'] ?? null) ? (string) $data['online_method'] : null,
                'assessment_weight' => filled($data['assessment_weight'] ?? null) ? round((float) $data['assessment_weight'], 2) : null,
            ];

            if ($planId !== null) {
                $plan = CourseLearningPlan::query()
                    ->where('course_id', $course->getKey())
                    ->findOrFail($planId);
                $plan->update($attributes);
            } else {
                $plan = CourseLearningPlan::query()->create($attributes);
            }

            $plan->cpmks()->sync($validCpmkIds);

            return $plan;
        });
    }

    /**
     * Build a normalized duplicate detection key for (study_program_id, code).
     */
    private static function buildDuplicateKey(int $studyProgramId, string $code): string
    {
        return sprintf('%d:%s', $studyProgramId, mb_strtolower(trim($code)));
    }
}
