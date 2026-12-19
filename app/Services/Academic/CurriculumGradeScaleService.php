<?php

namespace App\Services\Academic;

use App\Models\Academic\CurriculumGradeScale;
use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Kurikulum Prodi > Skala Nilai operations:
 * effective period resolution (Periode Awal Kurikulum + RefAcademicPeriod >= curriculum_year),
 * hierarchical scale lookup (exact period -> earlier curriculum period -> university default),
 * transactional validation/saving, cross-program/year/period copying, and logic-free ViewModels.
 */
class CurriculumGradeScaleService
{
    public const PERIOD_KEY_INITIAL = 'initial';

    public const SOURCE_CUSTOM = 'custom';

    public const SOURCE_INHERITED_CURRICULUM = 'inherited_curriculum';

    public const SOURCE_UNIVERSITY = 'university';

    /**
     * Build effective period select options starting with "Periode Awal Kurikulum" ('initial')
     * followed by all RefAcademicPeriod records whose year prefix >= (int) $curriculumYear,
     * ordered ascending by period code.
     *
     * @return array<int|string, string>
     */
    public function getEffectivePeriodOptions(string $curriculumYear): array
    {
        $options = [
            self::PERIOD_KEY_INITIAL => __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period'),
        ];

        if (! Schema::hasTable('ref_academic_periods')) {
            return $options;
        }

        $minYear = (int) preg_replace('/\D+/', '', substr(trim($curriculumYear), 0, 4));
        $hasYearColumn = Schema::hasColumn('ref_academic_periods', 'year');

        $columns = ['id', 'code', 'name', 'academic_year'];
        if ($hasYearColumn) {
            $columns[] = 'year';
        }

        $periods = AcademicPeriod::query()
            ->orderBy('code')
            ->get($columns);

        foreach ($periods as $period) {
            $periodYear = $this->extractPeriodYear($period, $hasYearColumn);

            if ($minYear > 0 && $periodYear < $minYear) {
                continue;
            }

            $options[(string) $period->getKey()] = (string) $period->name;
        }

        return $options;
    }

    /**
     * Convert a period select key into a nullable ref_academic_period_id.
     */
    public function parsePeriodKey(?string $periodKey): ?int
    {
        $normalized = trim((string) ($periodKey ?? ''));

        if ($normalized === '' || $normalized === self::PERIOD_KEY_INITIAL) {
            return null;
        }

        $parsed = (int) $normalized;

        return $parsed > 0 ? $parsed : null;
    }

    /**
     * Resolve human-readable label for a period key ('initial' or AcademicPeriod ID).
     */
    public function getPeriodLabel(?string $periodKey): string
    {
        $periodId = $this->parsePeriodKey($periodKey);

        if ($periodId === null) {
            return __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period');
        }

        if (! Schema::hasTable('ref_academic_periods')) {
            return __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period');
        }

        $period = AcademicPeriod::query()->find($periodId, ['id', 'name', 'code']);

        return $period instanceof AcademicPeriod
            ? (string) ($period->name ?: $period->code)
            : __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period');
    }

