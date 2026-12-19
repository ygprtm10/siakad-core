<?php

namespace App\Services\Academic;

use App\Models\Academic\EvaluationTemplate;
use App\Models\Academic\EvaluationTemplateComponent;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum >
 * Template Evaluasi: nested parent/sub-method 100% validation & sync, 6-category
 * PDDIKTI Neo Feeder report aggregation, logic-free ViewModels, and transactional
 * cross-scope template copying with Step 2 preview payloads.
 */
class EvaluationTemplateService
{
    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
        private readonly CourseCatalogService $courseCatalogService,
        private readonly CourseEvaluationService $courseEvaluationService,
    ) {}

    /**
     * Safely parse numeric inputs including Indonesian comma decimals (e.g. "20,00" -> 20.00).
     */
    public static function normalizeDecimal(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $raw = trim(str_replace('%', '', (string) $value));

        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, ',') && str_contains($raw, '.')) {
            $lastComma = strrpos($raw, ',');
            $lastDot = strrpos($raw, '.');

            if ($lastComma !== false && $lastDot !== false && $lastComma > $lastDot) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } else {
                $raw = str_replace(',', '', $raw);
            }
        } elseif (str_contains($raw, ',')) {
            $raw = str_replace(',', '.', $raw);
        }

        if (! is_numeric($raw)) {
            return null;
        }

        return round((float) $raw, 2);
    }

    /**
     * Format a percentage cleanly: integer values as "10%", fractional values with
     * Indonesian comma decimal without trailing zeros (e.g. "12,5%"), and optional "-" for 0.
     */
    public static function formatPercentage(float $value, bool $zeroAsDash = false): string
    {
        $rounded = round($value, 2);

        if ($zeroAsDash && abs($rounded) < 0.005) {
            return '-';
        }

        if (abs($rounded - round($rounded)) < 0.005) {
            return sprintf('%d%%', (int) round($rounded));
        }

        $formatted = rtrim(rtrim(number_format($rounded, 2, ',', '.'), '0'), ',');

        return $formatted.'%';
    }

    /**
     * Build dynamic descending curriculum year options combining existing course years,
     * baseline academic years, and configured evaluation template years.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = array_keys($this->courseCatalogService->getCurriculumYearOptions());
        $years = array_map(static fn (int|string $year): string => (string) $year, $years);

        if (Schema::hasTable('evaluation_templates')) {
            $templateYears = EvaluationTemplate::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();

            $years = array_merge($years, $templateYears);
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
        return $this->courseCatalogService->getCourseTypeOptions();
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
     * Build hierarchical University -> Faculty -> Study Program filter options.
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
     * Scope an EvaluationTemplate query to the selected University / Faculty / Study Program node.
     *
     * @param  Builder<EvaluationTemplate>  $query
     * @return Builder<EvaluationTemplate>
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

        return $query->whereIn('evaluation_templates.study_program_id', $studyProgramIds);
    }

    /**
     * Build dynamic Metode Evaluasi (Unsur Nilai) select options from ref_grade_components.
     *
     * @return array<int, string>
     */
    public function getGradeElementOptions(): array
    {
        return $this->courseEvaluationService->getGradeElementOptions();
    }

    /**
     * Sum top-level component weights from draft Repeater state.
     *
     * @param  array<int|string, mixed>  $items
     */
    public function calculateTopLevelTotalWeight(array $items): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $weight = self::normalizeDecimal($item['weight'] ?? null);
            $total += $weight ?? 0.0;
        }

        return round($total, 2);
    }

    /**
     * Sum nested sub-method weights under a single parent component.
     *
     * @param  array<int|string, mixed>  $subItems
     */
    public function calculateSubComponentsTotalWeight(array $subItems): float
    {
        $total = 0.0;

        foreach ($subItems as $subItem) {
            if (! is_array($subItem)) {
                continue;
            }

            $weight = self::normalizeDecimal($subItem['weight'] ?? null);
            $total += $weight ?? 0.0;
        }

        return round($total, 2);
    }

    /**
     * Build logic-free reactive indicator ViewModel for either top-level or sub-method total percentages.
     *
     * @return array{
     *     label: string,
     *     total: float,
     *     total_display: string,
     *     is_valid: bool,
     *     invalid_hint: string
     * }
     */
    public function buildWeightIndicatorData(string $label, float $total): array
    {
        $rounded = round($total, 2);
        $isValid = abs($rounded - 100.0) <= 0.01;

        return [
            'label' => $label,
            'total' => $rounded,
            'total_display' => self::formatPercentage($rounded),
            'is_valid' => $isValid,
            'invalid_hint' => __('academic.curriculum_management.evaluation_templates.validation.must_equal_100_short'),
        ];
    }

    /**
     * Validate top-level (100%) and per-parent sub-method (100%) evaluation weights and
     * replace the template's components atomically inside a database transaction.
     *
     * @param  array<int|string, mixed>  $items
     */
    public function validateAndSyncComponents(EvaluationTemplate $template, array $items): void
    {
        $normalizedItems = array_values(array_filter(
            $items,
            static fn (mixed $item): bool => is_array($item),
        ));

        if ($normalizedItems === []) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.evaluation_templates.validation.min_one_component'),
            );
        }

        $validTypeCodes = array_keys(CourseEvaluationService::evaluationTypeSelectOptions());
        $preparedComponents = [];
        $topLevelTotal = 0.0;

        foreach ($normalizedItems as $index => $item) {
            $rowNumber = $index + 1;
            $gradeElementId = filled($item['grade_element_id'] ?? null)
                ? (int) $item['grade_element_id']
                : 0;

            if ($gradeElementId <= 0) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.evaluation_templates.validation.method_required', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $parentWeight = self::normalizeDecimal($item['weight'] ?? null);

            if ($parentWeight === null || $parentWeight <= 0.0 || $parentWeight > 100.0) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.evaluation_templates.validation.weight_positive', [
                        'row' => $rowNumber,
                    ]),
                );
            }

            $topLevelTotal = round($topLevelTotal + $parentWeight, 2);

            $rawSubItems = array_values(array_filter(
                is_array($item['sub_components'] ?? null) ? $item['sub_components'] : [],
                static fn (mixed $sub): bool => is_array($sub),
            ));

            if ($rawSubItems === []) {
                $typeCode = trim((string) ($item['evaluation_type_code'] ?? ''));

                if ($typeCode === '' || ! in_array($typeCode, $validTypeCodes, true)) {
                    throw new InvalidArgumentException(
                        __('academic.curriculum_management.evaluation_templates.validation.evaluation_type_required', [
                            'row' => $rowNumber,
                        ]),
                    );
                }

                $preparedComponents[] = [
                    'grade_element_id' => $gradeElementId,
                    'evaluation_type_code' => $typeCode,
                    'weight' => $parentWeight,
                    'is_passing_requirement' => filter_var(
                        $item['is_passing_requirement'] ?? false,
                        FILTER_VALIDATE_BOOLEAN,
                    ),
                    'sub_components' => [],
                ];

                continue;
            }

            $preparedChildren = [];
            $subTotal = 0.0;

            foreach ($rawSubItems as $subIndex => $subItem) {
                $subNumber = sprintf('%d.%d', $rowNumber, $subIndex + 1);
                $subGradeElementId = filled($subItem['grade_element_id'] ?? null)
                    ? (int) $subItem['grade_element_id']
                    : 0;

                if ($subGradeElementId <= 0) {
                    throw new InvalidArgumentException(
                        __('academic.curriculum_management.evaluation_templates.validation.sub_method_required', [
                            'row' => $subNumber,
                        ]),
                    );
                }

                $subTypeCode = trim((string) ($subItem['evaluation_type_code'] ?? ''));

                if ($subTypeCode === '' || ! in_array($subTypeCode, $validTypeCodes, true)) {
                    throw new InvalidArgumentException(
                        __('academic.curriculum_management.evaluation_templates.validation.sub_evaluation_type_required', [
                            'row' => $subNumber,
                        ]),
                    );
                }

                $subWeight = self::normalizeDecimal($subItem['weight'] ?? null);

                if ($subWeight === null || $subWeight <= 0.0 || $subWeight > 100.0) {
                    throw new InvalidArgumentException(
                        __('academic.curriculum_management.evaluation_templates.validation.sub_weight_positive', [
                            'row' => $subNumber,
                        ]),
                    );
                }

                $subTotal = round($subTotal + $subWeight, 2);

                $preparedChildren[] = [
                    'grade_element_id' => $subGradeElementId,
                    'evaluation_type_code' => $subTypeCode,
                    'weight' => $subWeight,
                    'is_passing_requirement' => filter_var(
                        $subItem['is_passing_requirement'] ?? false,
                        FILTER_VALIDATE_BOOLEAN,
                    ),
                ];
            }

            if (abs($subTotal - 100.0) > 0.01) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.evaluation_templates.validation.sub_total_must_be_100'),
                );
            }

            $preparedComponents[] = [
                'grade_element_id' => $gradeElementId,
                'evaluation_type_code' => null,
                'weight' => $parentWeight,
                'is_passing_requirement' => false,
                'sub_components' => $preparedChildren,
            ];
        }

        if (abs($topLevelTotal - 100.0) > 0.01) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.evaluation_templates.validation.total_must_be_100'),
            );
        }

        DB::transaction(static function () use ($template, $preparedComponents): void {
            EvaluationTemplateComponent::query()
                ->where('evaluation_template_id', $template->getKey())
                ->delete();

            $parentSort = 1;

            foreach ($preparedComponents as $componentData) {
                $parent = EvaluationTemplateComponent::query()->create([
                    'evaluation_template_id' => $template->getKey(),
                    'parent_id' => null,
                    'grade_element_id' => $componentData['grade_element_id'],
                    'evaluation_type_code' => $componentData['evaluation_type_code'],
                    'weight' => $componentData['weight'],
                    'is_passing_requirement' => $componentData['is_passing_requirement'],
                    'sort_order' => $parentSort,
                ]);

                $childSort = 1;

                foreach ($componentData['sub_components'] as $childData) {
                    EvaluationTemplateComponent::query()->create([
                        'evaluation_template_id' => $template->getKey(),
                        'parent_id' => $parent->getKey(),
                        'grade_element_id' => $childData['grade_element_id'],
                        'evaluation_type_code' => $childData['evaluation_type_code'],
                        'weight' => $childData['weight'],
                        'is_passing_requirement' => $childData['is_passing_requirement'],
                        'sort_order' => $childSort,
                    ]);

                    $childSort++;
                }

                $parentSort++;
            }
        });
    }

    /**
     * Aggregate effective weights across the 6 standardized PDDIKTI Neo Feeder categories.
     *
     * @return list<array{
     *     code: string,
     *     basis_no: int,
     *     basis_label: string,
     *     show_basis_cell: bool,
     *     basis_rowspan: int,
     *     component_label: string,
     *     weight: float,
     *     weight_display: string
     * }>
     */
    public function buildReportSummary(EvaluationTemplate $template): array
    {
        $sumsByCode = [];

        foreach (CourseEvaluationService::neoFeederEvaluationTypes() as $type) {
            $sumsByCode[$type['code']] = 0.0;
        }

        $topLevel = $template->topLevelComponents()
            ->with('children')
            ->get();

        foreach ($topLevel as $parent) {
            $parentWeight = (float) $parent->weight;

            if ($parent->children->isNotEmpty()) {
                foreach ($parent->children as $child) {
                    $code = (string) ($child->evaluation_type_code ?? '');

                    if (array_key_exists($code, $sumsByCode)) {
                        $effectiveWeight = round(($parentWeight * (float) $child->weight) / 100.0, 2);
                        $sumsByCode[$code] = round($sumsByCode[$code] + $effectiveWeight, 2);
                    }
                }

                continue;
            }

            $code = (string) ($parent->evaluation_type_code ?? '');

            if (array_key_exists($code, $sumsByCode)) {
                $sumsByCode[$code] = round($sumsByCode[$code] + $parentWeight, 2);
            }
        }

        $rows = [];

        foreach (CourseEvaluationService::neoFeederEvaluationTypes() as $type) {
            $weight = $sumsByCode[$type['code']] ?? 0.0;

            $rows[] = [
                'code' => $type['code'],
                'basis_no' => $type['basis_no'],
                'basis_label' => $type['basis_label'],
                'show_basis_cell' => $type['show_basis_cell'],
                'basis_rowspan' => $type['basis_rowspan'],
                'component_label' => $type['component_label'],
                'weight' => $weight,
                'weight_display' => self::formatPercentage($weight, zeroAsDash: true),
            ];
        }

        return $rows;
    }

    /**
     * Prepare logic-free parent and indented child rows for View Mode and Copy Preview.
     *
     * @return array{
     *     is_empty: bool,
     *     rows: list<array{
     *         number: string,
     *         is_child: bool,
     *         has_children: bool,
     *         method_name: string,
     *         type_label: string,
     *         weight: float,
     *         weight_display: string,
     *         passing_label: string,
     *         is_passing: bool,
     *         show_passing_badge: bool
     *     }>,
     *     total_weight_value: float,
     *     total_weight: string
     * }
     */
    public function formatComponentsForView(EvaluationTemplate $template): array
    {
        $topLevel = $template->topLevelComponents()
            ->with(['gradeElement', 'children.gradeElement'])
            ->get();

        if ($topLevel->isEmpty()) {
            return [
                'is_empty' => true,
                'rows' => [],
                'total_weight_value' => 0.0,
                'total_weight' => self::formatPercentage(0.0),
            ];
        }

        $rows = [];
        $totalWeight = 0.0;
        $parentNumber = 1;

        foreach ($topLevel as $parent) {
            $hasChildren = $parent->children->isNotEmpty();
            $parentWeight = round((float) $parent->weight, 2);
            $totalWeight = round($totalWeight + $parentWeight, 2);

            $rows[] = [
                'number' => (string) $parentNumber,
                'is_child' => false,
                'has_children' => $hasChildren,
                'method_name' => $parent->display_name,
                'type_label' => $hasChildren
                    ? '-'
                    : CourseEvaluationService::resolveEvaluationTypeLabel($parent->evaluation_type_code),
                'weight' => $parentWeight,
                'weight_display' => self::formatPercentage($parentWeight),
                'passing_label' => $hasChildren
                    ? '-'
                    : ($parent->is_passing_requirement
                        ? __('academic.curriculum_management.evaluation_templates.passing.required')
                        : __('academic.curriculum_management.evaluation_templates.passing.optional')),
                'is_passing' => ! $hasChildren && (bool) $parent->is_passing_requirement,
                'show_passing_badge' => ! $hasChildren,
            ];

            $childNumber = 1;

            foreach ($parent->children as $child) {
                $childWeight = round((float) $child->weight, 2);

                $rows[] = [
                    'number' => sprintf('%d.%d', $parentNumber, $childNumber),
                    'is_child' => true,
                    'has_children' => false,
                    'method_name' => $child->display_name,
                    'type_label' => CourseEvaluationService::resolveEvaluationTypeLabel($child->evaluation_type_code),
                    'weight' => $childWeight,
                    'weight_display' => self::formatPercentage($childWeight),
                    'passing_label' => $child->is_passing_requirement
                        ? __('academic.curriculum_management.evaluation_templates.passing.required')
                        : __('academic.curriculum_management.evaluation_templates.passing.optional'),
                    'is_passing' => (bool) $child->is_passing_requirement,
                    'show_passing_badge' => true,
                ];

                $childNumber++;
            }

            $parentNumber++;
        }

        return [
            'is_empty' => false,
            'rows' => $rows,
            'total_weight_value' => $totalWeight,
            'total_weight' => self::formatPercentage($totalWeight),
        ];
    }

    /**
     * Hydrate nested Repeater form state for EditEvaluationTemplate.
     *
     * @return list<array<string, mixed>>
     */
    public function buildComponentsFormState(EvaluationTemplate $template): array
    {
        $topLevel = $template->topLevelComponents()
            ->with('children')
            ->get();

        if ($topLevel->isEmpty()) {
            return [[
                'grade_element_id' => null,
                'evaluation_type_code' => null,
                'weight' => null,
                'is_passing_requirement' => '0',
                'sub_components' => [],
            ]];
        }

        return $topLevel
            ->map(static fn (EvaluationTemplateComponent $parent): array => [
                'grade_element_id' => (int) $parent->grade_element_id,
                'evaluation_type_code' => $parent->evaluation_type_code,
                'weight' => number_format((float) $parent->weight, 2, '.', ''),
                'is_passing_requirement' => $parent->is_passing_requirement ? '1' : '0',
                'sub_components' => $parent->children
                    ->map(static fn (EvaluationTemplateComponent $child): array => [
                        'grade_element_id' => (int) $child->grade_element_id,
                        'evaluation_type_code' => $child->evaluation_type_code,
                        'weight' => number_format((float) $child->weight, 2, '.', ''),
                        'is_passing_requirement' => $child->is_passing_requirement ? '1' : '0',
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Build logic-free top metadata summary strip data for ViewEvaluationTemplate.
     *
     * @return array{
     *     labels: array{curriculum_year: string, study_program: string, course_type: string},
     *     summary: array{curriculum_year: string, study_program: string, course_type: string}
     * }
     */
    public function buildSummaryStripData(EvaluationTemplate $template): array
    {
        $template->loadMissing(['studyProgram', 'courseType']);

        return [
            'labels' => [
                'curriculum_year' => __('academic.curriculum_management.evaluation_templates.fields.curriculum_year'),
                'study_program' => __('academic.curriculum_management.evaluation_templates.fields.study_program'),
                'course_type' => __('academic.curriculum_management.evaluation_templates.fields.course_type'),
            ],
            'summary' => [
                'curriculum_year' => (string) $template->curriculum_year,
                'study_program' => (string) ($template->studyProgram?->formatted_name ?: '-'),
                'course_type' => (string) ($template->courseType?->name ?: '-'),
            ],
        ];
    }

    /**
     * Find an EvaluationTemplate matching the exact (study_program_id, curriculum_year, course_type_id) scope.
     */
    public function findTemplateByScope(
        int $studyProgramId,
        string $curriculumYear,
        int $courseTypeId,
    ): ?EvaluationTemplate {
        $normalizedYear = trim($curriculumYear);

        if ($studyProgramId <= 0 || $normalizedYear === '' || $courseTypeId <= 0) {
            return null;
        }

        return EvaluationTemplate::query()
            ->withoutUnitScope()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', $normalizedYear)
            ->where('course_type_id', $courseTypeId)
            ->first();
    }

    /**
     * Determine whether a source template exists with at least one component for the given scope.
     */
    public function hasTemplateForScope(
        int $studyProgramId,
        string $curriculumYear,
        int $courseTypeId,
    ): bool {
        $template = $this->findTemplateByScope($studyProgramId, $curriculumYear, $courseTypeId);

        if (! $template instanceof EvaluationTemplate) {
            return false;
        }

        return $template->topLevelComponents()->exists();
    }

    /**
     * Build logic-free Step 2 preview payload for the Salin Template Evaluasi Wizard modal.
     *
     * @return array<string, mixed>
     */
    public function buildCopyPreviewData(
        int $sourceStudyProgramId,
        string $sourceYear,
        int $sourceCourseTypeId,
        int $targetStudyProgramId,
        string $targetYear,
        int $targetCourseTypeId,
    ): array {
        $sourceProgram = StudyProgram::query()->withoutUnitScope()->find($sourceStudyProgramId);
        $targetProgram = StudyProgram::query()->withoutUnitScope()->find($targetStudyProgramId);
        $sourceCourseType = RefCourseType::query()->find($sourceCourseTypeId);
        $targetCourseType = RefCourseType::query()->find($targetCourseTypeId);

        $sourceTemplate = $this->findTemplateByScope($sourceStudyProgramId, $sourceYear, $sourceCourseTypeId);
        $targetTemplate = $this->findTemplateByScope($targetStudyProgramId, $targetYear, $targetCourseTypeId);

        $componentsView = $sourceTemplate instanceof EvaluationTemplate
            ? $this->formatComponentsForView($sourceTemplate)
            : [
                'is_empty' => true,
                'rows' => [],
                'total_weight_value' => 0.0,
                'total_weight' => self::formatPercentage(0.0),
            ];

        $reportRows = $sourceTemplate instanceof EvaluationTemplate
            ? $this->buildReportSummary($sourceTemplate)
            : [];

        return [
            'source_summary' => [
                'program' => (string) ($sourceProgram?->formatted_name ?: '-'),
                'year' => trim($sourceYear) ?: '-',
                'course_type' => (string) ($sourceCourseType?->name ?: '-'),
            ],
            'target_summary' => [
                'program' => (string) ($targetProgram?->formatted_name ?: '-'),
                'year' => trim($targetYear) ?: '-',
                'course_type' => (string) ($targetCourseType?->name ?: '-'),
            ],
            'has_target_existing' => $targetTemplate instanceof EvaluationTemplate,
            'components_view' => $componentsView,
            'report_rows' => $reportRows,
        ];
    }

    /**
     * Atomically copy an EvaluationTemplate (including all parent and nested sub-method components)
     * from a source (study_program_id, curriculum_year, course_type_id) scope to a distinct target scope.
     *
     * @return array{template_id: int, components_copied: int, overwritten: bool}
     */
    public function copyTemplate(
        int $sourceStudyProgramId,
        string $sourceYear,
        int $sourceCourseTypeId,
        int $targetStudyProgramId,
        string $targetYear,
        int $targetCourseTypeId,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if (
            $sourceStudyProgramId === $targetStudyProgramId
            && $sourceYear === $targetYear
            && $sourceCourseTypeId === $targetCourseTypeId
        ) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.evaluation_templates.validation.different_source_target'),
            );
        }

        $sourceTemplate = $this->findTemplateByScope($sourceStudyProgramId, $sourceYear, $sourceCourseTypeId);

        if (! $sourceTemplate instanceof EvaluationTemplate) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.evaluation_templates.validation.source_not_found'),
            );
        }

        $sourceParents = $sourceTemplate->topLevelComponents()
            ->with('children')
            ->get();

        if ($sourceParents->isEmpty()) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.evaluation_templates.validation.source_not_found'),
            );
        }

        return DB::transaction(static function () use (
            $targetStudyProgramId,
            $targetYear,
            $targetCourseTypeId,
            $sourceParents,
        ): array {
            $targetTemplate = EvaluationTemplate::query()
                ->withoutUnitScope()
                ->where('study_program_id', $targetStudyProgramId)
                ->where('curriculum_year', $targetYear)
                ->where('course_type_id', $targetCourseTypeId)
                ->first();

            $overwritten = $targetTemplate instanceof EvaluationTemplate;

            if (! $targetTemplate instanceof EvaluationTemplate) {
                $targetTemplate = EvaluationTemplate::query()->create([
                    'study_program_id' => $targetStudyProgramId,
                    'curriculum_year' => $targetYear,
                    'course_type_id' => $targetCourseTypeId,
                ]);
            }

            EvaluationTemplateComponent::query()
                ->where('evaluation_template_id', $targetTemplate->getKey())
                ->delete();

            $componentsCopied = 0;

            foreach ($sourceParents as $sourceParent) {
                $clonedParent = EvaluationTemplateComponent::query()->create([
                    'evaluation_template_id' => $targetTemplate->getKey(),
                    'parent_id' => null,
                    'grade_element_id' => $sourceParent->grade_element_id,
                    'evaluation_type_code' => $sourceParent->evaluation_type_code,
                    'weight' => $sourceParent->weight,
                    'is_passing_requirement' => $sourceParent->is_passing_requirement,
                    'sort_order' => $sourceParent->sort_order,
                ]);

                $componentsCopied++;

                foreach ($sourceParent->children as $sourceChild) {
                    EvaluationTemplateComponent::query()->create([
                        'evaluation_template_id' => $targetTemplate->getKey(),
                        'parent_id' => $clonedParent->getKey(),
                        'grade_element_id' => $sourceChild->grade_element_id,
                        'evaluation_type_code' => $sourceChild->evaluation_type_code,
                        'weight' => $sourceChild->weight,
                        'is_passing_requirement' => $sourceChild->is_passing_requirement,
                        'sort_order' => $sourceChild->sort_order,
                    ]);

                    $componentsCopied++;
                }
            }

            return [
                'template_id' => (int) $targetTemplate->getKey(),
                'components_copied' => $componentsCopied,
                'overwritten' => $overwritten,
            ];
        });
    }
}
