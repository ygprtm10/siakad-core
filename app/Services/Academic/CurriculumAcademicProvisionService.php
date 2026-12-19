<?php

namespace App\Services\Academic;

use App\Models\Academic\CurriculumLevelCreditLimit;
use App\Models\Academic\CurriculumLevelEvaluationRule;
use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Academic\CurriculumLevelGraduationPredicate;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum >
 * Tahun Kurikulum > Ketentuan Akademik operations per active University Education Level
 * (D3, S1, S2, S3, Profesi, etc.):
 * - Tab 1: Skala Nilai (curriculum_level_grade_scales)
 * - Tab 2: Batas SKS (curriculum_level_credit_limits)
 * - Tab 3: Predikat Kelulusan (curriculum_level_graduation_predicates)
 * - Tab 4: Aturan Evaluasi (curriculum_level_evaluation_rules)
 */
class CurriculumAcademicProvisionService
{
    public const SOURCE_CUSTOM = 'custom';

    public const SOURCE_INHERITED_LEVEL = 'inherited_level';

    public const SOURCE_DEFAULT = 'default';

    /**
     * Canonical display ordering for Indonesian higher education degree codes.
     *
     * @var array<string, int>
     */
    private const DEGREE_ORDER = [
        'D1' => 10,
        'D2' => 20,
        'D3' => 30,
        'D4' => 40,
        'S1' => 50,
        'PROFESI' => 60,
        'PR' => 60,
        'SP-1' => 65,
        'SP1' => 65,
        'S2' => 70,
        'SP-2' => 75,
        'SP2' => 75,
        'S3' => 80,
    ];

    public function __construct(
        private readonly CurriculumGradeScaleService $gradeScaleService,
        private readonly CurriculumYearService $curriculumYearService,
    ) {}

    /**
     * Dynamically fetch active University Education Levels registered under
     * Data Pelengkap > Perguruan Tinggi > Tingkat Pendidikan Universitas
     * (falling back to distinct study program degree levels when none exist yet).
     *
     * @return Collection<int, RefUniversityEducationLevel>
     */
    public function getUniversityEducationLevels(): Collection
    {
        if (! Schema::hasTable('ref_university_education_levels')) {
            return collect();
        }

        $levels = RefUniversityEducationLevel::query()->get();

        if ($levels->isEmpty() && Schema::hasTable('ref_study_programs')) {
            $programCodes = StudyProgram::query()
                ->withoutUnitScope()
                ->whereNotNull('degree_level')
                ->where('degree_level', '!=', '')
                ->distinct()
                ->pluck('degree_level')
                ->map(static fn (mixed $code): string => strtoupper(trim((string) $code)))
                ->filter(static fn (string $code): bool => $code !== '')
                ->unique()
                ->values();

            if ($programCodes->isNotEmpty()) {
                $refNames = Schema::hasTable('ref_education_levels')
                    ? RefEducationLevel::query()
                        ->pluck('name', 'code')
                        ->mapWithKeys(static fn (mixed $name, mixed $code): array => [
                            strtoupper(trim((string) $code)) => trim((string) $name),
                        ])
                        ->all()
                    : [];

                foreach ($programCodes as $code) {
                    RefUniversityEducationLevel::query()->firstOrCreate(
                        ['degree_code' => $code],
                        [
                            'degree_name' => $refNames[$code] ?? $code,
                        ],
                    );
                }

                $levels = RefUniversityEducationLevel::query()->get();
            }
        }

        return $levels
            ->sortBy(static function (RefUniversityEducationLevel $level): string {
                $code = strtoupper(trim((string) $level->degree_code));
                $rank = self::DEGREE_ORDER[$code] ?? 99;

                return sprintf('%03d-%s', $rank, $code);
            })
            ->values();
    }

    /**
     * Build select options for active University Education Levels formatted as "{degree_code} - {degree_name}".
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        return $this->getUniversityEducationLevels()
            ->mapWithKeys(static fn (RefUniversityEducationLevel $level): array => [
                (int) $level->getKey() => $level->display_label,
            ])
            ->all();
    }

    /**
     * Find a University Education Level record by integer primary key.
     */
    public function findEducationLevel(int $educationLevelId): ?RefUniversityEducationLevel
    {
        if ($educationLevelId <= 0 || ! Schema::hasTable('ref_university_education_levels')) {
            return null;
        }

        return RefUniversityEducationLevel::query()->find($educationLevelId);
    }

    /**
     * Resolve a University Education Level matching a study program degree code (e.g. "S1").
     */
    public function resolveEducationLevelByDegreeCode(?string $degreeCode): ?RefUniversityEducationLevel
    {
        $normalized = strtoupper(trim((string) ($degreeCode ?? '')));

        if ($normalized === '' || ! Schema::hasTable('ref_university_education_levels')) {
            return null;
        }

        return RefUniversityEducationLevel::query()
            ->whereRaw('UPPER(TRIM(degree_code)) = ?', [$normalized])
            ->first();
    }

    /**
     * Build descending curriculum year select options from ref_curriculum_years.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        return $this->curriculumYearService->getCurriculumYearOptions();
    }

    /**
     * Delegate effective period options to CurriculumGradeScaleService.
     *
     * @return array<int|string, string>
     */
    public function getEffectivePeriodOptions(string $curriculumYear): array
    {
        return $this->gradeScaleService->getEffectivePeriodOptions($curriculumYear);
    }

    /**
     * Delegate period key parsing to CurriculumGradeScaleService.
     */
    public function parsePeriodKey(?string $periodKey): ?int
    {
        return $this->gradeScaleService->parsePeriodKey($periodKey);
    }

    /**
     * Delegate period label lookup to CurriculumGradeScaleService.
     */
    public function getPeriodLabel(?string $periodKey): string
    {
        return $this->gradeScaleService->getPeriodLabel($periodKey);
    }