    /**
     * Return university-level default grading scales.
     * Reuses a Data Pelengkap ref_grade_scales table if present and populated;
     * otherwise falls back to the standard institutional A-E (4.00-0.00) scale.
     *
     * @return list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>
     */
    public function getUniversityDefaultScales(): array
    {
        if (Schema::hasTable('ref_grade_scales')) {
            $query = DB::table('ref_grade_scales');

            if (Schema::hasColumn('ref_grade_scales', 'is_active')) {
                $query->where('is_active', true);
            }

            if (Schema::hasColumn('ref_grade_scales', 'sort_order')) {
                $query->orderBy('sort_order');
            } elseif (Schema::hasColumn('ref_grade_scales', 'grade_point')) {
                $query->orderByDesc('grade_point');
            }

            $rows = $query->get();

            if ($rows->isNotEmpty()) {
                $mapped = [];
                $sortOrder = 1;

                foreach ($rows as $row) {
                    $grade = trim((string) ($row->grade ?? $row->grade_letter ?? ''));

                    if ($grade === '') {
                        continue;
                    }

                    $mapped[] = [
                        'grade' => $grade,
                        'grade_point' => round((float) ($row->grade_point ?? 0), 2),
                        'min_score' => round((float) ($row->min_score ?? 0), 2),
                        'max_score' => round((float) ($row->max_score ?? 0), 2),
                        'description' => filled($row->description ?? null) ? trim((string) $row->description) : null,
                        'is_default' => (bool) ($row->is_default ?? false),
                        'sort_order' => (int) ($row->sort_order ?? $sortOrder),
                    ];

                    $sortOrder++;
                }

                if ($mapped !== []) {
                    return $mapped;
                }
            }
        }

        return [
            [
                'grade' => 'A',
                'grade_point' => 4.00,
                'min_score' => 80.00,
                'max_score' => 100.00,
                'description' => null,
                'is_default' => false,
                'sort_order' => 1,
            ],
            [
                'grade' => 'B',
                'grade_point' => 3.00,
                'min_score' => 60.00,
                'max_score' => 79.99,
                'description' => null,
                'is_default' => false,
                'sort_order' => 2,
            ],
            [
                'grade' => 'C',
                'grade_point' => 2.00,
                'min_score' => 40.00,
                'max_score' => 59.99,
                'description' => null,
                'is_default' => false,
                'sort_order' => 3,
            ],
            [
                'grade' => 'D',
                'grade_point' => 1.00,
                'min_score' => 20.00,
                'max_score' => 39.99,
                'description' => null,
                'is_default' => false,
                'sort_order' => 4,
            ],
            [
                'grade' => 'E',
                'grade_point' => 0.00,
                'min_score' => 0.00,
                'max_score' => 19.99,
                'description' => null,
                'is_default' => false,
                'sort_order' => 5,
            ],
        ];
    }

