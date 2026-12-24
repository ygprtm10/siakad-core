<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\Course;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\StudyProgramCurriculumCoursePrerequisite;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefStudyConcentration;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum > Kurikulum Prodi
 * operations: dynamic filter options, available course discovery, transactional course attachment,
 * editing with prerequisites, cross-year curriculum copy, bulk deactivation, reactivation, and
 * logic-free ViewModels for Blade rendering.
 */
class StudyProgramCurriculumService
{
    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
        private readonly CourseCatalogService $courseCatalogService,
        private readonly CourseRpsPrintDataService $courseRpsPrintDataService,
    ) {}

    /**
     * Build dynamic descending curriculum year options combining existing course years,
     * study program curriculum headers, and baseline academic years.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = array_keys($this->courseCatalogService->getCurriculumYearOptions());
        $years = array_map(static fn (int|string $year): string => (string) $year, $years);

        if (Schema::hasTable('study_program_curricula')) {
            $curriculumYears = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();

            $years = array_merge($years, $curriculumYears);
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
     * Build dynamic Jenjang Pendidikan options keyed by degree code (e.g. S1, D3, S2).
     *
     * @return array<string, string>
     */
    public function getEducationLevelOptions(): array
    {
        $options = [];

        if (Schema::hasTable('ref_university_education_levels')) {
            RefUniversityEducationLevel::query()
                ->orderBy('degree_code')
                ->get(['degree_code', 'degree_name'])
                ->each(static function (RefUniversityEducationLevel $level) use (&$options): void {
                    $code = trim((string) $level->degree_code);

                    if ($code !== '') {
                        $options[$code] = sprintf('%s - %s', $code, $level->degree_name);
                    }
                });
        }

        if ($options === [] && Schema::hasTable('ref_education_levels')) {
            RefEducationLevel::query()
                ->where('is_higher_education', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get(['code', 'name'])
                ->each(static function (RefEducationLevel $level) use (&$options): void {
                    $code = trim((string) $level->code);

                    if ($code !== '') {
                        $options[$code] = sprintf('%s - %s', $code, $level->name);
                    }
                });
        }

        if (Schema::hasTable('ref_study_programs')) {
            $programLevels = StudyProgram::query()
                ->withoutUnitScope()
                ->whereNotNull('degree_level')
                ->where('degree_level', '!=', '')
                ->distinct()
                ->orderBy('degree_level')
                ->pluck('degree_level');

            foreach ($programLevels as $degreeLevel) {
                $code = trim((string) $degreeLevel);

                if ($code !== '' && ! array_key_exists($code, $options)) {
                    $options[$code] = $code;
                }
            }
        }

        return $options;
    }

    /**
     * Build hierarchical University -> Faculty -> Study Program select filter options.
     *
     * @return array<string, string>
     */
    public function getProdiFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve the default hierarchical Program Studi filter key (root University node).
     */
    public function resolveDefaultProdiFilterKey(): ?string
    {
        $options = $this->getProdiFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : null;
    }

    /**
     * Scope a StudyProgramCurriculum query to the selected hierarchical University / Faculty / Study Program node.
     *
     * @param  Builder<StudyProgramCurriculum>  $query
     * @return Builder<StudyProgramCurriculum>
     */
    public function applyProdiFilter(Builder $query, ?string $unitFilterKey): Builder
    {
        $studyProgramIds = $this->courseCatalogService->resolveStudyProgramIdsForUnitFilter($unitFilterKey);

        if ($studyProgramIds === null) {
            return $query;
        }

        if ($studyProgramIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('study_program_curricula.study_program_id', $studyProgramIds);
    }

    /**
     * Build accessible Study Program select options formatted as "{degree_level} - {name}".
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        return $this->courseCatalogService->getStudyProgramSelectOptions();
    }

    /**
     * Create a new StudyProgramCurriculum header record inside a transaction.
     */
    public function createCurriculum(int $studyProgramId, string $curriculumYear): StudyProgramCurriculum
    {
        $normalizedYear = trim($curriculumYear);

        return DB::transaction(static function () use ($studyProgramId, $normalizedYear): StudyProgramCurriculum {
            return StudyProgramCurriculum::query()->create([
                'study_program_id' => $studyProgramId,
                'curriculum_year' => $normalizedYear,
            ]);
        });
    }

    /**
     * Return Course records available to attach to the given StudyProgramCurriculum:
     * matching curriculum_year and either owned by the same study_program_id or flagged is_mku = true,
     * excluding courses already attached to this curriculum, ordered by code ascending.
     * Falls back to any remaining unattached courses in the same curriculum_year when none match directly.
     *
     * @return Collection<int, Course>
     */
    public function getAvailableCourses(StudyProgramCurriculum $curriculum): Collection
    {
        $attachedCourseIds = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $primaryQuery = Course::query()
            ->withoutUnitScope()
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->where(static function (Builder $query) use ($curriculum): void {
                $query->where('study_program_id', $curriculum->study_program_id)
                    ->orWhere('is_mku', true);
            })
            ->when(
                $attachedCourseIds !== [],
                static fn (Builder $query): Builder => $query->whereNotIn('id', $attachedCourseIds),
            )
            ->orderBy('code')
            ->orderBy('id');

        $courses = $primaryQuery->get();

        if ($courses->isNotEmpty()) {
            return $courses;
        }

        return Course::query()
            ->withoutUnitScope()
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->when(
                $attachedCourseIds !== [],
                static fn (Builder $query): Builder => $query->whereNotIn('id', $attachedCourseIds),
            )
            ->orderBy('code')
            ->orderBy('id')
            ->get();
    }

    /**
     * Format available courses for the inline quick-add Select ("{code} - {name} ({credits} SKS)").
     *
     * @return array<int, string>
     */
    public function getAvailableCourseOptions(StudyProgramCurriculum $curriculum): array
    {
        return $this->getAvailableCourses($curriculum)
            ->mapWithKeys(static fn (Course $course): array => [
                (int) $course->getKey() => sprintf(
                    '%s - %s (%s SKS)',
                    $course->code,
                    $course->name,
                    $course->formatted_credits,
                ),
            ])
            ->all();
    }

    /**
     * Build searchable prerequisite course options from other courses already mapped in this curriculum.
     *
     * @return array<int, string>
     */
    public function getPrerequisiteOptions(
        StudyProgramCurriculum $curriculum,
        StudyProgramCurriculumCourse $item,
    ): array {
        return StudyProgramCurriculumCourse::query()
            ->with('course')
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('course_id', '!=', $item->course_id)
            ->orderBy('semester')
            ->get()
            ->filter(static fn (StudyProgramCurriculumCourse $row): bool => $row->course instanceof Course)
            ->sortBy(static fn (StudyProgramCurriculumCourse $row): string => sprintf(
                '%02d-%s',
                (int) $row->semester,
                mb_strtolower((string) $row->course?->code),
            ))
            ->mapWithKeys(static fn (StudyProgramCurriculumCourse $row): array => [
                (int) $row->course_id => sprintf(
                    '%s - %s (%s %d)',
                    $row->course?->code,
                    $row->course?->name,
                    __('academic.curriculum_management.study_program_curricula.labels.semester_short'),
                    (int) $row->semester,
                ),
            ])
            ->all();
    }

    /**
     * Build active Study Concentration (Konsentrasi Bidang Studi) options for this study program,
     * falling back to all active concentrations if none are scoped directly to this study program.
     *
     * @return array<int, string>
     */
    public function getConcentrationOptions(StudyProgramCurriculum $curriculum): array
    {
        if (! Schema::hasTable('ref_study_concentrations')) {
            return [];
        }

        $scoped = RefStudyConcentration::query()
            ->where('ref_study_program_id', $curriculum->study_program_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $records = $scoped->isNotEmpty()
            ? $scoped
            : RefStudyConcentration::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'code', 'name']);

        return $records
            ->mapWithKeys(static fn (RefStudyConcentration $concentration): array => [
                (int) $concentration->getKey() => filled($concentration->code)
                    ? sprintf('%s - %s', $concentration->code, $concentration->name)
                    : (string) $concentration->name,
            ])
            ->all();
    }

    /**
     * Attach a course to a study program curriculum transactionally.
     *
     * @param  array{course_id: int|string, semester: int|string, min_grade: string, is_mandatory: bool|int|string, is_package: bool|int|string}  $data
     */
    public function addCourseToCurriculum(
        StudyProgramCurriculum $curriculum,
        array $data,
    ): StudyProgramCurriculumCourse {
        $courseId = (int) $data['course_id'];

        $alreadyMapped = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('course_id', $courseId)
            ->exists();

        if ($alreadyMapped) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.validation.course_already_mapped'),
            );
        }

        return DB::transaction(static function () use ($curriculum, $courseId, $data): StudyProgramCurriculumCourse {
            return StudyProgramCurriculumCourse::query()->create([
                'study_program_curriculum_id' => $curriculum->getKey(),
                'course_id' => $courseId,
                'semester' => max(1, min(8, (int) ($data['semester'] ?? 1))),
                'min_grade' => trim((string) ($data['min_grade'] ?? 'D')) ?: 'D',
                'is_mandatory' => (bool) ((int) ($data['is_mandatory'] ?? 1)),
                'is_package' => (bool) ((int) ($data['is_package'] ?? 0)),
                'is_active' => true,
            ]);
        });
    }

    /**
     * Update a StudyProgramCurriculumCourse row and sync its prerequisites inside a transaction.
     *
     * @param  array{semester: int|string, min_grade: string, is_mandatory: bool|int|string, is_package: bool|int|string, concentration_id?: int|string|null}  $data
     * @param  list<int|string>  $prerequisiteCourseIds
     */
    public function updateCurriculumCourse(
        StudyProgramCurriculumCourse $item,
        array $data,
        array $prerequisiteCourseIds = [],
    ): StudyProgramCurriculumCourse {
        $validPrereqIds = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $item->study_program_curriculum_id)
            ->where('course_id', '!=', $item->course_id)
            ->whereIn('course_id', array_map('intval', $prerequisiteCourseIds))
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $concentrationId = filled($data['concentration_id'] ?? null)
            ? (int) $data['concentration_id']
            : null;

        return DB::transaction(static function () use ($item, $data, $concentrationId, $validPrereqIds): StudyProgramCurriculumCourse {
            $item->update([
                'semester' => max(1, min(8, (int) ($data['semester'] ?? $item->semester))),
                'min_grade' => trim((string) ($data['min_grade'] ?? $item->min_grade)) ?: 'D',
                'is_mandatory' => (bool) ((int) ($data['is_mandatory'] ?? 1)),
                'is_package' => (bool) ((int) ($data['is_package'] ?? 0)),
                'concentration_id' => $concentrationId,
            ]);

            $item->prerequisites()->sync($validPrereqIds);

            return $item->refresh();
        });
    }

    /**
     * Save full Mata Kuliah Kurikulum detail (core attributes, structured prerequisites with
     * requirement_type & min_grade, and multiple study concentrations) inside a transaction.
     *
     * @param  array{semester: int|string, min_grade: string, is_mandatory: bool|int|string, is_package: bool|int|string, topic?: string|null, basic_competency?: string|null, min_credits?: int|string|null}  $attributes
     * @param  array<int, array{prerequisite_course_id?: int|string|null, requirement_type?: string|null, min_grade?: string|null}>  $prerequisiteRows
     * @param  list<int|string>  $concentrationIds
     */
    public function saveCurriculumCourseDetail(
        StudyProgramCurriculumCourse $item,
        array $attributes,
        array $prerequisiteRows = [],
        array $concentrationIds = [],
    ): StudyProgramCurriculumCourse {
        $allowedPrereqCourseIds = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $item->study_program_curriculum_id)
            ->where('course_id', '!=', $item->course_id)
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->flip()
            ->all();

        $allowedTypes = array_keys(StudyProgramCurriculumCoursePrerequisite::requirementTypeOptions());
        $normalizedPrereqs = [];

        foreach ($prerequisiteRows as $row) {
            $prereqCourseId = (int) ($row['prerequisite_course_id'] ?? 0);

            if ($prereqCourseId <= 0 || ! array_key_exists($prereqCourseId, $allowedPrereqCourseIds)) {
                continue;
            }

            if (array_key_exists($prereqCourseId, $normalizedPrereqs)) {
                continue;
            }

            $type = trim((string) ($row['requirement_type'] ?? StudyProgramCurriculumCoursePrerequisite::TYPE_PASSED));
            if (! in_array($type, $allowedTypes, true)) {
                $type = StudyProgramCurriculumCoursePrerequisite::TYPE_PASSED;
            }

            $minGrade = trim((string) ($row['min_grade'] ?? ''));

            $normalizedPrereqs[$prereqCourseId] = [
                'prerequisite_course_id' => $prereqCourseId,
                'requirement_type' => $type,
                'min_grade' => $minGrade !== '' ? $minGrade : null,
            ];
        }

        $rawConcentrationIds = array_values(array_unique(array_filter(
            array_map('intval', $concentrationIds),
            static fn (int $id): bool => $id > 0,
        )));

        $validConcentrationIds = ($rawConcentrationIds !== [] && Schema::hasTable('ref_study_concentrations'))
            ? RefStudyConcentration::query()
                ->whereIn('id', $rawConcentrationIds)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all()
            : [];

        $topic = trim((string) ($attributes['topic'] ?? ''));
        $basicCompetency = trim((string) ($attributes['basic_competency'] ?? ''));
        $minCredits = filled($attributes['min_credits'] ?? null)
            ? max(0, (int) $attributes['min_credits'])
            : null;

        return DB::transaction(static function () use ($item, $attributes, $topic, $basicCompetency, $minCredits, $normalizedPrereqs, $validConcentrationIds): StudyProgramCurriculumCourse {
            $item->update([
                'semester' => max(1, min(8, (int) ($attributes['semester'] ?? $item->semester))),
                'min_grade' => trim((string) ($attributes['min_grade'] ?? $item->min_grade)) ?: 'D',
                'is_mandatory' => (bool) ((int) ($attributes['is_mandatory'] ?? 1)),
                'is_package' => (bool) ((int) ($attributes['is_package'] ?? 0)),
                'topic' => $topic !== '' ? $topic : null,
                'basic_competency' => $basicCompetency !== '' ? $basicCompetency : null,
                'min_credits' => $minCredits,
                'concentration_id' => $validConcentrationIds[0] ?? null,
            ]);

            $item->prerequisiteItems()->delete();

            foreach ($normalizedPrereqs as $prereqData) {
                StudyProgramCurriculumCoursePrerequisite::query()->create([
                    'study_program_curriculum_course_id' => $item->getKey(),
                    'prerequisite_course_id' => $prereqData['prerequisite_course_id'],
                    'requirement_type' => $prereqData['requirement_type'],
                    'min_grade' => $prereqData['min_grade'],
                ]);
            }

            $item->concentrations()->sync($validConcentrationIds);

            return $item->refresh();
        });
    }

    /**
     * Permanently delete a mapped course row from a curriculum inside a transaction.
     */
    public function deleteCurriculumCourse(StudyProgramCurriculumCourse $item): void
    {
        DB::transaction(static function () use ($item): void {
            $item->prerequisites()->detach();
            $item->concentrations()->detach();
            $item->delete();
        });
    }

    /**
     * Toggle active/inactive status for a single StudyProgramCurriculumCourse inside a transaction.
     */
    public function setCourseActiveStatus(
        StudyProgramCurriculumCourse $item,
        bool $isActive,
    ): StudyProgramCurriculumCourse {
        return DB::transaction(static function () use ($item, $isActive): StudyProgramCurriculumCourse {
            $item->update(['is_active' => $isActive]);

            return $item->refresh();
        });
    }

    /**
     * Copy all active StudyProgramCurriculumCourse rows for a study program from one curriculum year
     * to another inside a transaction. Matching courses must already exist in the target curriculum year
     * (matched by normalized code prioritizing same study_program_id, then is_mku = true); missing
     * target courses are skipped and counted in missing_courses, while already-mapped courses are skipped.
     *
     * @return array{copied: int, skipped: int, missing_courses: int, target_curriculum_id: int}
     */
    public function copyCurriculumCourses(
        int $studyProgramId,
        string $sourceYear,
        string $targetYear,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if ($sourceYear === '' || $targetYear === '' || $sourceYear === $targetYear) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.validation.different_years'),
            );
        }

        return DB::transaction(static function () use ($studyProgramId, $sourceYear, $targetYear): array {
            $sourceCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $studyProgramId)
                ->where('curriculum_year', $sourceYear)
                ->first();

            $targetCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->firstOrCreate([
                    'study_program_id' => $studyProgramId,
                    'curriculum_year' => $targetYear,
                ]);

            if (! $sourceCurriculum instanceof StudyProgramCurriculum) {
                return [
                    'copied' => 0,
                    'skipped' => 0,
                    'missing_courses' => 0,
                    'target_curriculum_id' => (int) $targetCurriculum->getKey(),
                ];
            }

            $sourceItems = StudyProgramCurriculumCourse::query()
                ->with(['course', 'prerequisites', 'concentrations'])
                ->where('study_program_curriculum_id', $sourceCurriculum->getKey())
                ->where('is_active', true)
                ->orderBy('semester')
                ->orderBy('id')
                ->get();

            if ($sourceItems->isEmpty()) {
                return [
                    'copied' => 0,
                    'skipped' => 0,
                    'missing_courses' => 0,
                    'target_curriculum_id' => (int) $targetCurriculum->getKey(),
                ];
            }

            $targetCoursesByCode = Course::query()
                ->withoutUnitScope()
                ->where('curriculum_year', $targetYear)
                ->get()
                ->groupBy(static fn (Course $course): string => mb_strtolower(trim((string) $course->code)));

            $resolveTargetCourse = static function (string $code) use ($targetCoursesByCode, $studyProgramId): ?Course {
                $normalized = mb_strtolower(trim($code));
                $candidates = $targetCoursesByCode->get($normalized);

                if (! $candidates instanceof Collection || $candidates->isEmpty()) {
                    return null;
                }

                $sameProgram = $candidates->first(
                    static fn (Course $course): bool => (int) $course->study_program_id === $studyProgramId,
                );

                if ($sameProgram instanceof Course) {
                    return $sameProgram;
                }

                $mkuCourse = $candidates->first(
                    static fn (Course $course): bool => (bool) $course->is_mku,
                );

                if ($mkuCourse instanceof Course) {
                    return $mkuCourse;
                }

                $fallback = $candidates->first();

                return $fallback instanceof Course ? $fallback : null;
            };

            $existingTargetCourseIds = StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $targetCurriculum->getKey())
                ->pluck('course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();

            $copied = 0;
            $skipped = 0;
            $missingCourses = 0;
            $copiedWithPrereqs = [];

            foreach ($sourceItems as $sourceItem) {
                $sourceCourse = $sourceItem->course;

                if (! $sourceCourse instanceof Course) {
                    $missingCourses++;

                    continue;
                }

                $targetCourse = $resolveTargetCourse((string) $sourceCourse->code);

                if (! $targetCourse instanceof Course) {
                    $missingCourses++;

                    continue;
                }

                $targetCourseId = (int) $targetCourse->getKey();

                if (array_key_exists($targetCourseId, $existingTargetCourseIds)) {
                    $skipped++;

                    continue;
                }

                $createdItem = StudyProgramCurriculumCourse::query()->create([
                    'study_program_curriculum_id' => $targetCurriculum->getKey(),
                    'course_id' => $targetCourseId,
                    'semester' => $sourceItem->semester,
                    'min_grade' => $sourceItem->min_grade,
                    'is_mandatory' => $sourceItem->is_mandatory,
                    'is_package' => $sourceItem->is_package,
                    'topic' => $sourceItem->topic,
                    'basic_competency' => $sourceItem->basic_competency,
                    'min_credits' => $sourceItem->min_credits,
                    'concentration_id' => $sourceItem->concentration_id,
                    'is_active' => true,
                ]);

                $sourceConcentrationIds = $sourceItem->concentrations
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();

                if ($sourceConcentrationIds !== []) {
                    $createdItem->concentrations()->sync($sourceConcentrationIds);
                }

                $existingTargetCourseIds[$targetCourseId] = true;
                $copied++;

                if ($sourceItem->prerequisites->isNotEmpty()) {
                    $copiedWithPrereqs[] = [
                        'target_item' => $createdItem,
                        'prereqs' => $sourceItem->prerequisites
                            ->map(static fn (Course $prereq): array => [
                                'code' => (string) $prereq->code,
                                'requirement_type' => (string) ($prereq->pivot?->requirement_type ?: StudyProgramCurriculumCoursePrerequisite::TYPE_PASSED),
                                'min_grade' => $prereq->pivot?->min_grade,
                            ])
                            ->all(),
                    ];
                }
            }

            foreach ($copiedWithPrereqs as $entry) {
                /** @var StudyProgramCurriculumCourse $targetItem */
                $targetItem = $entry['target_item'];
                $syncPayload = [];

                foreach ($entry['prereqs'] as $prereqInfo) {
                    $matchedPrereq = $resolveTargetCourse($prereqInfo['code']);

                    if (
                        $matchedPrereq instanceof Course
                        && (int) $matchedPrereq->getKey() !== (int) $targetItem->course_id
                        && array_key_exists((int) $matchedPrereq->getKey(), $existingTargetCourseIds)
                    ) {
                        $syncPayload[(int) $matchedPrereq->getKey()] = [
                            'requirement_type' => $prereqInfo['requirement_type'],
                            'min_grade' => $prereqInfo['min_grade'],
                        ];
                    }
                }

                if ($syncPayload !== []) {
                    $targetItem->prerequisites()->sync($syncPayload);
                }
            }

            return [
                'copied' => $copied,
                'skipped' => $skipped,
                'missing_courses' => $missingCourses,
                'target_curriculum_id' => (int) $targetCurriculum->getKey(),
            ];
        });
    }

    /**
     * Bulk deactivate selected curriculum courses (sets is_active = false) inside a transaction.
     *
     * @param  list<int|string>  $curriculumCourseIds
     */
    public function deactivateCourses(
        StudyProgramCurriculum $curriculum,
        array $curriculumCourseIds,
    ): int {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $curriculumCourseIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(static function () use ($curriculum, $ids): int {
            return StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('is_active', true)
                ->whereIn('id', $ids)
                ->update(['is_active' => false]);
        });
    }

    /**
     * Reactivate a deactivated curriculum course (sets is_active = true) cleanly.
     */
    public function reactivateCourse(StudyProgramCurriculumCourse $item): void
    {
        DB::transaction(static function () use ($item): void {
            $item->update(['is_active' => true]);
        });
    }

    /**
     * Build logic-free ViewModel payload for the compact Curriculum Summary Header strip.
     *
     * @return array{
     *     labels: array{program_code: string, study_program: string, curriculum_year: string},
     *     summary: array{program_code: string, study_program: string, curriculum_year: string}
     * }
     */
    public function buildSummaryStripData(StudyProgramCurriculum $curriculum): array
    {
        $curriculum->loadMissing('studyProgram');

        return [
            'labels' => [
                'program_code' => __('academic.curriculum_management.study_program_curricula.summary.program_code'),
                'study_program' => __('academic.curriculum_management.study_program_curricula.summary.study_program'),
                'curriculum_year' => __('academic.curriculum_management.study_program_curricula.summary.curriculum_year'),
            ],
            'summary' => [
                'program_code' => (string) ($curriculum->studyProgram?->code ?: '-'),
                'study_program' => (string) ($curriculum->studyProgram?->formatted_name ?: '-'),
                'curriculum_year' => (string) $curriculum->curriculum_year,
            ],
        ];
    }

    /**
     * Pre-compute Semester 1..8 active course tables for zero-@php Blade rendering.
     *
     * @return list<array{
     *     semester: int,
     *     heading: string,
     *     has_courses: bool,
     *     row_ids: list<int>,
     *     total_credits_display: string,
     *     rows: list<array{
     *         id: int,
     *         no: int,
     *         code: string,
     *         name: string,
     *         credits_display: string,
     *         is_mandatory: bool,
     *         status_label: string,
     *         min_grade: string,
     *         prerequisites_display: string,
     *         concentration_display: string
     *     }>
     * }>
     */
    public function buildSemesterGroupsViewData(
        StudyProgramCurriculum $curriculum,
        bool $hideEmpty = false,
    ): array {
        $items = StudyProgramCurriculumCourse::query()
            ->with(['course', 'concentration', 'concentrations', 'prerequisites'])
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->orderBy('semester')
            ->get()
            ->sortBy(static fn (StudyProgramCurriculumCourse $item): string => sprintf(
                '%02d-%s',
                (int) $item->semester,
                mb_strtolower((string) ($item->course?->code ?? '')),
            ))
            ->groupBy('semester');

        $groups = [];

        foreach (StudyProgramCurriculumCourse::SEMESTERS as $semester) {
            /** @var Collection<int, StudyProgramCurriculumCourse> $semesterItems */
            $semesterItems = $items->get($semester, collect());

            if ($hideEmpty && $semesterItems->isEmpty()) {
                continue;
            }

            $rows = [];
            $rowIds = [];
            $totalCredits = 0.0;
            $index = 1;

            foreach ($semesterItems as $item) {
                $course = $item->course;
                $credits = $this->resolveCourseCredits($course);
                $totalCredits += $credits;
                $rowIds[] = (int) $item->getKey();

                $prereqCodes = $item->prerequisites
                    ->pluck('code')
                    ->filter(static fn (mixed $code): bool => filled($code))
                    ->implode(', ');

                $rows[] = [
                    'id' => (int) $item->getKey(),
                    'no' => $index,
                    'code' => (string) ($course?->code ?? '-'),
                    'name' => (string) ($course?->name ?? '-'),
                    'credits_display' => Course::formatDecimalNumber($credits),
                    'is_mandatory' => (bool) $item->is_mandatory,
                    'status_label' => $item->is_mandatory
                        ? __('academic.curriculum_management.study_program_curricula.status.mandatory')
                        : __('academic.curriculum_management.study_program_curricula.status.elective'),
                    'min_grade' => (string) $item->min_grade,
                    'prerequisites_display' => $prereqCodes !== '' ? $prereqCodes : '-',
                    'concentration_display' => $item->concentration_names_display,
                    'detail_url' => StudyProgramCurriculumResource::getUrl('course-detail', [
                        'record' => $curriculum,
                        'curriculumCourse' => $item,
                    ], panel: 'academic'),
                ];

                $index++;
            }

            $groups[] = [
                'semester' => $semester,
                'heading' => __('academic.curriculum_management.study_program_curricula.labels.semester_heading', [
                    'semester' => $semester,
                ]),
                'has_courses' => $rows !== [],
                'row_ids' => $rowIds,
                'total_credits_display' => Course::formatDecimalNumber($totalCredits),
                'rows' => $rows,
            ];
        }

        return $groups;
    }

    /**
     * Pre-compute deactivated curriculum course rows for the Nonaktif tab (zero-@php Blade).
     *
     * @return list<array{
     *     id: int,
     *     no: int,
     *     semester: int,
     *     code: string,
     *     name: string,
     *     credits_display: string,
     *     is_mandatory: bool,
     *     status_label: string,
     *     min_grade: string
     * }>
     */
    public function buildInactiveRowsViewData(StudyProgramCurriculum $curriculum): array
    {
        $items = StudyProgramCurriculumCourse::query()
            ->with('course')
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', false)
            ->orderBy('semester')
            ->get()
            ->sortBy(static fn (StudyProgramCurriculumCourse $item): string => sprintf(
                '%02d-%s',
                (int) $item->semester,
                mb_strtolower((string) ($item->course?->code ?? '')),
            ));

        $rows = [];
        $index = 1;

        foreach ($items as $item) {
            $course = $item->course;
            $credits = $this->resolveCourseCredits($course);

            $rows[] = [
                'id' => (int) $item->getKey(),
                'no' => $index,
                'semester' => (int) $item->semester,
                'code' => (string) ($course?->code ?? '-'),
                'name' => (string) ($course?->name ?? '-'),
                'credits_display' => Course::formatDecimalNumber($credits),
                'is_mandatory' => (bool) $item->is_mandatory,
                'status_label' => $item->is_mandatory
                    ? __('academic.curriculum_management.study_program_curricula.status.mandatory')
                    : __('academic.curriculum_management.study_program_curricula.status.elective'),
                'min_grade' => (string) $item->min_grade,
                'detail_url' => StudyProgramCurriculumResource::getUrl('course-detail', [
                    'record' => $curriculum,
                    'curriculumCourse' => $item,
                ], panel: 'academic'),
            ];

            $index++;
        }

        return $rows;
    }

    /**
     * Build logic-free batch RPS sheet ViewModel for printable Silabus MK (rep-silabus).
     *
     * @return array{
     *     document_title: string,
     *     toolbar_title: string,
     *     print_button: string,
     *     empty_notice: string,
     *     sheets: list<array{report: array<string, mixed>, has_page_break: bool}>
     * }
     */
    public function buildCurriculumRpsBatch(StudyProgramCurriculum $curriculum): array
    {
        $curriculum->loadMissing('studyProgram.faculty');

        $items = $curriculum->activeCourses()
            ->with([
                'prerequisites',
                'course.studyProgram.faculty',
                'course.courseType',
                'course.courseGroup',
                'course.coordinator',
                'course.rpsDevelopers.employee',
                'course.courseLecturers.employee',
                'course.cpls',
                'course.cpmks',
                'course.rps',
                'course.learningPlans.cpmks',
                'course.learningPlans.meetingType',
                'course.evaluationComponents.gradeElement',
                'course.evaluationComponents.children.gradeElement',
            ])
            ->orderBy('semester')
            ->get()
            ->filter(static fn (StudyProgramCurriculumCourse $item): bool => $item->course instanceof Course)
            ->sortBy(static fn (StudyProgramCurriculumCourse $item): string => sprintf(
                '%02d-%s',
                (int) $item->semester,
                mb_strtolower((string) ($item->course?->code ?? '')),
            ))
            ->values();

        $total = $items->count();
        $sheets = [];

        foreach ($items as $index => $item) {
            /** @var Course $course */
            $course = $item->course;

            $prerequisiteLabels = $item->prerequisites
                ->sortBy(static fn (Course $prereq): string => mb_strtolower((string) $prereq->code))
                ->map(static fn (Course $prereq): string => sprintf('%s - %s', $prereq->code, $prereq->name))
                ->values()
                ->all();

            $sheets[] = [
                'report' => $this->courseRpsPrintDataService->buildForCourse(
                    course: $course,
                    overrideSemester: (int) $item->semester,
                    prerequisiteLabels: $prerequisiteLabels,
                    fallbackStudyProgram: $curriculum->studyProgram,
                ),
                'has_page_break' => $index < ($total - 1),
            ];
        }

        $programName = $curriculum->studyProgram?->formatted_name ?: '-';

        return [
            'document_title' => __('academic.curriculum_management.study_program_curricula.print.silabus_page_title', [
                'program' => $programName,
                'year' => $curriculum->curriculum_year,
            ]),
            'toolbar_title' => __('academic.curriculum_management.study_program_curricula.print.silabus_toolbar_title'),
            'print_button' => __('academic.curriculum_management.study_program_curricula.print.print_button'),
            'empty_notice' => __('academic.curriculum_management.study_program_curricula.print.empty_active_courses'),
            'sheets' => $sheets,
        ];
    }

    /**
     * Build logic-free summary strip payload for ViewCurriculumCourse (data_mkkurikulum/detail).
     *
     * @return array<string, mixed>
     */
    public function buildCourseDetailSummaryStripData(
        StudyProgramCurriculum $curriculum,
        StudyProgramCurriculumCourse $item,
    ): array {
        $curriculum->loadMissing('studyProgram');
        $item->loadMissing('course');

        $credits = $this->resolveCourseCredits($item->course);

        return [
            'labels' => [
                'study_program' => __('academic.curriculum_management.study_program_curricula.course_detail.summary.study_program'),
                'curriculum_year' => __('academic.curriculum_management.study_program_curricula.course_detail.summary.curriculum_year'),
                'course_credits' => __('academic.curriculum_management.study_program_curricula.course_detail.summary.course_credits'),
                'course_code' => __('academic.curriculum_management.study_program_curricula.course_detail.summary.course_code'),
                'course_name' => __('academic.curriculum_management.study_program_curricula.course_detail.summary.course_name'),
                'status' => __('academic.curriculum_management.study_program_curricula.course_detail.summary.status'),
            ],
            'summary' => [
                'study_program' => (string) ($curriculum->studyProgram?->formatted_name ?: '-'),
                'curriculum_year' => (string) $curriculum->curriculum_year,
                'course_credits' => sprintf('%s SKS', Course::formatDecimalNumber($credits)),
                'course_code' => (string) ($item->course?->code ?: '-'),
                'course_name' => (string) ($item->course?->name ?: '-'),
                'is_active' => (bool) $item->is_active,
                'status_label' => $item->is_active
                    ? __('academic.curriculum_management.study_program_curricula.tabs.active')
                    : __('academic.curriculum_management.study_program_curricula.tabs.inactive'),
            ],
        ];
    }

    /**
     * Build logic-free View Mode data (2-column attributes, 8-column prerequisites, 2-column concentrations)
     * for ViewCurriculumCourse so Blade requires zero @php blocks.
     *
     * @return array<string, mixed>
     */
    public function buildCourseDetailViewData(
        StudyProgramCurriculum $curriculum,
        StudyProgramCurriculumCourse $item,
    ): array {
        $item->loadMissing([
            'course',
            'concentration',
            'concentrations',
            'prerequisiteItems.prerequisiteCourse',
        ]);

        $prereqCourseIds = $item->prerequisiteItems
            ->pluck('prerequisite_course_id')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $siblingMappingsByCourseId = $prereqCourseIds !== []
            ? StudyProgramCurriculumCourse::query()
                ->with(['concentration', 'concentrations'])
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->whereIn('course_id', $prereqCourseIds)
                ->get()
                ->keyBy('course_id')
            : collect();

        $prerequisiteRows = [];
        $prereqNo = 1;

        foreach ($item->prerequisiteItems as $prereqItem) {
            $prereqCourse = $prereqItem->prerequisiteCourse;
            if (! $prereqCourse instanceof Course) {
                continue;
            }

            /** @var StudyProgramCurriculumCourse|null $siblingMapping */
            $siblingMapping = $siblingMappingsByCourseId->get((int) $prereqCourse->getKey());

            $prerequisiteRows[] = [
                'no' => $prereqNo,
                'code' => (string) $prereqCourse->code,
                'name' => (string) $prereqCourse->name,
                'credits_display' => Course::formatDecimalNumber($this->resolveCourseCredits($prereqCourse)),
                'semester' => $siblingMapping instanceof StudyProgramCurriculumCourse
                    ? (string) ((int) $siblingMapping->semester)
                    : '-',
                'requirement_type_label' => StudyProgramCurriculumCoursePrerequisite::resolveRequirementTypeLabel(
                    $prereqItem->requirement_type,
                ),
                'min_grade' => filled($prereqItem->min_grade) ? (string) $prereqItem->min_grade : '-',
                'concentration_display' => $siblingMapping instanceof StudyProgramCurriculumCourse
                    ? $siblingMapping->concentration_names_display
                    : '-',
            ];

            $prereqNo++;
        }

        $concentrationModels = $item->concentrations->isNotEmpty()
            ? $item->concentrations
            : ($item->concentration instanceof RefStudyConcentration ? collect([$item->concentration]) : collect());

        $concentrationRows = [];
        $concNo = 1;

        foreach ($concentrationModels as $concentration) {
            $concentrationRows[] = [
                'no' => $concNo,
                'name' => (string) $concentration->name,
            ];
            $concNo++;
        }

        return [
            'attributes' => [
                'semester' => (string) ((int) $item->semester),
                'min_grade' => (string) $item->min_grade,
                'is_mandatory' => (bool) $item->is_mandatory,
                'status_label' => $item->is_mandatory
                    ? __('academic.curriculum_management.study_program_curricula.status.mandatory')
                    : __('academic.curriculum_management.study_program_curricula.status.elective'),
                'package_label' => $item->is_package
                    ? __('academic.curriculum_management.study_program_curricula.boolean.yes')
                    : __('academic.curriculum_management.study_program_curricula.boolean.no'),
                'topic' => filled($item->topic) ? (string) $item->topic : '-',
                'basic_competency' => filled($item->basic_competency) ? (string) $item->basic_competency : '-',
                'min_credits' => $item->min_credits !== null ? (string) ((int) $item->min_credits) : '-',
            ],
            'prerequisites' => $prerequisiteRows,
            'concentrations' => $concentrationRows,
        ];
    }

    /**
     * Hydrate Edit Mode form state for ViewCurriculumCourse (attributes, Repeater prerequisites & concentrations).
     *
     * @return array<string, mixed>
     */
    public function buildCourseDetailFormState(StudyProgramCurriculumCourse $item): array
    {
        $item->loadMissing(['prerequisiteItems', 'concentrations']);

        $concentrationIds = $item->concentrations
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($concentrationIds === [] && $item->concentration_id !== null) {
            $concentrationIds = [(int) $item->concentration_id];
        }

        return [
            'semester' => (int) $item->semester,
            'min_grade' => (string) $item->min_grade,
            'is_mandatory' => $item->is_mandatory ? 1 : 0,
            'is_package' => $item->is_package ? 1 : 0,
            'topic' => $item->topic,
            'basic_competency' => $item->basic_competency,
            'min_credits' => $item->min_credits,
            'prerequisite_items' => $item->prerequisiteItems
                ->map(static fn (StudyProgramCurriculumCoursePrerequisite $row): array => [
                    'prerequisite_course_id' => (int) $row->prerequisite_course_id,
                    'requirement_type' => (string) ($row->requirement_type ?: StudyProgramCurriculumCoursePrerequisite::TYPE_PASSED),
                    'min_grade' => $row->min_grade,
                ])
                ->values()
                ->all(),
            'concentration_items' => array_map(
                static fn (int $concentrationId): array => ['concentration_id' => $concentrationId],
                $concentrationIds,
            ),
        ];
    }

    /**
     * Build logic-free ViewModel for printable Laporan Daftar Kurikulum Program Studi (rep-kurikulumprodi).
     *
     * @return array<string, mixed>
     */
    public function buildCurriculumListReport(StudyProgramCurriculum $curriculum, User $printedBy): array
    {
        $curriculum->loadMissing('studyProgram');

        $items = $curriculum->activeCourses()
            ->with(['course', 'concentration', 'concentrations'])
            ->orderBy('semester')
            ->get()
            ->filter(static fn (StudyProgramCurriculumCourse $item): bool => $item->course instanceof Course)
            ->sortBy(static fn (StudyProgramCurriculumCourse $item): string => sprintf(
                '%02d-%s',
                (int) $item->semester,
                mb_strtolower((string) ($item->course?->code ?? '')),
            ))
            ->values();

        $grouped = $items->groupBy('semester');
        $semesterGroups = [];
        $runningNo = 1;
        $grandTotalSks = 0.0;

        foreach ($grouped as $semester => $semesterItems) {
            $rows = [];
            $semesterTotalSks = 0.0;

            foreach ($semesterItems as $item) {
                $credits = $this->resolveCourseCredits($item->course);
                $semesterTotalSks += $credits;
                $grandTotalSks += $credits;

                $rows[] = [
                    'no' => $runningNo.'.',
                    'code' => (string) ($item->course?->code ?? '-'),
                    'name' => (string) ($item->course?->name ?? '-'),
                    'concentration' => $item->concentration_names_display,
                    'credits_display' => Course::formatDecimalNumber($credits),
                    'min_grade' => (string) $item->min_grade,
                    'semester' => (string) ((int) $item->semester),
                    'status_label' => $item->is_mandatory
                        ? __('academic.curriculum_management.study_program_curricula.status.mandatory')
                        : __('academic.curriculum_management.study_program_curricula.status.elective'),
                    'package_label' => $item->is_package
                        ? __('academic.curriculum_management.study_program_curricula.boolean.yes')
                        : __('academic.curriculum_management.study_program_curricula.boolean.no'),
                ];

                $runningNo++;
            }

            $semesterGroups[] = [
                'semester' => (int) $semester,
                'subtotal_sks' => Course::formatDecimalNumber($semesterTotalSks),
                'rows' => $rows,
            ];
        }

        $programName = $curriculum->studyProgram?->formatted_name ?: '-';
        $printedTimestamp = Carbon::now('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y, H:i').' WIB';

        return [
            'document_title' => __('academic.curriculum_management.study_program_curricula.print.curriculum_list_page_title', [
                'program' => $programName,
                'year' => $curriculum->curriculum_year,
            ]),
            'toolbar_title' => __('academic.curriculum_management.study_program_curricula.print.curriculum_list_toolbar_title'),
            'heading' => __('academic.curriculum_management.study_program_curricula.print.curriculum_list_heading'),
            'print_button' => __('academic.curriculum_management.study_program_curricula.print.print_button'),
            'program_name' => $programName,
            'curriculum_year' => (string) $curriculum->curriculum_year,
            'total_sks_display' => sprintf('%s SKS', Course::formatDecimalNumber($grandTotalSks)),
            'has_courses' => $semesterGroups !== [],
            'semester_groups' => $semesterGroups,
            'empty_notice' => __('academic.curriculum_management.study_program_curricula.print.empty_active_courses'),
            'printed_footer' => __('academic.curriculum_management.study_program_curricula.print.printed_footer', [
                'user' => $printedBy->name,
                'timestamp' => $printedTimestamp,
            ]),
            'labels' => [
                'study_program' => __('academic.curriculum_management.study_program_curricula.print.labels.study_program'),
                'curriculum' => __('academic.curriculum_management.study_program_curricula.print.labels.curriculum'),
                'total_sks' => __('academic.curriculum_management.study_program_curricula.print.labels.total_sks'),
                'no' => __('academic.curriculum_management.study_program_curricula.print.columns.no'),
                'code' => __('academic.curriculum_management.study_program_curricula.print.columns.code'),
                'course' => __('academic.curriculum_management.study_program_curricula.print.columns.course'),
                'concentration' => __('academic.curriculum_management.study_program_curricula.print.columns.concentration'),
                'credits' => __('academic.curriculum_management.study_program_curricula.print.columns.credits'),
                'min_grade' => __('academic.curriculum_management.study_program_curricula.print.columns.min_grade'),
                'semester' => __('academic.curriculum_management.study_program_curricula.print.columns.semester'),
                'mandatory_elective' => __('academic.curriculum_management.study_program_curricula.print.columns.mandatory_elective'),
                'is_package' => __('academic.curriculum_management.study_program_curricula.print.columns.is_package'),
                'semester_subtotal' => __('academic.curriculum_management.study_program_curricula.print.semester_subtotal'),
            ],
        ];
    }

    /**
     * Resolve effective numeric credits from a Course model (preferring credits, falling back to total_credits).
     */
    private function resolveCourseCredits(?Course $course): float
    {
        if (! $course instanceof Course) {
            return 0.0;
        }

        $credits = (float) ($course->credits ?? 0);

        return $credits > 0 ? $credits : (float) ($course->total_credits ?? 0);
    }
}