    /**
     * Resolve effective level-scoped grading scales for (curriculum_year, education_level_id, period_id).
     *
     * Lookup order:
     * 1. Exact match in curriculum_level_grade_scales for ($curriculumYear, $educationLevelId, $periodId).
     * 2. If $periodId !== null, latest earlier configured period on same ($curriculumYear, $educationLevelId)
     *    (or initial null period).
     * 3. Standard institutional A-E (4.00-0.00) default fallback.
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
    public function resolveLevelGradeScales(
        string $curriculumYear,
        int $educationLevelId,
        ?int $periodId = null,
    ): array {
        $year = trim($curriculumYear);

        if ($year === '' || $educationLevelId <= 0 || ! Schema::hasTable('curriculum_level_grade_scales')) {
            return [
                'source' => self::SOURCE_DEFAULT,
                'inherited_from_label' => null,
                'items' => $this->gradeScaleService->getUniversityDefaultScales(),
            ];
        }

        // 1. Exact match for (year, level, periodId)
        $exactRows = $this->queryGradeScaleScope($year, $educationLevelId, $periodId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($exactRows->isNotEmpty()) {
            return [
                'source' => self::SOURCE_CUSTOM,
                'inherited_from_label' => null,
                'items' => $this->mapGradeScaleCollection($exactRows),
            ];
        }

        // 2. Inherit from latest earlier configured period on the same year + education level
        if ($periodId !== null) {
            $selectedPeriod = AcademicPeriod::query()->find($periodId, ['id', 'code', 'name']);
            $selectedCode = $selectedPeriod instanceof AcademicPeriod ? trim((string) $selectedPeriod->code) : '';

            $allLevelScales = CurriculumLevelGradeScale::query()
                ->with('academicPeriod:id,code,name')
                ->where('curriculum_year', $year)
                ->where('education_level_id', $educationLevelId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($allLevelScales->isNotEmpty()) {
                $earlierPeriodRows = $allLevelScales
                    ->filter(static function (CurriculumLevelGradeScale $row) use ($selectedCode): bool {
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
                        ->sortByDesc(static fn (CurriculumLevelGradeScale $row): string => (string) $row->academicPeriod?->code)
                        ->first()
                        ?->ref_academic_period_id;

                    $matchedRows = $earlierPeriodRows
                        ->where('ref_academic_period_id', $latestEarlierPeriodId)
                        ->sortBy(['sort_order', 'id'])
                        ->values();

                    /** @var CurriculumLevelGradeScale|null $firstRow */
                    $firstRow = $matchedRows->first();