    /**
     * Resolve effective grading scales for a curriculum and optional effective period.
     *
     * Lookup order:
     * 1. Exact match in curriculum_grade_scales for ($curriculum->id, $periodId) -> source = 'custom'.
     * 2. If $periodId !== null, earlier configured periods on the same curriculum
     *    (period code <= selected period code latest first, else initial null period) -> source = 'inherited_curriculum'.
     * 3. University-level default fallback -> source = 'university'.
     *
     * @return array{
     *     source: string,
     *     inherited_from_label: string|null,
     *     items: list<array{
     *         grade: string,
     *         grade_point: float,
     *         min_score: float,
     *         max_score: float,
     *         description: string|null,
     *         is_default: bool,
     *         sort_order: int
     *     }>
     * }
     */
    public function resolveScales(StudyProgramCurriculum $curriculum, ?int $periodId = null): array
    {
        if (! Schema::hasTable('curriculum_grade_scales')) {
            return [
                'source' => self::SOURCE_UNIVERSITY,
                'inherited_from_label' => null,
                'items' => $this->resolveUniversityLevelFallbackItems($curriculum, $periodId)
                    ?? $this->getUniversityDefaultScales(),
            ];
        }

        // 1. Exact match for ($curriculum->id, $periodId)
        $exactRows = $this->queryScope($curriculum->getKey(), $periodId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($exactRows->isNotEmpty()) {
            return [
                'source' => self::SOURCE_CUSTOM,
                'inherited_from_label' => null,
                'items' => $this->mapScaleCollection($exactRows),
            ];
        }

        // 2. Inherit from latest earlier configured period on the same curriculum
        if ($periodId !== null) {
            $selectedPeriod = AcademicPeriod::query()->find($periodId, ['id', 'code', 'name']);
            $selectedCode = $selectedPeriod instanceof AcademicPeriod ? trim((string) $selectedPeriod->code) : '';

            $allCurriculumScales = CurriculumGradeScale::query()
                ->with('academicPeriod:id,code,name')
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($allCurriculumScales->isNotEmpty()) {
                $earlierPeriodRows = $allCurriculumScales
                    ->filter(static function (CurriculumGradeScale $row) use ($selectedCode): bool {
                        if ($row->ref_academic_period_id === null || ! $row->academicPeriod instanceof AcademicPeriod) {
                            return false;
                        }

                        if ($selectedCode === '') {
                            return true;
                        }

                        return strcmp(trim((string) $row->academicPeriod->code), $selectedCode) <= 0;
                    });

                if ($earlierPeriodRows->isNotEmpty()) {
                    $latestEarlierPeriodId = $earlierPeriodRows
                        ->sortByDesc(static fn (CurriculumGradeScale $row): string => (string) $row->academicPeriod?->code)
                        ->first()
                        ?->ref_academic_period_id;

                    $matchedRows = $earlierPeriodRows
                        ->where('ref_academic_period_id', $latestEarlierPeriodId)
                        ->sortBy(['sort_order', 'id'])
                        ->values();

                    /** @var CurriculumGradeScale|null $firstRow */
                    $firstRow = $matchedRows->first();

                    return [
                        'source' => self::SOURCE_INHERITED_CURRICULUM,
                        'inherited_from_label' => (string) ($firstRow?->academicPeriod?->name ?: $firstRow?->academicPeriod?->code ?: ''),
                        'items' => $this->mapScaleCollection($matchedRows),
                    ];
                }

                $initialRows = $allCurriculumScales
                    ->filter(static fn (CurriculumGradeScale $row): bool => $row->ref_academic_period_id === null)
                    ->sortBy(['sort_order', 'id'])
                    ->values();

                if ($initialRows->isNotEmpty()) {
                    return [
                        'source' => self::SOURCE_INHERITED_CURRICULUM,
                        'inherited_from_label' => __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period'),
                        'items' => $this->mapScaleCollection($initialRows),
                    ];
                }
            }
        }

        // 3. University/education-level fallback (Ketentuan Akademik > Skala Nilai first, then A-E default)
        return [
            'source' => self::SOURCE_UNIVERSITY,
            'inherited_from_label' => null,
            'items' => $this->resolveUniversityLevelFallbackItems($curriculum, $periodId)
                ?? $this->getUniversityDefaultScales(),
        ];
    }

    /**
     * Resolve live university-level grade scales configured under Tahun Kurikulum > Ketentuan Akademik
     * for the study program's degree level and curriculum year (exact period -> earlier period -> initial period).
     *
     * @return list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>|null
     */
    public function resolveUniversityLevelFallbackItems(StudyProgramCurriculum $curriculum, ?int $periodId = null): ?array
    {
        if (
            ! Schema::hasTable('curriculum_level_grade_scales')
            || ! Schema::hasTable('ref_university_education_levels')
        ) {
            return null;
        }

        $curriculum->loadMissing('studyProgram');
        $degreeCode = strtoupper(trim((string) ($curriculum->studyProgram?->degree_level ?? '')));
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        if ($degreeCode === '' || $curriculumYear === '') {
            return null;
        }

        $educationLevelId = RefUniversityEducationLevel::query()
            ->whereRaw('UPPER(TRIM(degree_code)) = ?', [$degreeCode])
            ->value('id');

        if ($educationLevelId === null) {
            return null;
        }

        $levelScales = CurriculumLevelGradeScale::query()
            ->with('academicPeriod:id,code,name')
            ->where('curriculum_year', $curriculumYear)
            ->where('education_level_id', (int) $educationLevelId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($levelScales->isEmpty()) {
            return null;
        }

        $matched = null;

        if ($periodId === null) {
            $initial = $levelScales
                ->filter(static fn (CurriculumLevelGradeScale $row): bool => $row->ref_academic_period_id === null)
                ->values();

            if ($initial->isNotEmpty()) {
                $matched = $initial;
            }
        } else {
            $exact = $levelScales
                ->filter(static fn (CurriculumLevelGradeScale $row): bool => (int) $row->ref_academic_period_id === $periodId)
                ->values();

            if ($exact->isNotEmpty()) {
                $matched = $exact;
            } else {
                $selectedPeriod = AcademicPeriod::query()->find($periodId, ['id', 'code']);
                $selectedCode = $selectedPeriod instanceof AcademicPeriod ? trim((string) $selectedPeriod->code) : '';

                $earlier = $levelScales
                    ->filter(static function (CurriculumLevelGradeScale $row) use ($selectedCode): bool {
                        if ($row->ref_academic_period_id === null || ! $row->academicPeriod instanceof AcademicPeriod) {
                            return false;
                        }

                        return $selectedCode === '' || strcmp(trim((string) $row->academicPeriod->code), $selectedCode) <= 0;
                    });

                if ($earlier->isNotEmpty()) {
                    $latestEarlierPeriodId = $earlier
                        ->sortByDesc(static fn (CurriculumLevelGradeScale $row): string => (string) $row->academicPeriod?->code)
                        ->first()
                        ?->ref_academic_period_id;

                    $matched = $earlier
                        ->where('ref_academic_period_id', $latestEarlierPeriodId)
                        ->sortBy(['sort_order', 'id'])
                        ->values();
                } else {
                    $initial = $levelScales
                        ->filter(static fn (CurriculumLevelGradeScale $row): bool => $row->ref_academic_period_id === null)
                        ->values();

                    if ($initial->isNotEmpty()) {
                        $matched = $initial;
                    }
                }
            }
        }

        if ($matched === null || $matched->isEmpty()) {
            return null;
        }

        return $matched
            ->values()
            ->map(static fn (CurriculumLevelGradeScale $row): array => [
                'grade' => (string) $row->grade,
                'grade_point' => round((float) $row->grade_point, 2),
                'min_score' => round((float) $row->min_score, 2),
                'max_score' => round((float) $row->max_score, 2),
                'description' => filled($row->description) ? (string) $row->description : null,
                'is_default' => (bool) $row->is_default,
                'sort_order' => (int) $row->sort_order,
            ])
            ->all();
    }

    /**
     * Validate and atomically replace grading scale rows for ($curriculum->id, $periodId).
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveScales(StudyProgramCurriculum $curriculum, ?int $periodId, array $rows): void
    {
        $normalizedRows = $this->validateAndNormalizeRows($rows);

        DB::transaction(function () use ($curriculum, $periodId, $normalizedRows): void {
            $this->queryScope($curriculum->getKey(), $periodId)->delete();

            foreach ($normalizedRows as $row) {
                CurriculumGradeScale::query()->create([
                    'study_program_curriculum_id' => $curriculum->getKey(),
                    'ref_academic_period_id' => $periodId,
                    'grade' => $row['grade'],
                    'grade_point' => $row['grade_point'],
                    'min_score' => $row['min_score'],
                    'max_score' => $row['max_score'],
                    'description' => $row['description'],
                    'is_default' => $row['is_default'],
                    'sort_order' => $row['sort_order'],
                ]);
            }
        });
    }

    /**
     * Copy grading scales from a source (study program, curriculum year, effective period) tuple
     * to a different target tuple inside a transaction, creating the target StudyProgramCurriculum
     * header if it does not yet exist.
     *
     * @return array{copied: int, target_curriculum_id: int}
     */
    public function copyScales(
        int $sourceStudyProgramId,
        string $sourceYear,
        ?int $sourcePeriodId,
        int $targetStudyProgramId,
        string $targetYear,
        ?int $targetPeriodId,
    ): array {
        $normalizedSourceYear = trim($sourceYear);
        $normalizedTargetYear = trim($targetYear);

        if (
            $sourceStudyProgramId === $targetStudyProgramId
            && $normalizedSourceYear === $normalizedTargetYear
            && $sourcePeriodId === $targetPeriodId
        ) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.different_source_target'),
            );
        }

        $sourceResolved = $this->resolveScalesForTuple(
            studyProgramId: $sourceStudyProgramId,
            curriculumYear: $normalizedSourceYear,
            periodId: $sourcePeriodId,
        );

        $sourceItems = $sourceResolved['items'];

        return DB::transaction(function () use (
            $targetStudyProgramId,
            $normalizedTargetYear,
            $targetPeriodId,
            $sourceItems,
        ): array {
            $targetCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->firstOrCreate([
                    'study_program_id' => $targetStudyProgramId,
                    'curriculum_year' => $normalizedTargetYear,
                ]);

            $this->saveScales($targetCurriculum, $targetPeriodId, $sourceItems);

            return [
                'copied' => count($sourceItems),
                'target_curriculum_id' => (int) $targetCurriculum->getKey(),
            ];
        });
    }

