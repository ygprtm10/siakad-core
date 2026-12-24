<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCplIndicator;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\StudyProgramGraduateProfile;
use App\Models\Academic\UniversityCpl;
use App\Models\User;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum > Manajemen Capaian
 * operations: completion status statistics, Graduate Profile (PL) CRUD & cross-year copy,
 * Study Program CPL & Performance Indicator (IK) CRUD, University CPL (CPL Umum) mapping,
 * and logic-free ViewModels for Blade UI and printable A4 OBE reports.
 */
class OutcomeManagementService
{
    public const CATEGORY_ATTITUDE = 'attitude';

    public const CATEGORY_KNOWLEDGE = 'knowledge';

    public const CATEGORY_GENERAL_SKILL = 'general_skill';

    public const CATEGORY_SPECIFIC_SKILL = 'specific_skill';

    public function __construct(
        private readonly StudyProgramCurriculumService $curriculumService,
        private readonly UniversityProfileSyncService $universityProfileSyncService,
        private readonly CourseRpsPrintDataService $courseRpsPrintDataService,
    ) {}

    /**
     * Return canonical CPL / IK category options keyed by normalized English codes.
     *
     * @return array<string, string>
     */
    public static function cplCategories(): array
    {
        return [
            self::CATEGORY_ATTITUDE => __('academic.curriculum_management.outcome_management.categories.attitude'),
            self::CATEGORY_KNOWLEDGE => __('academic.curriculum_management.outcome_management.categories.knowledge'),
            self::CATEGORY_GENERAL_SKILL => __('academic.curriculum_management.outcome_management.categories.general_skill'),
            self::CATEGORY_SPECIFIC_SKILL => __('academic.curriculum_management.outcome_management.categories.specific_skill'),
        ];
    }

    /**
     * Resolve a human-readable localized category label for a CPL or IK category code.
     */
    public static function resolveCategoryLabel(?string $category): string
    {
        $normalized = trim((string) ($category ?? ''));

        if ($normalized === '') {
            return '-';
        }

        $options = self::cplCategories();

        return $options[$normalized] ?? $normalized;
    }

    /**
     * Compute completion statistics (PL count, CPL count, and CPL -> MK percentage) for a curriculum.
     *
     * @return array{pl_count: int, cpl_count: int, cpl_mk_percentage: int}
     */
    public function computeCompletionStats(StudyProgramCurriculum $curriculum): array
    {
        $plCount = StudyProgramGraduateProfile::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->count();

        $cplIds = StudyProgramCpl::query()
            ->where('study_program_id', $curriculum->study_program_id)
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $cplCount = count($cplIds);

        $activeCourseIds = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $totalActiveCourses = count($activeCourseIds);
        $cplMkPercentage = 0;

        if ($cplCount > 0 && $totalActiveCourses > 0) {
            $mappedActiveCourses = CourseCplMapping::query()
                ->whereIn('course_id', $activeCourseIds)
                ->whereIn('study_program_cpl_id', $cplIds)
                ->distinct('course_id')
                ->count('course_id');

            $cplMkPercentage = min(100, max(0, (int) round(($mappedActiveCourses / $totalActiveCourses) * 100)));
        }

        return [
            'pl_count' => $plCount,
            'cpl_count' => $cplCount,
            'cpl_mk_percentage' => $cplMkPercentage,
        ];
    }

    /**
     * Return available source curriculum years (excluding the target's own year) for Salin Data PL.
     *
     * @return array<string, string>
     */
    public function getCopySourceYearOptions(StudyProgramCurriculum $target): array
    {
        $targetYear = trim((string) $target->curriculum_year);

        $prodiYears = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $target->study_program_id)
            ->where('curriculum_year', '!=', $targetYear)
            ->orderByDesc('curriculum_year')
            ->pluck('curriculum_year')
            ->map(static fn (mixed $year): string => trim((string) $year))
            ->filter(static fn (string $year): bool => $year !== '')
            ->values()
            ->all();

        $systemYears = array_values(array_filter(
            array_keys($this->curriculumService->getCurriculumYearOptions()),
            static fn (string $year): bool => trim($year) !== '' && trim($year) !== $targetYear,
        ));

        $merged = array_values(array_unique(array_merge($prodiYears, $systemYears)));
        usort($merged, static fn (string $a, string $b): int => strnatcmp($b, $a));

        $options = [];

        foreach ($merged as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Copy all Graduate Profiles (PL) from a source curriculum year of the same study program
     * into the target curriculum using updateOrCreate by code inside a transaction.
     *
     * @return array{copied: int, source_found: bool}
     */
    public function copyGraduateProfiles(StudyProgramCurriculum $target, string $sourceYear): array
    {
        $normalizedYear = trim($sourceYear);

        if ($normalizedYear === '' || $normalizedYear === trim((string) $target->curriculum_year)) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.outcome_management.pl.validation.different_source_year'),
            );
        }

        return DB::transaction(static function () use ($target, $normalizedYear): array {
            $sourceCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $target->study_program_id)
                ->where('curriculum_year', $normalizedYear)
                ->first();

            if (! $sourceCurriculum instanceof StudyProgramCurriculum) {
                return [
                    'copied' => 0,
                    'source_found' => false,
                ];
            }

            $sourceProfiles = StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $sourceCurriculum->getKey())
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get();