                    return [
                        'source' => self::SOURCE_INHERITED_LEVEL,
                        'inherited_from_label' => (string) ($firstRow?->academicPeriod?->name ?: $firstRow?->academicPeriod?->code ?: ''),
                        'items' => $this->mapGradeScaleCollection($matchedRows),
                    ];
                }

                $initialRows = $allLevelScales
                    ->filter(static fn (CurriculumLevelGradeScale $row): bool => $row->ref_academic_period_id === null)
                    ->sortBy(['sort_order', 'id'])
                    ->values();

                if ($initialRows->isNotEmpty()) {
                    return [
                        'source' => self::SOURCE_INHERITED_LEVEL,
                        'inherited_from_label' => __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period'),
                        'items' => $this->mapGradeScaleCollection($initialRows),
                    ];
                }
            }
        }

        // 3. Institutional standard A-E default fallback
        return [
            'source' => self::SOURCE_DEFAULT,
            'inherited_from_label' => null,
            'items' => $this->gradeScaleService->getUniversityDefaultScales(),
        ];
    }

    /**
     * Build logic-free View Mode payload for Tab 1 (Skala Nilai).
     *
     * @return array{
     *     source: string,
     *     period_label: string,
     *     banner_message: string|null,
     *     rows: list<array{
     *         grade: string,
     *         grade_point_display: string,
     *         min_score_display: string,
     *         max_score_display: string,
     *         description: string,
     *         is_default: bool
     *     }>
     * }
     */
    public function buildGradeScaleViewData(
        string $curriculumYear,
        int $educationLevelId,
        string $periodKey,
    ): array {
        $periodId = $this->parsePeriodKey($periodKey);
        $resolved = $this->resolveLevelGradeScales($curriculumYear, $educationLevelId, $periodId);
        $periodLabel = $this->getPeriodLabel($periodKey);

        $bannerMessage = null;

        if ($resolved['source'] === self::SOURCE_INHERITED_LEVEL) {
            $bannerMessage = __('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.banners.inherited_level', [
                'period' => $resolved['inherited_from_label'] ?: __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period'),
            ]);
        } elseif ($resolved['source'] === self::SOURCE_DEFAULT) {
            $bannerMessage = __('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.banners.default_fallback');
        }

        $rows = array_map(
            fn (array $item): array => [
                'grade' => (string) $item['grade'],
                'grade_point_display' => $this->formatIndonesianDecimal($item['grade_point']),
                'min_score_display' => $this->formatIndonesianDecimal($item['min_score']),
                'max_score_display' => $this->formatIndonesianDecimal($item['max_score']),
                'description' => filled($item['description']) ? (string) $item['description'] : '',
                'is_default' => (bool) $item['is_default'],
            ],
            $resolved['items'],
        );

        return [
            'source' => $resolved['source'],
            'period_label' => $periodLabel,
            'banner_message' => $bannerMessage,
            'rows' => $rows,
        ];
    }

    /**
     * Prepare Repeater-ready Edit Mode rows for Skala Nilai hydrated strictly with dot-decimals
     * (e.g. "4.00", "80.00", "79.99") so HTML numeric inputs never discard values.
     *
     * @return list<array{
     *     grade: string,
     *     grade_point: string,
     *     min_score: string,
     *     max_score: string,
     *     description: string|null,
     *     is_default: bool
     * }>
     */
    public function formatGradeScalesForEdit(
        string $curriculumYear,
        int $educationLevelId,
        ?int $periodId = null,
    ): array {
        $resolved = $this->resolveLevelGradeScales($curriculumYear, $educationLevelId, $periodId);

        return array_values(array_map(
            static fn (array $item): array => [
                'grade' => (string) $item['grade'],
                'grade_point' => number_format((float) $item['grade_point'], 2, '.', ''),
                'min_score' => number_format((float) $item['min_score'], 2, '.', ''),
                'max_score' => number_format((float) $item['max_score'], 2, '.', ''),
                'description' => $item['description'],
                'is_default' => (bool) $item['is_default'],
            ],
            $resolved['items'],
        ));
    }

    /**
     * Validate and atomically save level-scoped grading scales for (curriculum_year, education_level_id, period_id).
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveLevelGradeScales(
        string $curriculumYear,
        int $educationLevelId,
        ?int $periodId,
        array $rows,
    ): void {
        $year = trim($curriculumYear);
        $normalizedRows = $this->validateAndNormalizeGradeScaleRows($rows);

        DB::transaction(function () use ($year, $educationLevelId, $periodId, $normalizedRows): void {
            $this->queryGradeScaleScope($year, $educationLevelId, $periodId)->delete();

            foreach ($normalizedRows as $row) {
                CurriculumLevelGradeScale::query()->create([
                    'curriculum_year' => $year,
                    'education_level_id' => $educationLevelId,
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
     * Copy resolved level-scoped grading scales from a source (year, level, period) tuple
     * into a distinct target (year, level, period) tuple inside a DB transaction.
     *
     * @return array{copied: int}
     */
    public function copyLevelGradeScales(
        string $sourceYear,
        int $sourceLevelId,
        ?int $sourcePeriodId,
        string $targetYear,
        int $targetLevelId,
        ?int $targetPeriodId,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if (
            $sourceYear === $targetYear
            && $sourceLevelId === $targetLevelId
            && $sourcePeriodId === $targetPeriodId
        ) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.validation.different_source_target'),
            );
        }

        $resolvedSource = $this->resolveLevelGradeScales($sourceYear, $sourceLevelId, $sourcePeriodId);
        $items = $resolvedSource['items'];

        if ($items === []) {
            return ['copied' => 0];
        }

        $this->saveLevelGradeScales($targetYear, $targetLevelId, $targetPeriodId, $items);

        return ['copied' => count($items)];
    }

    /**
     * Build logic-free Step 2 preview payload for the Salin Skala Nilai Wizard modal.
     *
     * @return array<string, mixed>
     */
    public function buildGradeScaleCopyPreviewData(
        string $sourceYear,
        int $sourceLevelId,
        string $sourcePeriodKey,
        string $targetYear,
        int $targetLevelId,
        string $targetPeriodKey,
    ): array {
        $sourcePeriodId = $this->parsePeriodKey($sourcePeriodKey);
        $resolved = $this->resolveLevelGradeScales($sourceYear, $sourceLevelId, $sourcePeriodId);
        $levels = $this->getEducationLevelOptions();

        $originLabel = match ($resolved['source']) {
            self::SOURCE_CUSTOM => __('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.copy_modal.origin_custom'),
            self::SOURCE_INHERITED_LEVEL => __('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.copy_modal.origin_inherited', [
                'period' => $resolved['inherited_from_label'] ?: __('academic.curriculum_management.study_program_curricula.grade_scales.initial_period'),
            ]),
            default => __('academic.curriculum_management.curriculum_years.academic_provisions.grade_scales.copy_modal.origin_default'),
        };

        $rows = array_map(
            fn (array $item): array => [
                'grade' => (string) $item['grade'],
                'grade_point_display' => $this->formatIndonesianDecimal($item['grade_point']),
                'min_score_display' => $this->formatIndonesianDecimal($item['min_score']),
                'max_score_display' => $this->formatIndonesianDecimal($item['max_score']),
                'description' => filled($item['description']) ? (string) $item['description'] : '',
                'is_default' => (bool) $item['is_default'],
            ],
            $resolved['items'],
        );

        return [
            'source_summary' => [
                'level' => $levels[$sourceLevelId] ?? '-',
                'year' => $sourceYear,
                'period' => $this->getPeriodLabel($sourcePeriodKey),
                'origin_label' => $originLabel,
            ],
            'target_summary' => [
                'level' => $levels[$targetLevelId] ?? '-',
                'year' => $targetYear,
                'period' => $this->getPeriodLabel($targetPeriodKey),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Return ordered grade letter options (e.g. ['A' => 'A', ...]) for a curriculum year & education level,
     * consumed dynamically by Tab 3 (Predikat Kelulusan) min_course_grade & min_thesis_grade selects.
     *
     * @return array<string, string>
     */
    public function getLevelGradeLetters(string $curriculumYear, int $educationLevelId): array
    {
        $resolved = $this->resolveLevelGradeScales($curriculumYear, $educationLevelId, null);
        $options = [];

        foreach ($resolved['items'] as $item) {
            $grade = trim((string) ($item['grade'] ?? ''));

            if ($grade !== '') {
                $options[$grade] = $grade;
            }
        }

        return $options;
    }

    /**
     * Retrieve level-scoped credit limits (Batas SKS) ordered by min_ips ascending, sort_order ascending.
     *
     * @return Collection<int, CurriculumLevelCreditLimit>
     */
    public function getCreditLimits(string $curriculumYear, int $educationLevelId): Collection
    {
        if (! Schema::hasTable('curriculum_level_credit_limits')) {
            return collect();
        }

        return CurriculumLevelCreditLimit::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('education_level_id', $educationLevelId)
            ->orderBy('min_ips')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Determine whether any credit limit rows exist for a (curriculum_year, education_level_id) tuple.
     */
    public function hasCreditLimits(string $curriculumYear, int $educationLevelId): bool
    {
        if (! Schema::hasTable('curriculum_level_credit_limits')) {
            return false;
        }

        return CurriculumLevelCreditLimit::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('education_level_id', $educationLevelId)
            ->exists();
    }

    /**
     * Format level-scoped credit limits into logic-free View Mode rows.
     *
     * @return list<array{
     *     id: int,
     *     min_ips_display: string,
     *     max_ips_display: string,
     *     max_credits: int
     * }>
     */
    public function formatCreditLimitsForView(string $curriculumYear, int $educationLevelId): array
    {
        return $this->getCreditLimits($curriculumYear, $educationLevelId)
            ->values()
            ->map(fn (CurriculumLevelCreditLimit $row): array => [
                'id' => (int) $row->getKey(),
                'min_ips_display' => $this->formatIndonesianDecimal($row->min_ips),
                'max_ips_display' => $this->formatIndonesianDecimal($row->max_ips),
                'max_credits' => (int) $row->max_credits,
            ])
            ->all();
    }

    /**
     * Prepare Repeater-ready Edit Mode rows for Batas SKS hydrated with dot-decimals.
     *
     * @return list<array{min_ips: string|null, max_ips: string|null, max_credits: int|null}>
     */
    public function formatCreditLimitsForEdit(string $curriculumYear, int $educationLevelId): array
    {
        $existing = $this->getCreditLimits($curriculumYear, $educationLevelId);

        if ($existing->isEmpty()) {
            return [
                [
                    'min_ips' => null,
                    'max_ips' => null,
                    'max_credits' => null,
                ],
            ];
        }

        return $existing
            ->values()
            ->map(static fn (CurriculumLevelCreditLimit $row): array => [
                'min_ips' => number_format((float) $row->min_ips, 2, '.', ''),
                'max_ips' => number_format((float) $row->max_ips, 2, '.', ''),
                'max_credits' => (int) $row->max_credits,
            ])
            ->all();
    }

    /**
     * Validate, normalize, and atomically save level-scoped credit limits (Batas SKS).
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveCreditLimits(
        string $curriculumYear,
        int $educationLevelId,
        array $rows,
    ): void {
        $year = trim($curriculumYear);
        $normalizedRows = $this->validateAndNormalizeCreditLimitRows($rows);

        DB::transaction(static function () use ($year, $educationLevelId, $normalizedRows): void {
            CurriculumLevelCreditLimit::query()
                ->where('curriculum_year', $year)
                ->where('education_level_id', $educationLevelId)
                ->delete();

            foreach ($normalizedRows as $row) {
                CurriculumLevelCreditLimit::query()->create([
                    'curriculum_year' => $year,
                    'education_level_id' => $educationLevelId,
                    'min_ips' => $row['min_ips'],
                    'max_ips' => $row['max_ips'],
                    'max_credits' => $row['max_credits'],
                    'sort_order' => $row['sort_order'],
                ]);
            }
        });
    }

    /**
     * Copy level-scoped credit limits (Batas SKS) from a source (year, level) tuple to a distinct target tuple.
     *
     * @return array{copied: int, empty_source: bool}
     */
    public function copyCreditLimits(
        string $sourceYear,
        int $sourceLevelId,
        string $targetYear,
        int $targetLevelId,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if ($sourceYear === $targetYear && $sourceLevelId === $targetLevelId) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.different_source_target'),
            );
        }

        $sourceRows = $this->getCreditLimits($sourceYear, $sourceLevelId);

        if ($sourceRows->isEmpty()) {
            return [
                'copied' => 0,
                'empty_source' => true,
            ];
        }

        $payload = $sourceRows
            ->values()
            ->map(static fn (CurriculumLevelCreditLimit $row): array => [
                'min_ips' => (float) $row->min_ips,
                'max_ips' => (float) $row->max_ips,
                'max_credits' => (int) $row->max_credits,
            ])
            ->all();

        $this->saveCreditLimits($targetYear, $targetLevelId, $payload);

        return [
            'copied' => count($payload),
            'empty_source' => false,
        ];
    }

    /**
     * Build logic-free Step 2 preview payload for the Salin Batas SKS Wizard modal.
     *
     * @return array<string, mixed>
     */
    public function buildCreditLimitCopyPreviewData(
        string $sourceYear,
        int $sourceLevelId,
        string $targetYear,
        int $targetLevelId,
    ): array {
        $levels = $this->getEducationLevelOptions();

        return [
            'source_summary' => [
                'level' => $levels[$sourceLevelId] ?? '-',
                'year' => $sourceYear,
            ],
            'target_summary' => [
                'level' => $levels[$targetLevelId] ?? '-',
                'year' => $targetYear,
            ],
            'rows' => $this->formatCreditLimitsForView($sourceYear, $sourceLevelId),
        ];
    }

    /**
     * Retrieve level-scoped graduation predicates ordered by order_number ascending.
     *
     * @return Collection<int, CurriculumLevelGraduationPredicate>
     */
    public function getLevelPredicates(string $curriculumYear, int $educationLevelId): Collection
    {
        if (! Schema::hasTable('curriculum_level_graduation_predicates')) {
            return collect();
        }

        return CurriculumLevelGraduationPredicate::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('education_level_id', $educationLevelId)
            ->orderBy('order_number')
            ->orderBy('id')
            ->get();
    }

    /**
     * Determine whether any graduation predicate rows exist for a (curriculum_year, education_level_id) tuple.
     */
    public function hasLevelPredicates(string $curriculumYear, int $educationLevelId): bool
    {
        if (! Schema::hasTable('curriculum_level_graduation_predicates')) {
            return false;
        }

        return CurriculumLevelGraduationPredicate::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('education_level_id', $educationLevelId)
            ->exists();
    }

    /**
     * Format level-scoped graduation predicates into logic-free View Mode row arrays.
     *
     * @return list<array{
     *     id: int,
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string,
     *     min_gpa: float,
     *     max_gpa: float,
     *     gpa_range: string,
     *     max_study_semesters: int|null,
     *     study_duration_label: string,
     *     additional_requirements: list<string>
     * }>
     */
    public function formatLevelPredicatesForView(string $curriculumYear, int $educationLevelId): array
    {
        return $this->getLevelPredicates($curriculumYear, $educationLevelId)
            ->values()
            ->map(function (CurriculumLevelGraduationPredicate $predicate): array {
                $requirements = [];

                if ($predicate->no_retake_course) {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.no_retake_course');
                }

                if ($predicate->no_leave_or_inactive) {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.no_leave_or_inactive');
                }

                if ($predicate->is_new_student_only) {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.is_new_student_only');
                }

                $minCourseGrade = trim((string) ($predicate->min_course_grade ?? ''));
                if ($minCourseGrade !== '') {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.min_course_grade_item', [
                        'grade' => $minCourseGrade,
                    ]);
                }

                $minThesisGrade = trim((string) ($predicate->min_thesis_grade ?? ''));
                if ($minThesisGrade !== '') {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.min_thesis_grade_item', [
                        'grade' => $minThesisGrade,
                    ]);
                }

                $maxStudySemesters = $predicate->max_study_semesters !== null
                    ? (int) $predicate->max_study_semesters
                    : null;

                return [
                    'id' => (int) $predicate->getKey(),
                    'order_number' => (int) $predicate->order_number,
                    'code' => (string) $predicate->code,
                    'name_id' => (string) $predicate->name_id,
                    'name_en' => filled($predicate->name_en) ? (string) $predicate->name_en : '',
                    'min_gpa' => round((float) $predicate->min_gpa, 2),
                    'max_gpa' => round((float) $predicate->max_gpa, 2),
                    'gpa_range' => sprintf(
                        '%s - %s',
                        $this->formatIndonesianDecimal($predicate->min_gpa),
                        $this->formatIndonesianDecimal($predicate->max_gpa),
                    ),
                    'max_study_semesters' => $maxStudySemesters,
                    'study_duration_label' => $maxStudySemesters !== null
                        ? __('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.semester_duration', [
                            'count' => $maxStudySemesters,
                        ])
                        : '-',
                    'additional_requirements' => $requirements,
                ];
            })
            ->all();
    }

    /**
     * Prepare Repeater-ready Edit Mode rows for Predikat Kelulusan hydrated with dot-decimals,
     * or a single starter row (order_number = 1) when none exist yet.
     *
     * @return list<array{
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string|null,
     *     min_gpa: string|null,
     *     max_gpa: string|null,
     *     max_study_semesters: int|null,
     *     no_retake_course: bool,
     *     no_leave_or_inactive: bool,
     *     is_new_student_only: bool,
     *     min_course_grade: string|null,
     *     min_thesis_grade: string|null
     * }>
     */
    public function formatLevelPredicatesForEdit(string $curriculumYear, int $educationLevelId): array
    {
        $existing = $this->getLevelPredicates($curriculumYear, $educationLevelId);

        if ($existing->isEmpty()) {
            return [
                [
                    'order_number' => 1,
                    'code' => '',
                    'name_id' => '',
                    'name_en' => null,
                    'min_gpa' => null,
                    'max_gpa' => null,
                    'max_study_semesters' => null,
                    'no_retake_course' => false,
                    'no_leave_or_inactive' => false,
                    'is_new_student_only' => false,
                    'min_course_grade' => null,
                    'min_thesis_grade' => null,
                ],
            ];
        }

        return $existing
            ->values()
            ->map(static fn (CurriculumLevelGraduationPredicate $predicate): array => [
                'order_number' => (int) $predicate->order_number,
                'code' => (string) $predicate->code,
                'name_id' => (string) $predicate->name_id,
                'name_en' => filled($predicate->name_en) ? (string) $predicate->name_en : null,
                'min_gpa' => number_format((float) $predicate->min_gpa, 2, '.', ''),
                'max_gpa' => number_format((float) $predicate->max_gpa, 2, '.', ''),
                'max_study_semesters' => $predicate->max_study_semesters !== null
                    ? (int) $predicate->max_study_semesters
                    : null,
                'no_retake_course' => (bool) $predicate->no_retake_course,
                'no_leave_or_inactive' => (bool) $predicate->no_leave_or_inactive,
                'is_new_student_only' => (bool) $predicate->is_new_student_only,
                'min_course_grade' => filled($predicate->min_course_grade)
                    ? (string) $predicate->min_course_grade
                    : null,
                'min_thesis_grade' => filled($predicate->min_thesis_grade)
                    ? (string) $predicate->min_thesis_grade
                    : null,
            ])
            ->all();
    }

    /**
     * Validate, normalize, and atomically save level-scoped graduation predicates,
     * enforcing unique order_number & code, 0 <= min_gpa <= max_gpa <= 4.00,
     * and descending IPK Bawah ordering by order_number.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveLevelPredicates(
        string $curriculumYear,
        int $educationLevelId,
        array $rows,
    ): void {
        $year = trim($curriculumYear);
        $normalizedRows = $this->validateAndNormalizePredicateRows($rows);

        DB::transaction(static function () use ($year, $educationLevelId, $normalizedRows): void {
            CurriculumLevelGraduationPredicate::query()
                ->where('curriculum_year', $year)
                ->where('education_level_id', $educationLevelId)
                ->delete();

            foreach ($normalizedRows as $row) {
                CurriculumLevelGraduationPredicate::query()->create([
                    'curriculum_year' => $year,
                    'education_level_id' => $educationLevelId,
                    'order_number' => $row['order_number'],
                    'code' => $row['code'],
                    'name_id' => $row['name_id'],
                    'name_en' => $row['name_en'],
                    'min_gpa' => $row['min_gpa'],
                    'max_gpa' => $row['max_gpa'],
                    'max_study_semesters' => $row['max_study_semesters'],
                    'no_retake_course' => $row['no_retake_course'],
                    'no_leave_or_inactive' => $row['no_leave_or_inactive'],
                    'is_new_student_only' => $row['is_new_student_only'],
                    'min_course_grade' => $row['min_course_grade'],
                    'min_thesis_grade' => $row['min_thesis_grade'],
                ]);
            }
        });
    }

    /**
     * Copy level-scoped graduation predicates from a source (year, level) tuple to a distinct target tuple.
     *
     * @return array{copied: int, empty_source: bool}
     */
    public function copyLevelPredicates(
        string $sourceYear,
        int $sourceLevelId,
        string $targetYear,
        int $targetLevelId,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if ($sourceYear === $targetYear && $sourceLevelId === $targetLevelId) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.curriculum_years.academic_provisions.graduation_predicates.validation.different_source_target'),
            );
        }

        $sourceRows = $this->getLevelPredicates($sourceYear, $sourceLevelId);

        if ($sourceRows->isEmpty()) {
            return [
                'copied' => 0,
                'empty_source' => true,
            ];
        }

        $payload = $sourceRows
            ->values()
            ->map(static fn (CurriculumLevelGraduationPredicate $predicate): array => [
                'order_number' => (int) $predicate->order_number,
                'code' => (string) $predicate->code,
                'name_id' => (string) $predicate->name_id,
                'name_en' => $predicate->name_en,
                'min_gpa' => (float) $predicate->min_gpa,
                'max_gpa' => (float) $predicate->max_gpa,
                'max_study_semesters' => $predicate->max_study_semesters,
                'no_retake_course' => (bool) $predicate->no_retake_course,
                'no_leave_or_inactive' => (bool) $predicate->no_leave_or_inactive,
                'is_new_student_only' => (bool) $predicate->is_new_student_only,
                'min_course_grade' => $predicate->min_course_grade,
                'min_thesis_grade' => $predicate->min_thesis_grade,
            ])
            ->all();

        $this->saveLevelPredicates($targetYear, $targetLevelId, $payload);

        return [
            'copied' => count($payload),
            'empty_source' => false,
        ];
    }

    /**
     * Build logic-free Step 2 preview payload for the Salin Predikat Kelulusan Wizard modal.
     *
     * @return array<string, mixed>
     */
    public function buildGraduationPredicateCopyPreviewData(
        string $sourceYear,
        int $sourceLevelId,
        string $targetYear,
        int $targetLevelId,
    ): array {
        $levels = $this->getEducationLevelOptions();

        return [
            'source_summary' => [
                'level' => $levels[$sourceLevelId] ?? '-',
                'year' => $sourceYear,
            ],
            'target_summary' => [
                'level' => $levels[$targetLevelId] ?? '-',
                'year' => $targetYear,
            ],
            'rows' => $this->formatLevelPredicatesForView($sourceYear, $sourceLevelId),
        ];
    }

    /**
     * Return flat associative semester select options ('1' => 'Semester 1' .. '14' => 'Semester 14')
     * for Tab 4 (Aturan Evaluasi).
     *
     * @return array<string, string>
     */
    public static function evaluationSemesterOptions(): array
    {
        $options = [];

        for ($semester = 1; $semester <= 14; $semester++) {
            $options[(string) $semester] = __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.semester_label', [
                'semester' => $semester,
            ]);
        }

        return $options;
    }

    /**
     * Retrieve level-scoped evaluation rules (Aturan Evaluasi) ordered by semester ascending.
     *
     * @return Collection<int, CurriculumLevelEvaluationRule>
     */
    public function getEvaluationRules(string $curriculumYear, int $educationLevelId): Collection
    {
        if (! Schema::hasTable('curriculum_level_evaluation_rules')) {
            return collect();
        }

        return CurriculumLevelEvaluationRule::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('education_level_id', $educationLevelId)
            ->orderBy('semester')
            ->orderBy('id')
            ->get();
    }

    /**
     * Determine whether any evaluation rule rows exist for a (curriculum_year, education_level_id) tuple.
     */
    public function hasEvaluationRules(string $curriculumYear, int $educationLevelId): bool
    {
        if (! Schema::hasTable('curriculum_level_evaluation_rules')) {
            return false;
        }

        return CurriculumLevelEvaluationRule::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('education_level_id', $educationLevelId)
            ->exists();
    }

    /**
     * Format level-scoped evaluation rules into logic-free View Mode rows.
     *
     * @return list<array{
     *     id: int,
     *     semester: int,
     *     semester_label: string,
     *     min_total_credits: int,
     *     min_gpa_formatted: string
     * }>
     */
    public function formatEvaluationRulesForView(string $curriculumYear, int $educationLevelId): array
    {
        return $this->getEvaluationRules($curriculumYear, $educationLevelId)
            ->values()
            ->map(fn (CurriculumLevelEvaluationRule $rule): array => [
                'id' => (int) $rule->getKey(),
                'semester' => (int) $rule->semester,
                'semester_label' => __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.semester_label', [
                    'semester' => (int) $rule->semester,
                ]),
                'min_total_credits' => (int) $rule->min_total_credits,
                'min_gpa_formatted' => $this->formatIndonesianDecimal($rule->min_gpa),
            ])
            ->all();
    }

    /**
     * Prepare Repeater-ready Edit Mode rows for Aturan Evaluasi hydrated with dot-decimals.
     *
     * @return list<array{semester: string|null, min_total_credits: int|null, min_gpa: string|null}>
     */
    public function formatEvaluationRulesForEdit(string $curriculumYear, int $educationLevelId): array
    {
        $existing = $this->getEvaluationRules($curriculumYear, $educationLevelId);

        if ($existing->isEmpty()) {
            return [
                [
                    'semester' => null,
                    'min_total_credits' => null,
                    'min_gpa' => null,
                ],
            ];
        }

        return $existing
            ->values()
            ->map(static fn (CurriculumLevelEvaluationRule $rule): array => [
                'semester' => (string) $rule->semester,
                'min_total_credits' => (int) $rule->min_total_credits,
                'min_gpa' => number_format((float) $rule->min_gpa, 2, '.', ''),
            ])
            ->all();
    }

    /**
     * Validate, normalize, and atomically replace evaluation rule rows ordered by semester ascending.
     * Clears rules cleanly when $rows is empty.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveEvaluationRules(
        string $curriculumYear,
        int $educationLevelId,
        array $rows,
    ): void {
        $year = trim($curriculumYear);
        $normalizedRows = $this->validateAndNormalizeEvaluationRuleRows($rows);

        DB::transaction(static function () use ($year, $educationLevelId, $normalizedRows): void {
            CurriculumLevelEvaluationRule::query()
                ->where('curriculum_year', $year)
                ->where('education_level_id', $educationLevelId)
                ->delete();

            foreach ($normalizedRows as $row) {
                CurriculumLevelEvaluationRule::query()->create([
                    'curriculum_year' => $year,
                    'education_level_id' => $educationLevelId,
                    'semester' => $row['semester'],
                    'min_total_credits' => $row['min_total_credits'],
                    'min_gpa' => $row['min_gpa'],
                    'sort_order' => $row['sort_order'],
                ]);
            }
        });
    }

    /**
     * Copy level-scoped evaluation rules from a source (year, level) tuple to a distinct target tuple.
     *
     * @return array{copied: int, empty_source: bool}
     */
    public function copyEvaluationRules(
        string $sourceYear,
        int $sourceLevelId,
        string $targetYear,
        int $targetLevelId,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if ($sourceYear === $targetYear && $sourceLevelId === $targetLevelId) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.different_source_target'),
            );
        }

        $sourceRows = $this->getEvaluationRules($sourceYear, $sourceLevelId);

        if ($sourceRows->isEmpty()) {
            return [
                'copied' => 0,
                'empty_source' => true,
            ];
        }

        $payload = $sourceRows
            ->values()
            ->map(static fn (CurriculumLevelEvaluationRule $rule): array => [
                'semester' => (int) $rule->semester,
                'min_total_credits' => (int) $rule->min_total_credits,
                'min_gpa' => (float) $rule->min_gpa,
            ])
            ->all();

        $this->saveEvaluationRules($targetYear, $targetLevelId, $payload);

        return [
            'copied' => count($payload),
            'empty_source' => false,
        ];
    }

    /**
     * Build logic-free Step 2 preview payload for the Salin Aturan Evaluasi Wizard modal.
     *
     * @return array<string, mixed>
     */
    public function buildEvaluationRuleCopyPreviewData(
        string $sourceYear,
        int $sourceLevelId,
        string $targetYear,
        int $targetLevelId,
    ): array {
        $levels = $this->getEducationLevelOptions();

        return [
            'source_summary' => [
                'level' => $levels[$sourceLevelId] ?? '-',
                'year' => $sourceYear,
            ],
            'target_summary' => [
                'level' => $levels[$targetLevelId] ?? '-',
                'year' => $targetYear,
            ],
            'rows' => $this->formatEvaluationRulesForView($sourceYear, $sourceLevelId),
        ];
    }

    /**
     * Format a numeric value using Indonesian comma decimal formatting (e.g. "4,00", "79,99").
     */
    public function formatIndonesianDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, ',', '.');
    }

    /**
     * Normalize Indonesian comma decimals or dot decimals into a float, throwing on non-numeric input.
     */
    public function parseNumericDecimal(mixed $raw, string $errorMessage): float
    {
        if (is_int($raw) || is_float($raw)) {
            return round((float) $raw, 2);
        }

        $normalized = str_replace(',', '.', trim((string) ($raw ?? '')));

        if ($normalized === '' || ! is_numeric($normalized)) {
            throw new InvalidArgumentException($errorMessage);
        }

        return round((float) $normalized, 2);
    }

    /**
     * Scope query on curriculum_level_grade_scales by (curriculum_year, education_level_id, period_id).
     *
     * @return Builder<CurriculumLevelGradeScale>
     */
    private function queryGradeScaleScope(
        string $curriculumYear,
        int $educationLevelId,
        ?int $periodId,
    ): Builder {
        $query = CurriculumLevelGradeScale::query()
            ->where('curriculum_year', $curriculumYear)
            ->where('education_level_id', $educationLevelId);

        if ($periodId === null) {
            return $query->whereNull('ref_academic_period_id');
        }

        return $query->where('ref_academic_period_id', $periodId);
    }

    /**
     * Convert an Eloquent collection of CurriculumLevelGradeScale rows into normalized arrays.
     *
     * @param  Collection<int, CurriculumLevelGradeScale>  $rows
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
    private function mapGradeScaleCollection(Collection $rows): array
    {
        return $rows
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
     * Validate and normalize grade scale Repeater rows.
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
    private function validateAndNormalizeGradeScaleRows(array $rows): array
    {
        if ($rows === []) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.at_least_one_row'),
            );
        }

        $normalized = [];
        $seenGrades = [];
        $defaultCount = 0;
        $sortOrder = 1;

        foreach ($rows as $row) {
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

            $gradePoint = $this->parseNumericDecimal(
                $row['grade_point'] ?? null,
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_score_bounds', ['grade' => $grade]),
            );
            $minScore = $this->parseNumericDecimal(
                $row['min_score'] ?? null,
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_score_bounds', ['grade' => $grade]),
            );
            $maxScore = $this->parseNumericDecimal(
                $row['max_score'] ?? null,
                __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_score_bounds', ['grade' => $grade]),
            );

            if ($gradePoint < 0 || $gradePoint > 100 || $minScore < 0 || $minScore > 100 || $maxScore < 0 || $maxScore > 100 || $minScore > $maxScore) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.invalid_score_bounds', [
                        'grade' => $grade,
                    ]),
                );
            }

            $isDefault = (bool) ($row['is_default'] ?? false);

            if ($isDefault) {
                $defaultCount++;
            }

            if ($defaultCount > 1) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.grade_scales.validation.single_default'),
                );
            }

            $description = filled($row['description'] ?? null)
                ? mb_substr(trim((string) $row['description']), 0, 150)
                : null;

            $normalized[] = [
                'grade' => $grade,
                'grade_point' => $gradePoint,
                'min_score' => $minScore,
                'max_score' => $maxScore,
                'description' => $description,
                'is_default' => $isDefault,
                'sort_order' => $sortOrder++,
            ];
        }

        return $normalized;
    }

    /**
     * Validate and normalize credit limit (Batas SKS) Repeater rows, ensuring valid IPS bounds
     * (0.00 <= min_ips <= max_ips <= 4.00), max_credits >= 1, and non-overlapping IPS brackets.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return list<array{min_ips: float, max_ips: float, max_credits: int, sort_order: int}>
     */
    private function validateAndNormalizeCreditLimitRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $normalized = [];

        foreach (array_values($rows) as $index => $row) {
            $rowNumber = $index + 1;

            $minIps = $this->parseNumericDecimal(
                $row['min_ips'] ?? null,
                __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.invalid_ips_range', ['row' => $rowNumber]),
            );
            $maxIps = $this->parseNumericDecimal(
                $row['max_ips'] ?? null,
                __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.invalid_ips_range', ['row' => $rowNumber]),
            );

            if ($minIps < 0.0 || $minIps > 4.0 || $maxIps < 0.0 || $maxIps > 4.0 || $minIps > $maxIps) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.invalid_ips_range', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $rawCredits = $row['max_credits'] ?? null;

            if (blank($rawCredits) || ! is_numeric($rawCredits) || (int) $rawCredits < 1) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.invalid_max_credits', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $normalized[] = [
                'min_ips' => $minIps,
                'max_ips' => $maxIps,
                'max_credits' => (int) $rawCredits,
                'sort_order' => $rowNumber,
            ];
        }

        usort($normalized, static function (array $a, array $b): int {
            $cmp = $a['min_ips'] <=> $b['min_ips'];

            return $cmp !== 0 ? $cmp : ($a['max_ips'] <=> $b['max_ips']);
        });

        $previousMaxIps = null;

        foreach ($normalized as $index => &$entry) {
            if ($previousMaxIps !== null && $entry['min_ips'] <= $previousMaxIps) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.validation.overlapping_ips'),
                );
            }

            $previousMaxIps = $entry['max_ips'];
            $entry['sort_order'] = $index + 1;
        }
        unset($entry);

        return $normalized;
    }

    /**
     * Validate and normalize graduation predicate Repeater rows, enforcing unique order_number & code,
     * 0.00 <= min_gpa <= max_gpa <= 4.00, and descending IPK Bawah ordered by order_number.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return list<array{
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string|null,
     *     min_gpa: float,
     *     max_gpa: float,
     *     max_study_semesters: int|null,
     *     no_retake_course: bool,
     *     no_leave_or_inactive: bool,
     *     is_new_student_only: bool,
     *     min_course_grade: string|null,
     *     min_thesis_grade: string|null
     * }>
     */
    private function validateAndNormalizePredicateRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $normalized = [];
        $seenOrders = [];
        $seenCodes = [];

        foreach ($rows as $row) {
            $rawOrder = $row['order_number'] ?? null;

            if (blank($rawOrder) || ! is_numeric($rawOrder) || (int) $rawOrder < 1) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.order_number_required'),
                );
            }

            $orderNumber = (int) $rawOrder;

            if (array_key_exists($orderNumber, $seenOrders)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.duplicate_order_number', [
                        'number' => $orderNumber,
                    ]),
                );
            }

            $seenOrders[$orderNumber] = true;

            $code = trim((string) ($row['code'] ?? ''));

            if ($code === '' || mb_strlen($code) > 20) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.code_required'),
                );
            }

            $codeKey = mb_strtolower($code);

            if (array_key_exists($codeKey, $seenCodes)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.duplicate_code', [
                        'code' => $code,
                    ]),
                );
            }

            $seenCodes[$codeKey] = true;

            $nameId = trim((string) ($row['name_id'] ?? ''));

            if ($nameId === '' || mb_strlen($nameId) > 150) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.name_id_required', [
                        'code' => $code,
                    ]),
                );
            }

            $nameEn = filled($row['name_en'] ?? null)
                ? mb_substr(trim((string) $row['name_en']), 0, 150)
                : null;

            $minGpa = $this->parseNumericDecimal(
                $row['min_gpa'] ?? null,
                __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_gpa_range', ['code' => $code]),
            );
            $maxGpa = $this->parseNumericDecimal(
                $row['max_gpa'] ?? null,
                __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_gpa_range', ['code' => $code]),
            );

            if ($minGpa < 0.0 || $minGpa > 4.0 || $maxGpa < 0.0 || $maxGpa > 4.0 || $minGpa > $maxGpa) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_gpa_range', [
                        'code' => $code,
                    ]),
                );
            }

            $rawSemesters = $row['max_study_semesters'] ?? null;
            $maxStudySemesters = null;

            if (filled($rawSemesters)) {
                if (! is_numeric($rawSemesters) || (int) $rawSemesters < 1) {
                    throw new InvalidArgumentException(
                        __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_study_semesters', [
                            'code' => $code,
                        ]),
                    );
                }

                $maxStudySemesters = (int) $rawSemesters;
            }

            $minCourseGrade = filled($row['min_course_grade'] ?? null)
                ? mb_substr(trim((string) $row['min_course_grade']), 0, 10)
                : null;

            $minThesisGrade = filled($row['min_thesis_grade'] ?? null)
                ? mb_substr(trim((string) $row['min_thesis_grade']), 0, 10)
                : null;

            $normalized[] = [
                'order_number' => $orderNumber,
                'code' => $code,
                'name_id' => $nameId,
                'name_en' => $nameEn,
                'min_gpa' => $minGpa,
                'max_gpa' => $maxGpa,
                'max_study_semesters' => $maxStudySemesters,
                'no_retake_course' => (bool) ($row['no_retake_course'] ?? false),
                'no_leave_or_inactive' => (bool) ($row['no_leave_or_inactive'] ?? false),
                'is_new_student_only' => (bool) ($row['is_new_student_only'] ?? false),
                'min_course_grade' => $minCourseGrade,
                'min_thesis_grade' => $minThesisGrade,
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => $a['order_number'] <=> $b['order_number']);

        $previousMinGpa = null;

        foreach ($normalized as $entry) {
            if ($previousMinGpa !== null && $entry['min_gpa'] > $previousMinGpa) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.descending_min_gpa'),
                );
            }

            $previousMinGpa = $entry['min_gpa'];
        }

        return $normalized;
    }

    /**
     * Validate and normalize evaluation rule Repeater rows (semester 1..14 unique,
     * min_total_credits >= 0 integer, 0.00 <= min_gpa <= 4.00), sorted by semester ascending.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return list<array{semester: int, min_total_credits: int, min_gpa: float, sort_order: int}>
     */
    private function validateAndNormalizeEvaluationRuleRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $normalized = [];
        $seenSemesters = [];

        foreach (array_values($rows) as $index => $row) {
            $rowNumber = $index + 1;
            $rawSemester = $row['semester'] ?? null;

            if (blank($rawSemester) || ! is_numeric($rawSemester) || (int) $rawSemester < 1 || (int) $rawSemester > 14) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.invalid_semester', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $semester = (int) $rawSemester;

            if (array_key_exists($semester, $seenSemesters)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.duplicate_semester', [
                        'semester' => $semester,
                    ]),
                );
            }

            $seenSemesters[$semester] = true;

            $rawCredits = $row['min_total_credits'] ?? null;

            if (blank($rawCredits) || ! is_numeric($rawCredits) || (int) $rawCredits < 0) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.invalid_min_credits', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $minGpa = $this->parseNumericDecimal(
                $row['min_gpa'] ?? null,
                __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.invalid_min_gpa', [
                    'row' => $rowNumber,
                ]),
            );

            if ($minGpa < 0.0 || $minGpa > 4.0) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.validation.invalid_min_gpa', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $normalized[] = [
                'semester' => $semester,
                'min_total_credits' => (int) $rawCredits,
                'min_gpa' => $minGpa,
                'sort_order' => $rowNumber,
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => $a['semester'] <=> $b['semester']);

        foreach ($normalized as $index => &$entry) {
            $entry['sort_order'] = $index + 1;
        }
        unset($entry);

        return $normalized;
    }
}