    /**
     * Return associative grade letter select options (['A' => 'A', ...]) from the curriculum's
     * resolved grading scale, optionally preserving an existing legacy grade letter.
     *
     * @return array<string, string>
     */
    public function getGradeLettersForCurriculum(
        StudyProgramCurriculum $curriculum,
        ?string $preserveGrade = null,
    ): array {
        $resolved = $this->resolveScales($curriculum, null);
        $options = [];

        foreach ($resolved['items'] as $item) {
            $grade = trim((string) ($item['grade'] ?? ''));

            if ($grade !== '') {
                $options[$grade] = $grade;
            }
        }

        if ($options === []) {
            $options = StudyProgramCurriculumCourse::gradeSelectOptions();
        }

        $preserved = trim((string) ($preserveGrade ?? ''));
        if ($preserved !== '' && ! array_key_exists($preserved, $options)) {
            $options[$preserved] = $preserved;
        }

        return $options;
    }

    /**
     * Format a decimal number using Indonesian decimal formatting (e.g. 4,00 or 80,00).
     */
    public function formatIndonesianDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, ',', '.');
    }

    /**
     * Build logic-free ViewModel payload for ManageCurriculumGradeScales View Mode.
     *
     * @return array{
     *     source: string,
     *     period_label: string,
     *     banner_type: string|null,
     *     banner_message: string|null,
     *     rows: list<array{
     *         grade: string,
     *         grade_point: float,
     *         grade_point_display: string,
     *         min_score: float,
     *         min_score_display: string,
     *         max_score: float,
     *         max_score_display: string,
     *         description: string,
     *         is_default: bool,
     *         sort_order: int
     *     }>
     * }
     */
    public function buildViewData(StudyProgramCurriculum $curriculum, ?string $periodKey): array
    {
        $periodId = $this->parsePeriodKey($periodKey);
        $resolved = $this->resolveScales($curriculum, $periodId);

        $bannerType = null;
        $bannerMessage = null;

        if ($resolved['source'] === self::SOURCE_UNIVERSITY) {
            $bannerType = 'university';
            $bannerMessage = __('academic.curriculum_management.study_program_curricula.grade_scales.banners.university_fallback');
        } elseif ($resolved['source'] === self::SOURCE_INHERITED_CURRICULUM) {
            $bannerType = 'inherited';
            $bannerMessage = __('academic.curriculum_management.study_program_curricula.grade_scales.banners.inherited_curriculum', [
                'period' => (string) ($resolved['inherited_from_label'] ?: __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period')),
            ]);
        }

        return [
            'source' => $resolved['source'],
            'period_label' => $this->getPeriodLabel($periodKey),
            'banner_type' => $bannerType,
            'banner_message' => $bannerMessage,
            'rows' => $this->formatDisplayRows($resolved['items']),
        ];
    }

    /**
     * Build logic-free preview ViewModel payload for Step 2 of the Salin Skala Nilai modal.
     *
     * @return array{
     *     source_summary: array{program: string, year: string, period: string, origin_label: string},
     *     target_summary: array{program: string, year: string, period: string},
     *     rows: list<array{
     *         grade: string,
     *         grade_point: float,
     *         grade_point_display: string,
     *         min_score: float,
     *         min_score_display: string,
     *         max_score: float,
     *         max_score_display: string,
     *         description: string,
     *         is_default: bool,
     *         sort_order: int
     *     }>
     * }
     */
    public function buildCopyPreviewData(
        int $sourceStudyProgramId,
        string $sourceYear,
        ?string $sourcePeriodKey,
        int $targetStudyProgramId,
        string $targetYear,
        ?string $targetPeriodKey,
    ): array {
        $sourcePeriodId = $this->parsePeriodKey($sourcePeriodKey);
        $resolved = $this->resolveScalesForTuple(
            studyProgramId: $sourceStudyProgramId,
            curriculumYear: trim($sourceYear),
            periodId: $sourcePeriodId,
        );

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->whereIn('id', array_values(array_unique([$sourceStudyProgramId, $targetStudyProgramId])))
            ->get()
            ->keyBy('id');

        $sourceProgram = $programs->get($sourceStudyProgramId);
        $targetProgram = $programs->get($targetStudyProgramId);

        $originLabel = match ($resolved['source']) {
            self::SOURCE_CUSTOM => __('academic.curriculum_management.study_program_curricula.grade_scales.sources.custom'),
            self::SOURCE_INHERITED_CURRICULUM => __('academic.curriculum_management.study_program_curricula.grade_scales.sources.inherited', [
                'period' => (string) ($resolved['inherited_from_label'] ?: __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period')),
            ]),
            default => __('academic.curriculum_management.study_program_curricula.grade_scales.sources.university'),
        };

        return [
            'source_summary' => [
                'program' => $sourceProgram instanceof StudyProgram ? $sourceProgram->formatted_name : '-',
                'year' => trim($sourceYear) !== '' ? trim($sourceYear) : '-',
                'period' => $this->getPeriodLabel($sourcePeriodKey),
                'origin_label' => $originLabel,
            ],
            'target_summary' => [
                'program' => $targetProgram instanceof StudyProgram ? $targetProgram->formatted_name : '-',
                'year' => trim($targetYear) !== '' ? trim($targetYear) : '-',
                'period' => $this->getPeriodLabel($targetPeriodKey),
            ],
            'rows' => $this->formatDisplayRows($resolved['items']),
        ];
    }

    /**
     * Resolve scales for an arbitrary (study_program_id, curriculum_year, periodId) tuple,
     * falling back cleanly to university defaults when no StudyProgramCurriculum exists yet.
     *
     * @return array{
     *     source: string,
     *     inherited_from_label: string|null,
     *     items: list<array{
     *         grade: string,
     *         grade_point: float,
     *         min_score: float,
     *         max_score: float,
     *         description: string|null,
     *         is_default: bool,
     *         sort_order: int
     *     }>
     * }
     */
    public function resolveScalesForTuple(
        int $studyProgramId,
        string $curriculumYear,
        ?int $periodId = null,
    ): array {
        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', trim($curriculumYear))
            ->first();

        if ($curriculum instanceof StudyProgramCurriculum) {
            return $this->resolveScales($curriculum, $periodId);
        }

        return [
            'source' => self::SOURCE_UNIVERSITY,
            'inherited_from_label' => null,
            'items' => $this->getUniversityDefaultScales(),
        ];
    }

    /**
     * Scope query strictly to a (curriculum_id, ref_academic_period_id) pair.
     *
     * @return Builder<CurriculumGradeScale>
     */
    private function queryScope(int $curriculumId, ?int $periodId): Builder
    {
        return CurriculumGradeScale::query()
            ->where('study_program_curriculum_id', $curriculumId)
            ->when(
                $periodId === null,
                static fn (Builder $query): Builder => $query->whereNull('ref_academic_period_id'),
                static fn (Builder $query): Builder => $query->where('ref_academic_period_id', $periodId),
            );
    }

    /**
     * Extract the 4-digit year prefix from an AcademicPeriod model.
     */
    private function extractPeriodYear(AcademicPeriod $period, bool $hasYearColumn): int
    {
        if ($hasYearColumn && filled($period->getAttribute('year'))) {
            return (int) $period->getAttribute('year');
        }

        $codePrefix = substr(trim((string) $period->code), 0, 4);
        if (ctype_digit($codePrefix) && strlen($codePrefix) === 4) {
            return (int) $codePrefix;
        }

        $academicYearPrefix = substr(trim((string) ($period->academic_year ?? '')), 0, 4);
        if (ctype_digit($academicYearPrefix) && strlen($academicYearPrefix) === 4) {
            return (int) $academicYearPrefix;
        }

        return 0;
    }

    /**
     * Map an Eloquent Collection of CurriculumGradeScale rows to normalized scale item arrays.
     *
     * @param  Collection<int, CurriculumGradeScale>  $rows
     * @return list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>
     */
    private function mapScaleCollection(Collection $rows): array
    {
        return $rows
            ->values()
            ->map(static fn (CurriculumGradeScale $row, int $index): array => [
                'grade' => trim((string) $row->grade),
                'grade_point' => round((float) $row->grade_point, 2),
                'min_score' => round((float) $row->min_score, 2),
                'max_score' => round((float) $row->max_score, 2),
                'description' => filled($row->description) ? trim((string) $row->description) : null,
                'is_default' => (bool) $row->is_default,
                'sort_order' => (int) ($row->sort_order ?: ($index + 1)),
            ])
            ->all();
    }

    /**
     * Format normalized scale items for zero-@php Blade display tables.
     *
     * @param  list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>  $items
     * @return list<array{
     *     grade: string,
     *     grade_point: float,
     *     grade_point_display: string,
     *     min_score: float,
     *     min_score_display: string,
     *     max_score: float,
     *     max_score_display: string,
     *     description: string,
     *     is_default: bool,
     *     sort_order: int
     * }>
     */
    private function formatDisplayRows(array $items): array
    {
        return array_values(array_map(
            fn (array $item): array => [
                'grade' => (string) $item['grade'],
                'grade_point' => (float) $item['grade_point'],
                'grade_point_display' => $this->formatIndonesianDecimal($item['grade_point']),
                'min_score' => (float) $item['min_score'],
                'min_score_display' => $this->formatIndonesianDecimal($item['min_score']),
                'max_score' => (float) $item['max_score'],
                'max_score_display' => $this->formatIndonesianDecimal($item['max_score']),
                'description' => (string) ($item['description'] ?? ''),
                'is_default' => (bool) $item['is_default'],
                'sort_order' => (int) $item['sort_order'],
            ],
            $items,
        ));
    }

    /**
     * Validate and normalize submitted grade scale rows prior to transactional persistence.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>
     */
    private function validateAndNormalizeRows(array $rows): array
    {
        $items = array_values($rows);

        if ($items === []) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.min_one_row'),
            );
        }

        $seenGrades = [];
        $defaultCount = 0;
        $normalized = [];

        foreach ($items as $index => $row) {
            $grade = trim((string) ($row['grade'] ?? ''));

            if ($grade === '' || mb_strlen($grade) > 10) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.grade_required'),
                );
            }

            $gradeKey = mb_strtolower($grade);

            if (array_key_exists($gradeKey, $seenGrades)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.duplicate_grade', [
                        'grade' => $grade,
                    ]),
                );
            }

            $seenGrades[$gradeKey] = true;

            $rawGradePoint = $this->normalizeDecimalInput($row['grade_point'] ?? null);
            $rawMinScore = $this->normalizeDecimalInput($row['min_score'] ?? null);
            $rawMaxScore = $this->normalizeDecimalInput($row['max_score'] ?? null);

            if ($rawGradePoint === null || $rawMinScore === null || $rawMaxScore === null) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_numeric', [
                        'grade' => $grade,
                    ]),
                );
            }

            $gradePoint = round((float) $rawGradePoint, 2);
            $minScore = round((float) $rawMinScore, 2);
            $maxScore = round((float) $rawMaxScore, 2);

            if ($gradePoint < 0) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_grade_point', [
                        'grade' => $grade,
                    ]),
                );
            }

            if ($minScore < 0 || $maxScore > 100 || $minScore > $maxScore) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_score_range', [
                        'grade' => $grade,
                    ]),
                );
            }

            $isDefault = (bool) ($row['is_default'] ?? false);

            if ($isDefault) {
                $defaultCount++;
            }

            $description = trim((string) ($row['description'] ?? ''));

            $normalized[] = [
                'grade' => $grade,
                'grade_point' => $gradePoint,
                'min_score' => $minScore,
                'max_score' => $maxScore,
                'description' => $description !== '' ? mb_substr($description, 0, 150) : null,
                'is_default' => $isDefault,
                'sort_order' => $index + 1,
            ];
        }

        if ($defaultCount > 1) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.single_default'),
            );
        }

        return $normalized;
    }

    /**
     * Normalize numeric input supporting both dot decimals (e.g. "85.50") and Indonesian
     * comma decimals (e.g. "85,50"), returning null when non-numeric.
     */
    private function normalizeDecimalInput(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        if (str_contains($trimmed, ',') && ! str_contains($trimmed, '.')) {
            $trimmed = str_replace(',', '.', $trimmed);
        } elseif (str_contains($trimmed, ',') && str_contains($trimmed, '.')) {
            $trimmed = str_replace('.', '', $trimmed);
            $trimmed = str_replace(',', '.', $trimmed);
        }

        return is_numeric($trimmed) ? $trimmed : null;
    }
}