            if ($sourceProfiles->isEmpty()) {
                return [
                    'copied' => 0,
                    'source_found' => true,
                ];
            }

            $copied = 0;

            foreach ($sourceProfiles as $profile) {
                StudyProgramGraduateProfile::query()->updateOrCreate(
                    [
                        'study_program_curriculum_id' => $target->getKey(),
                        'code' => (string) $profile->code,
                    ],
                    [
                        'name' => (string) $profile->name,
                        'description_id' => (string) $profile->description_id,
                        'description_en' => filled($profile->description_en) ? (string) $profile->description_en : null,
                        'profession' => (string) $profile->profession,
                        'sort_order' => (int) $profile->sort_order,
                    ],
                );

                $copied++;
            }

            return [
                'copied' => $copied,
                'source_found' => true,
            ];
        });
    }

    /**
     * Create a Graduate Profile (PL) record under the given curriculum transactionally.
     *
     * @param  array{code: string, name: string, description_id: string, description_en?: string|null, profession: string}  $data
     */
    public function createGraduateProfile(
        StudyProgramCurriculum $curriculum,
        array $data,
    ): StudyProgramGraduateProfile {
        return DB::transaction(static function () use ($curriculum, $data): StudyProgramGraduateProfile {
            $nextSortOrder = (int) (StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->max('sort_order') ?? 0) + 1;

            return StudyProgramGraduateProfile::query()->create([
                'study_program_curriculum_id' => $curriculum->getKey(),
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'profession' => trim((string) $data['profession']),
                'sort_order' => $nextSortOrder,
            ]);
        });
    }

    /**
     * Update an existing Graduate Profile (PL) record transactionally.
     *
     * @param  array{code: string, name: string, description_id: string, description_en?: string|null, profession: string}  $data
     */
    public function updateGraduateProfile(
        StudyProgramGraduateProfile $profile,
        array $data,
    ): StudyProgramGraduateProfile {
        return DB::transaction(static function () use ($profile, $data): StudyProgramGraduateProfile {
            $profile->update([
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'profession' => trim((string) $data['profession']),
            ]);

            return $profile->refresh();
        });
    }

    /**
     * Delete a Graduate Profile (PL) record transactionally.
     */
    public function deleteGraduateProfile(StudyProgramGraduateProfile $profile): void
    {
        DB::transaction(static function () use ($profile): void {
            $profile->delete();
        });
    }

    /**
     * Create a StudyProgramCpl record scoped to the given curriculum's study program and year.
     *
     * @param  array{code: string, description_id: string, description_en?: string|null, category?: string|null}  $data
     */
    public function createProgramCpl(
        StudyProgramCurriculum $curriculum,
        array $data,
    ): StudyProgramCpl {
        return DB::transaction(static function () use ($curriculum, $data): StudyProgramCpl {
            $code = trim((string) $data['code']);

            $exists = StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->where('code', $code)
                ->exists();

            if ($exists) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.outcome_management.cpl.validation.duplicate_code', [
                        'code' => $code,
                    ]),
                );
            }

            $nextSortOrder = (int) (StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->max('sort_order') ?? 0) + 1;

            return StudyProgramCpl::query()->create([
                'study_program_id' => $curriculum->study_program_id,
                'curriculum_year' => $curriculum->curriculum_year,
                'code' => $code,
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'category' => filled($data['category'] ?? null)
                    ? trim((string) $data['category'])
                    : null,
                'sort_order' => $nextSortOrder,
            ]);
        });
    }

    /**
     * Update an existing StudyProgramCpl record transactionally.
     *
     * @param  array{code: string, description_id: string, description_en?: string|null, category?: string|null}  $data
     */
    public function updateProgramCpl(StudyProgramCpl $cpl, array $data): StudyProgramCpl
    {
        return DB::transaction(static function () use ($cpl, $data): StudyProgramCpl {
            $code = trim((string) $data['code']);

            $duplicate = StudyProgramCpl::query()
                ->where('study_program_id', $cpl->study_program_id)
                ->where('curriculum_year', $cpl->curriculum_year)
                ->where('code', $code)
                ->whereKeyNot($cpl->getKey())
                ->exists();

            if ($duplicate) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.outcome_management.cpl.validation.duplicate_code', [
                        'code' => $code,
                    ]),
                );
            }

            $cpl->update([
                'code' => $code,
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'category' => filled($data['category'] ?? null)
                    ? trim((string) $data['category'])
                    : null,
            ]);

            return $cpl->refresh();
        });
    }

    /**
     * Delete a StudyProgramCpl and its cascading performance indicators and course mappings.
     */
    public function deleteProgramCpl(StudyProgramCpl $cpl): void
    {
        DB::transaction(static function () use ($cpl): void {
            $cpl->delete();
        });
    }

    /**
     * Create a Performance Indicator (IK) row under a StudyProgramCpl transactionally.
     *
     * @param  array{code: string, description_id: string, description_en?: string|null, category?: string|null}  $data
     */
    public function createCplIndicator(
        StudyProgramCpl $cpl,
        array $data,
    ): StudyProgramCplIndicator {
        return DB::transaction(static function () use ($cpl, $data): StudyProgramCplIndicator {
            $code = trim((string) $data['code']);

            $duplicate = StudyProgramCplIndicator::query()
                ->where('study_program_cpl_id', $cpl->getKey())
                ->where('code', $code)
                ->exists();

            if ($duplicate) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.outcome_management.cpl.validation.duplicate_ik_code', [
                        'code' => $code,
                    ]),
                );
            }

            $nextSortOrder = (int) (StudyProgramCplIndicator::query()
                ->where('study_program_cpl_id', $cpl->getKey())
                ->max('sort_order') ?? 0) + 1;

            return StudyProgramCplIndicator::query()->create([
                'study_program_cpl_id' => $cpl->getKey(),
                'code' => $code,
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'category' => filled($data['category'] ?? null)
                    ? trim((string) $data['category'])
                    : null,
                'sort_order' => $nextSortOrder,
            ]);
        });
    }

    /**
     * Update an existing Performance Indicator (IK) record transactionally.
     *
     * @param  array{code: string, description_id: string, description_en?: string|null, category?: string|null}  $data
     */
    public function updateCplIndicator(
        StudyProgramCplIndicator $indicator,
        array $data,
    ): StudyProgramCplIndicator {
        return DB::transaction(static function () use ($indicator, $data): StudyProgramCplIndicator {
            $code = trim((string) $data['code']);

            $duplicate = StudyProgramCplIndicator::query()
                ->where('study_program_cpl_id', $indicator->study_program_cpl_id)
                ->where('code', $code)
                ->whereKeyNot($indicator->getKey())
                ->exists();

            if ($duplicate) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.outcome_management.cpl.validation.duplicate_ik_code', [
                        'code' => $code,
                    ]),
                );
            }

            $indicator->update([
                'code' => $code,
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'category' => filled($data['category'] ?? null)
                    ? trim((string) $data['category'])
                    : null,
            ]);

            return $indicator->refresh();
        });
    }

    /**
     * Delete a Performance Indicator (IK) record transactionally.
     */
    public function deleteCplIndicator(StudyProgramCplIndicator $indicator): void
    {
        DB::transaction(static function () use ($indicator): void {
            $indicator->delete();
        });
    }

    /**
     * Map a StudyProgramCpl to a master UniversityCpl (CPL Umum), replacing its code, description,
     * and optional English description / category transactionally while guarding against duplicate codes.
     */
    public function mapToUniversityCpl(StudyProgramCpl $prodiCpl, UniversityCpl $universityCpl): void
    {
        DB::transaction(static function () use ($prodiCpl, $universityCpl): void {
            $targetCode = trim((string) $universityCpl->code);

            $conflict = StudyProgramCpl::query()
                ->where('study_program_id', $prodiCpl->study_program_id)
                ->where('curriculum_year', $prodiCpl->curriculum_year)
                ->where('code', $targetCode)
                ->whereKeyNot($prodiCpl->getKey())
                ->exists();

            if ($conflict) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.outcome_management.cpl.validation.university_cpl_code_conflict', [
                        'code' => $targetCode,
                    ]),
                );
            }

            $payload = [
                'university_cpl_id' => $universityCpl->getKey(),
                'code' => $targetCode,
                'description_id' => (string) $universityCpl->description_id,
            ];

            if (filled($universityCpl->description_en)) {
                $payload['description_en'] = (string) $universityCpl->description_en;
            }

            if (filled($universityCpl->category)) {
                $payload['category'] = (string) $universityCpl->category;
            }

            $prodiCpl->update($payload);
        });
    }

    /**
     * Build a query for active General CPLs (CPL Umum) eligible for a specific StudyProgramCurriculum:
     * matching the curriculum's year (plus legacy null-year rows) and belonging to either University
     * level (faculty_id IS NULL) or the study program's parent faculty.
     *
     * @return Builder<UniversityCpl>
     */
    public function eligibleGeneralCplsQuery(StudyProgramCurriculum $curriculum): Builder
    {
        $curriculum->loadMissing('studyProgram');
        $year = trim((string) $curriculum->curriculum_year);
        $facultyId = $curriculum->studyProgram?->faculty_id;

        return UniversityCpl::query()
            ->where('is_active', true)
            ->where(static function (Builder $query) use ($year): void {
                $query->where('curriculum_year', $year)
                    ->orWhereNull('curriculum_year');
            })
            ->where(static function (Builder $query) use ($facultyId): void {
                $query->whereNull('faculty_id');

                if ($facultyId !== null) {
                    $query->orWhere('faculty_id', (int) $facultyId);
                }
            });
    }

    /**
     * Add selected master UniversityCpl records into a curriculum's study_program_cpls,
     * skipping any university_cpl_id or code already present in the study program and year.
     *
     * @param  list<int|string>  $universityCplIds
     * @return array{added: int, skipped: int}
     */
    public function addUniversityCpls(StudyProgramCurriculum $curriculum, array $universityCplIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $universityCplIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return [
                'added' => 0,
                'skipped' => 0,
            ];
        }

        return DB::transaction(function () use ($curriculum, $ids): array {
            $universityCpls = $this->eligibleGeneralCplsQuery($curriculum)
                ->whereIn('id', $ids)
                ->orderBy('code')
                ->get();

            $existing = StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->get(['code', 'university_cpl_id']);

            $existingCodes = $existing
                ->map(static fn (StudyProgramCpl $cpl): string => mb_strtolower(trim((string) $cpl->code)))
                ->flip()
                ->all();

            $existingUniversityIds = $existing
                ->pluck('university_cpl_id')
                ->filter(static fn (mixed $id): bool => $id !== null)
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();

            $nextSortOrder = (int) (StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->max('sort_order') ?? 0) + 1;

            $added = 0;
            $skipped = 0;

            foreach ($universityCpls as $uCpl) {
                $uCplId = (int) $uCpl->getKey();
                $normalizedCode = mb_strtolower(trim((string) $uCpl->code));

                if (
                    array_key_exists($uCplId, $existingUniversityIds)
                    || array_key_exists($normalizedCode, $existingCodes)
                ) {
                    $skipped++;

                    continue;
                }

                StudyProgramCpl::query()->create([
                    'study_program_id' => $curriculum->study_program_id,
                    'curriculum_year' => $curriculum->curriculum_year,
                    'code' => trim((string) $uCpl->code),
                    'description_id' => (string) $uCpl->description_id,
                    'description_en' => filled($uCpl->description_en) ? (string) $uCpl->description_en : null,
                    'category' => filled($uCpl->category) ? (string) $uCpl->category : null,
                    'university_cpl_id' => $uCplId,
                    'sort_order' => $nextSortOrder++,
                ]);

                $existingUniversityIds[$uCplId] = true;
                $existingCodes[$normalizedCode] = true;
                $added++;
            }

            return [
                'added' => $added,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Copy StudyProgramCpl records and their child StudyProgramCplIndicator (IK) rows from another
     * curriculum year of the same study program into the target curriculum, skipping existing codes.
     *
     * @return array{copied_cpls: int, copied_iks: int, skipped_cpls: int, source_found: bool}
     */
    public function copyCurriculumCpls(StudyProgramCurriculum $target, string $sourceYear): array
    {
        $normalizedYear = trim($sourceYear);

        if ($normalizedYear === '' || $normalizedYear === trim((string) $target->curriculum_year)) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.outcome_management.cpl.validation.different_source_year'),
            );
        }

        return DB::transaction(static function () use ($target, $normalizedYear): array {
            $sourceCpls = StudyProgramCpl::query()
                ->where('study_program_id', $target->study_program_id)
                ->where('curriculum_year', $normalizedYear)
                ->with('indicators')
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get();

            if ($sourceCpls->isEmpty()) {
                return [
                    'copied_cpls' => 0,
                    'copied_iks' => 0,
                    'skipped_cpls' => 0,
                    'source_found' => false,
                ];
            }

            $existingCodes = StudyProgramCpl::query()
                ->where('study_program_id', $target->study_program_id)
                ->where('curriculum_year', $target->curriculum_year)
                ->pluck('code')
                ->map(static fn (mixed $code): string => mb_strtolower(trim((string) $code)))
                ->flip()
                ->all();

            $nextSortOrder = (int) (StudyProgramCpl::query()
                ->where('study_program_id', $target->study_program_id)
                ->where('curriculum_year', $target->curriculum_year)
                ->max('sort_order') ?? 0) + 1;

            $copiedCpls = 0;
            $copiedIks = 0;
            $skippedCpls = 0;

            foreach ($sourceCpls as $sourceCpl) {
                $normalizedCode = mb_strtolower(trim((string) $sourceCpl->code));

                if (array_key_exists($normalizedCode, $existingCodes)) {
                    $skippedCpls++;

                    continue;
                }

                $createdCpl = StudyProgramCpl::query()->create([
                    'study_program_id' => $target->study_program_id,
                    'curriculum_year' => $target->curriculum_year,
                    'code' => (string) $sourceCpl->code,
                    'description_id' => (string) $sourceCpl->description_id,
                    'description_en' => filled($sourceCpl->description_en) ? (string) $sourceCpl->description_en : null,
                    'category' => filled($sourceCpl->category) ? (string) $sourceCpl->category : null,
                    'university_cpl_id' => $sourceCpl->university_cpl_id,
                    'sort_order' => $nextSortOrder++,
                ]);

                $existingCodes[$normalizedCode] = true;
                $copiedCpls++;

                foreach ($sourceCpl->indicators as $indicator) {
                    StudyProgramCplIndicator::query()->create([
                        'study_program_cpl_id' => $createdCpl->getKey(),
                        'code' => (string) $indicator->code,
                        'description_id' => (string) $indicator->description_id,
                        'description_en' => filled($indicator->description_en) ? (string) $indicator->description_en : null,
                        'category' => filled($indicator->category) ? (string) $indicator->category : null,
                        'sort_order' => (int) $indicator->sort_order,
                    ]);

                    $copiedIks++;
                }
            }

            return [
                'copied_cpls' => $copiedCpls,
                'copied_iks' => $copiedIks,
                'skipped_cpls' => $skippedCpls,
                'source_found' => true,
            ];
        });
    }

    /**
     * Build the logic-free CPL -> Course Mapping matrix payload for ManageCurriculumCplCourseMapping.
     *
     * @return array{
     *     cpls: list<array{id: int, code: string, description_id: string, mapped_active_count: int, is_unmapped: bool}>,
     *     active_courses: list<array{curriculum_course_id: int, course_id: int, semester: int, code: string, name: string, credits: string, is_mku: bool, course_url: string}>,
     *     inactive_courses: list<array{curriculum_course_id: int, course_id: int, semester: int, code: string, name: string, credits: string, is_mku: bool, course_url: string}>,
     *     mapped_lookup: array<int, array<int, bool>>,
     *     editable_matrix: array<int, array<int, bool>>,
     *     has_unmapped_cpl: bool,
     *     has_editable_active_courses: bool
     * }
     */
    public function buildCplCourseMappingData(StudyProgramCurriculum $curriculum): array
    {
        $cplsCollection = $curriculum->programCplsQuery()->get();
        $cplIds = $cplsCollection
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $allItems = StudyProgramCurriculumCourse::query()
            ->with(['course' => static fn ($query) => $query->withoutUnitScope()])
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->get()
            ->filter(static fn (StudyProgramCurriculumCourse $item): bool => $item->course instanceof Course)
            ->sortBy(static fn (StudyProgramCurriculumCourse $item): string => sprintf(
                '%02d-%s',
                (int) $item->semester,
                mb_strtolower(trim((string) $item->course?->code)),
            ))
            ->values();

        $allCourseIds = $allItems
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $mappedLookup = [];

        if ($allCourseIds !== [] && $cplIds !== []) {
            CourseCplMapping::query()
                ->whereIn('course_id', $allCourseIds)
                ->whereIn('study_program_cpl_id', $cplIds)
                ->get(['course_id', 'study_program_cpl_id'])
                ->each(static function (CourseCplMapping $mapping) use (&$mappedLookup): void {
                    $mappedLookup[(int) $mapping->course_id][(int) $mapping->study_program_cpl_id] = true;
                });
        }

        $activeCourses = [];
        $inactiveCourses = [];
        $editableMatrix = [];
        $activeMappedCountByCpl = array_fill_keys($cplIds, 0);
        $hasEditableActiveCourses = false;

        foreach ($allItems as $item) {
            /** @var Course $course */
            $course = $item->course;
            $courseId = (int) $course->getKey();
            $isMku = (bool) $course->is_mku;

            $row = [
                'curriculum_course_id' => (int) $item->getKey(),
                'course_id' => $courseId,
                'semester' => (int) $item->semester,
                'code' => (string) $course->code,
                'name' => (string) $course->name,
                'credits' => $course->formatted_credits,
                'is_mku' => $isMku,
                'course_url' => CourseResource::getUrl('cpl-mapping', ['record' => $courseId], panel: 'academic'),
            ];

            if ((bool) $item->is_active) {
                $activeCourses[] = $row;

                foreach ($cplIds as $cplId) {
                    if (! empty($mappedLookup[$courseId][$cplId])) {
                        $activeMappedCountByCpl[$cplId] = ($activeMappedCountByCpl[$cplId] ?? 0) + 1;
                    }
                }

                if (! $isMku) {
                    $hasEditableActiveCourses = true;
                    $editableMatrix[$courseId] = [];

                    foreach ($cplIds as $cplId) {
                        $editableMatrix[$courseId][$cplId] = ! empty($mappedLookup[$courseId][$cplId]);
                    }
                }
            } else {
                $inactiveCourses[] = $row;
            }
        }

        $hasUnmappedCpl = false;
        $cpls = [];

        foreach ($cplsCollection as $cpl) {
            $cplId = (int) $cpl->getKey();
            $mappedActiveCount = (int) ($activeMappedCountByCpl[$cplId] ?? 0);
            $isUnmapped = $mappedActiveCount === 0;

            if ($isUnmapped) {
                $hasUnmappedCpl = true;
            }

            $cpls[] = [
                'id' => $cplId,
                'code' => (string) $cpl->code,
                'description_id' => (string) $cpl->description_id,
                'mapped_active_count' => $mappedActiveCount,
                'is_unmapped' => $isUnmapped,
            ];
        }

        return [
            'cpls' => $cpls,
            'active_courses' => $activeCourses,
            'inactive_courses' => $inactiveCourses,
            'mapped_lookup' => $mappedLookup,
            'editable_matrix' => $editableMatrix,
            'has_unmapped_cpl' => $hasUnmappedCpl,
            'has_editable_active_courses' => $hasEditableActiveCourses,
        ];
    }

    /**
     * Save editable active non-MKU course -> CPL matrix selections into course_cpl_mappings
     * inside a single DB transaction while leaving MKU and inactive courses untouched.
     *
     * @param  array<int|string, array<int|string, mixed>>  $matrix
     */
    public function saveCplCourseMappings(StudyProgramCurriculum $curriculum, array $matrix): int
    {
        return DB::transaction(static function () use ($curriculum, $matrix): int {
            $validCplIds = StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            if ($validCplIds === []) {
                return 0;
            }

            $editableCourseIds = StudyProgramCurriculumCourse::query()
                ->join('academic_courses', 'academic_courses.id', '=', 'study_program_curriculum_courses.course_id')
                ->where('study_program_curriculum_courses.study_program_curriculum_id', $curriculum->getKey())
                ->where('study_program_curriculum_courses.is_active', true)
                ->where('academic_courses.is_mku', false)
                ->pluck('study_program_curriculum_courses.course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($editableCourseIds === []) {
                return 0;
            }

            CourseCplMapping::query()
                ->whereIn('course_id', $editableCourseIds)
                ->whereIn('study_program_cpl_id', $validCplIds)
                ->delete();

            $savedCount = 0;
            $validCplLookup = array_flip($validCplIds);

            foreach ($editableCourseIds as $courseId) {
                $rowState = $matrix[$courseId] ?? $matrix[(string) $courseId] ?? [];

                if (! is_array($rowState)) {
                    continue;
                }

                foreach ($rowState as $rawCplId => $isChecked) {
                    $cplId = (int) $rawCplId;

                    if (! filter_var($isChecked, FILTER_VALIDATE_BOOL) || ! array_key_exists($cplId, $validCplLookup)) {
                        continue;
                    }

                    CourseCplMapping::query()->firstOrCreate([
                        'course_id' => $courseId,
                        'study_program_cpl_id' => $cplId,
                    ]);

                    $savedCount++;
                }
            }

            $coursesWithAnyCpl = CourseCplMapping::query()
                ->whereIn('course_id', $editableCourseIds)
                ->distinct('course_id')
                ->pluck('course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();

            foreach ($editableCourseIds as $courseId) {
                Course::query()
                    ->withoutUnitScope()
                    ->whereKey($courseId)
                    ->update([
                        'has_cpl' => array_key_exists($courseId, $coursesWithAnyCpl),
                    ]);
            }

            return $savedCount;
        });
    }

    /**
     * Build the logic-free hierarchical CPL + IK payload for ManageCurriculumCpls Blade rendering.
     *
     * @return list<array{
     *     id: int,
     *     code: string,
     *     description_id: string,
     *     description_en: ?string,
     *     category: ?string,
     *     category_label: string,
     *     is_mapped_to_university: bool,
     *     university_cpl_id: ?int,
     *     university_cpl_code: ?string,
     *     indicators: list<array{
     *         id: int,
     *         code: string,
     *         description_id: string,
     *         description_en: ?string,
     *         category: ?string,
     *         category_label: string
     *     }>
     * }>
     */
    public function buildCplHierarchyData(StudyProgramCurriculum $curriculum): array
    {
        return $curriculum->programCplsQuery()
            ->with(['indicators', 'universityCpl'])
            ->get()
            ->map(static fn (StudyProgramCpl $cpl): array => [
                'id' => (int) $cpl->getKey(),
                'code' => (string) $cpl->code,
                'description_id' => (string) $cpl->description_id,
                'description_en' => filled($cpl->description_en) ? (string) $cpl->description_en : null,
                'category' => filled($cpl->category) ? (string) $cpl->category : null,
                'category_label' => self::resolveCategoryLabel($cpl->category),
                'is_mapped_to_university' => $cpl->university_cpl_id !== null,
                'university_cpl_id' => $cpl->university_cpl_id !== null ? (int) $cpl->university_cpl_id : null,
                'university_cpl_code' => $cpl->universityCpl?->code,
                'indicators' => $cpl->indicators
                    ->map(static fn (StudyProgramCplIndicator $indicator): array => [
                        'id' => (int) $indicator->getKey(),
                        'code' => (string) $indicator->code,
                        'description_id' => (string) $indicator->description_id,
                        'description_en' => filled($indicator->description_en) ? (string) $indicator->description_en : null,
                        'category' => filled($indicator->category) ? (string) $indicator->category : null,
                        'category_label' => self::resolveCategoryLabel($indicator->category),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Build the logic-free General CPL (CPL Umum) modal dataset scoped to a StudyProgramCurriculum
     * (matching curriculum_year + legacy null-year rows, University level + prodi's parent Faculty)
     * and grouped cleanly by Tingkat CPL (University name first, then Faculty name).
     *
     * @return array{
     *     university_name: string,
     *     groups: list<array{
     *         label: string,
     *         is_faculty: bool,
     *         items: list<array{
     *             id: int,
     *             code: string,
     *             description_id: string,
     *             description_en: ?string,
     *             target_score_display: string,
     *             category_label: string,
     *             level_label: string
     *         }>
     *     }>,
     *     items: list<array{
     *         id: int,
     *         code: string,
     *         description_id: string,
     *         description_en: ?string,
     *         target_score_display: string,
     *         category_label: string,
     *         level_label: string
     *     }>
     * }
     */
    public function buildUniversityCplModalData(?StudyProgramCurriculum $curriculum = null): array
    {
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campusSettings = app(CampusSettings::class);
        $universityName = trim((string) ($university->name ?: $campusSettings->institution_name ?: __('academic.curriculum_management.outcome_management.cpl.map_modal.default_university')));

        $query = $curriculum instanceof StudyProgramCurriculum
            ? $this->eligibleGeneralCplsQuery($curriculum)
            : UniversityCpl::query()->where('is_active', true);

        $records = $query
            ->with('faculty')
            ->orderByRaw('CASE WHEN faculty_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('code')
            ->get();

        $universityItems = [];
        $facultyBuckets = [];
        $flatItems = [];

        foreach ($records as $cpl) {
            $levelLabel = $cpl->faculty_id === null
                ? $universityName
                : trim((string) ($cpl->faculty?->name ?: $universityName));

            $row = [
                'id' => (int) $cpl->getKey(),
                'code' => (string) $cpl->code,
                'description_id' => (string) $cpl->description_id,
                'description_en' => filled($cpl->description_en) ? (string) $cpl->description_en : null,
                'target_score_display' => number_format((float) $cpl->target_score, 2, ',', '.'),
                'category_label' => self::resolveCategoryLabel($cpl->category),
                'level_label' => $levelLabel,
            ];

            $flatItems[] = $row;

            if ($cpl->faculty_id === null) {
                $universityItems[] = $row;
            } else {
                $facultyKey = (string) $cpl->faculty_id;

                if (! isset($facultyBuckets[$facultyKey])) {
                    $facultyBuckets[$facultyKey] = [
                        'label' => $levelLabel,
                        'is_faculty' => true,
                        'items' => [],
                    ];
                }

                $facultyBuckets[$facultyKey]['items'][] = $row;
            }
        }

        $groups = [];

        if ($universityItems !== []) {
            $groups[] = [
                'label' => $universityName,
                'is_faculty' => false,
                'items' => $universityItems,
            ];
        }

        uasort($facultyBuckets, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

        foreach ($facultyBuckets as $facultyGroup) {
            $groups[] = $facultyGroup;
        }

        return [
            'university_name' => $universityName,
            'groups' => $groups,
            'items' => $flatItems,
        ];
    }

    /**
     * Build the complete logic-free ViewModel payload for the printable A4 OBE report (rep-printoutobe).
     *
     * @param  list<int>  $curriculumIds
     * @return array<string, mixed>
     */
    public function buildObeReportData(array $curriculumIds, User $user): array
    {
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campusSettings = app(CampusSettings::class);

        $logoUrl = $this->courseRpsPrintDataService->resolveLogoUrl(
            $university->logo_path ?? $campusSettings->logo_path ?? null,
        );

        $universityName = strtoupper(trim((string) ($university->name ?: $campusSettings->institution_name ?: 'UNIVERSITAS')));
        $universityAddress = trim((string) ($university->address ?: $campusSettings->address ?: ''));
        $contactParts = array_values(array_filter([
            filled($university->phone ?? $campusSettings->phone ?? null)
                ? __('academic.curriculum_management.outcome_management.report.phone_prefix').' '.trim((string) ($university->phone ?? $campusSettings->phone))
                : null,
            filled($university->email ?? $campusSettings->email ?? null)
                ? trim((string) ($university->email ?? $campusSettings->email))
                : null,
            filled($university->website ?? $campusSettings->website ?? null)
                ? trim((string) ($university->website ?? $campusSettings->website))
                : null,
        ]));

        $curricula = [];

        if ($curriculumIds !== []) {
            $records = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty', 'graduateProfiles'])
                ->whereIn('id', $curriculumIds)
                ->get()
                ->filter(static fn (StudyProgramCurriculum $record): bool => $user->hasFullUnitAccess()
                    || $user->canAccessStudyProgram((int) $record->study_program_id))
                ->sortBy(static fn (StudyProgramCurriculum $record): int => (int) array_search((int) $record->getKey(), $curriculumIds, true))
                ->values();

            foreach ($records as $curriculum) {
                $curricula[] = $this->buildSingleCurriculumReportSection($curriculum);
            }
        }

        $printedAt = Carbon::now()->locale(app()->getLocale())->translatedFormat('d F Y, H:i');

        return [
            'document_title' => __('academic.curriculum_management.outcome_management.report.document_title'),
            'toolbar_title' => __('academic.curriculum_management.outcome_management.report.toolbar_title'),
            'print_button' => __('academic.curriculum_management.outcome_management.report.print_button'),
            'heading' => __('academic.curriculum_management.outcome_management.report.heading'),
            'logo_url' => $logoUrl,
            'university_name' => $universityName,
            'university_address' => $universityAddress !== '' ? $universityAddress : null,
            'university_contact' => $contactParts !== [] ? implode(' | ', $contactParts) : null,
            'has_records' => $curricula !== [],
            'empty_selection_notice' => __('academic.curriculum_management.outcome_management.report.empty_selection_notice'),
            'curricula' => $curricula,
            'printed_footer' => __('academic.curriculum_management.outcome_management.report.printed_footer', [
                'user' => $user->name,
                'date' => $printedAt,
            ]),
            'labels' => [
                'program_code' => __('academic.curriculum_management.outcome_management.report.labels.program_code'),
                'study_program' => __('academic.curriculum_management.outcome_management.report.labels.study_program'),
                'curriculum_year' => __('academic.curriculum_management.outcome_management.report.labels.curriculum_year'),
                'head_of_program' => __('academic.curriculum_management.outcome_management.report.labels.head_of_program'),
                'cpl_mk_status' => __('academic.curriculum_management.outcome_management.report.labels.cpl_mk_status'),
                'section_a' => __('academic.curriculum_management.outcome_management.report.labels.section_a'),
                'section_b' => __('academic.curriculum_management.outcome_management.report.labels.section_b'),
                'section_c' => __('academic.curriculum_management.outcome_management.report.labels.section_c'),
                'no' => __('academic.curriculum_management.outcome_management.report.labels.no'),
                'pl_code' => __('academic.curriculum_management.outcome_management.report.labels.pl_code'),
                'pl_name' => __('academic.curriculum_management.outcome_management.report.labels.pl_name'),
                'pl_description' => __('academic.curriculum_management.outcome_management.report.labels.pl_description'),
                'pl_profession' => __('academic.curriculum_management.outcome_management.report.labels.pl_profession'),
                'code' => __('academic.curriculum_management.outcome_management.report.labels.code'),
                'cpl_ik_description' => __('academic.curriculum_management.outcome_management.report.labels.cpl_ik_description'),
                'category' => __('academic.curriculum_management.outcome_management.report.labels.category'),
                'cpl_code' => __('academic.curriculum_management.outcome_management.report.labels.cpl_code'),
                'mapped_courses' => __('academic.curriculum_management.outcome_management.report.labels.mapped_courses'),
                'course_count' => __('academic.curriculum_management.outcome_management.report.labels.course_count'),
                'no_pl_data' => __('academic.curriculum_management.outcome_management.report.labels.no_pl_data'),
                'no_cpl_data' => __('academic.curriculum_management.outcome_management.report.labels.no_cpl_data'),
                'no_mapping_data' => __('academic.curriculum_management.outcome_management.report.labels.no_mapping_data'),
            ],
        ];
    }

    /**
     * Build the report payload for one selected StudyProgramCurriculum.
     *
     * @return array<string, mixed>
     */
    private function buildSingleCurriculumReportSection(StudyProgramCurriculum $curriculum): array
    {
        $stats = $this->computeCompletionStats($curriculum);
        $studyProgram = $curriculum->studyProgram;

        $profiles = $curriculum->graduateProfiles
            ->values()
            ->map(static fn (StudyProgramGraduateProfile $profile, int $index): array => [
                'no' => $index + 1,
                'code' => (string) $profile->code,
                'name' => (string) $profile->name,
                'description_id' => (string) $profile->description_id,
                'description_en' => filled($profile->description_en) ? (string) $profile->description_en : null,
                'profession' => (string) $profile->profession,
            ])
            ->all();

        $activeCourseIds = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $cpls = $curriculum->programCplsQuery()
            ->with([
                'indicators',
                'courseMappings' => static function ($query) use ($activeCourseIds): void {
                    if ($activeCourseIds !== []) {
                        $query->whereIn('course_id', $activeCourseIds);
                    }

                    $query->with('course');
                },
            ])
            ->get();

        $cplRows = [];
        $mappingSummaryRows = [];

        foreach ($cpls as $cplIndex => $cpl) {
            $cplRows[] = [
                'is_indicator' => false,
                'no' => (string) ($cplIndex + 1),
                'code' => (string) $cpl->code,
                'description_id' => (string) $cpl->description_id,
                'description_en' => filled($cpl->description_en) ? (string) $cpl->description_en : null,
                'category_label' => self::resolveCategoryLabel($cpl->category),
            ];

            foreach ($cpl->indicators as $indicator) {
                $cplRows[] = [
                    'is_indicator' => true,
                    'no' => '',
                    'code' => (string) $indicator->code,
                    'description_id' => (string) $indicator->description_id,
                    'description_en' => filled($indicator->description_en) ? (string) $indicator->description_en : null,
                    'category_label' => self::resolveCategoryLabel($indicator->category),
                ];
            }

            $courseLabels = $cpl->courseMappings
                ->map(static function (CourseCplMapping $mapping): ?string {
                    $course = $mapping->course;

                    if ($course === null) {
                        return null;
                    }

                    return sprintf('%s - %s', $course->code, $course->name);
                })
                ->filter(static fn (?string $label): bool => $label !== null)
                ->unique()
                ->sort()
                ->values()
                ->all();

            $mappingSummaryRows[] = [
                'cpl_code' => (string) $cpl->code,
                'courses_display' => $courseLabels !== [] ? implode(', ', $courseLabels) : '-',
                'course_count' => count($courseLabels),
            ];
        }

        return [
            'program_code' => (string) ($studyProgram?->code ?: '-'),
            'study_program_name' => (string) ($studyProgram?->formatted_name ?: '-'),
            'curriculum_year' => (string) $curriculum->curriculum_year,
            'head_of_program_name' => filled($studyProgram?->head_of_program_name)
                ? trim((string) $studyProgram->head_of_program_name)
                : '-',
            'cpl_mk_status_display' => sprintf('%d%%', $stats['cpl_mk_percentage']),
            'profiles' => $profiles,
            'cpl_rows' => $cplRows,
            'mapping_rows' => $mappingSummaryRows,
        ];
    }
}
