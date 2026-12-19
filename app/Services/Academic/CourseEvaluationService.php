<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CourseEvaluationComponent;
use App\Models\Academic\CourseEvaluationReport;
use App\Models\Academic\EvaluationTemplate;
use App\Models\Reference\RefGradeComponent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum > Mata Kuliah >
 * Rencana Evaluasi: 6 standardized PDDIKTI Neo Feeder evaluation types, nested component sync
 * with strict 100% validation, zero-double-counting leaf weight aggregation, report description
 * persistence, and transactional Reset Data institutional default template application.
 */
class CourseEvaluationService
{
    public const TYPE_PARTICIPATORY = 'participatory_activity';

    public const TYPE_PROJECT_RESULT = 'project_result';

    public const TYPE_COGNITIVE_ASSIGNMENT = 'cognitive_assignment';

    public const TYPE_COGNITIVE_QUIZ = 'cognitive_quiz';

    public const TYPE_COGNITIVE_MIDTERM = 'cognitive_midterm';

    public const TYPE_COGNITIVE_FINAL = 'cognitive_final';

    /**
     * Return the exact 6 ordered PDDIKTI Neo Feeder evaluation types.
     *
     * @return list<array{
     *     code: string,
     *     basis_no: int,
     *     basis_label: string,
     *     component_label: string,
     *     select_label: string,
     *     show_basis_cell: bool,
     *     basis_rowspan: int
     * }>
     */
    public static function neoFeederEvaluationTypes(): array
    {
        return [
            [
                'code' => self::TYPE_PARTICIPATORY,
                'basis_no' => 1,
                'basis_label' => 'Aktivitas Partisipatif',
                'component_label' => '-',
                'select_label' => 'Aktivitas Partisipatif',
                'show_basis_cell' => true,
                'basis_rowspan' => 1,
            ],
            [
                'code' => self::TYPE_PROJECT_RESULT,
                'basis_no' => 2,
                'basis_label' => 'Hasil Proyek',
                'component_label' => '-',
                'select_label' => 'Hasil Proyek',
                'show_basis_cell' => true,
                'basis_rowspan' => 1,
            ],
            [
                'code' => self::TYPE_COGNITIVE_ASSIGNMENT,
                'basis_no' => 3,
                'basis_label' => 'Kognitif / Pengetahuan',
                'component_label' => 'Tugas',
                'select_label' => 'Kognitif / Pengetahuan - Tugas',
                'show_basis_cell' => true,
                'basis_rowspan' => 4,
            ],
            [
                'code' => self::TYPE_COGNITIVE_QUIZ,
                'basis_no' => 3,
                'basis_label' => 'Kognitif / Pengetahuan',
                'component_label' => 'Quiz',
                'select_label' => 'Kognitif / Pengetahuan - Quiz',
                'show_basis_cell' => false,
                'basis_rowspan' => 0,
            ],
            [
                'code' => self::TYPE_COGNITIVE_MIDTERM,
                'basis_no' => 3,
                'basis_label' => 'Kognitif / Pengetahuan',
                'component_label' => 'Ujian Tengah Semester',
                'select_label' => 'Kognitif / Pengetahuan - Ujian Tengah Semester',
                'show_basis_cell' => false,
                'basis_rowspan' => 0,
            ],
            [
                'code' => self::TYPE_COGNITIVE_FINAL,
                'basis_no' => 3,
                'basis_label' => 'Kognitif / Pengetahuan',
                'component_label' => 'Ujian Akhir Semester',
                'select_label' => 'Kognitif / Pengetahuan - Ujian Akhir Semester',
                'show_basis_cell' => false,
                'basis_rowspan' => 0,
            ],
        ];
    }

    /**
     * Build select options for Jenis Evaluasi keyed by standardized Neo Feeder code.
     *
     * @return array<string, string>
     */
    public static function evaluationTypeSelectOptions(): array
    {
        $options = [];

        foreach (self::neoFeederEvaluationTypes() as $item) {
            $options[$item['code']] = $item['select_label'];
        }

        return $options;
    }

    /**
     * Resolve human-readable Jenis Evaluasi label for a stored Neo Feeder code.
     */
    public static function resolveEvaluationTypeLabel(?string $code): string
    {
        if (! filled($code)) {
            return '-';
        }

        return self::evaluationTypeSelectOptions()[(string) $code] ?? (string) $code;
    }

    /**
     * Format a percentage value in Indonesian comma-decimal style (e.g. "20,00%").
     */
    public static function formatPercentage(float $value): string
    {
        return number_format($value, 2, ',', '.').'%';
    }

    /**
     * Build dynamic Metode Evaluasi (Unsur Nilai) select options from ref_grade_components.
     *
     * @return array<int, string>
     */
    public function getGradeElementOptions(): array
    {
        if (! Schema::hasTable('ref_grade_components')) {
            return [];
        }

        return RefGradeComponent::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Compute effective total weight from nested Repeater draft state without double-counting parents.
     *
     * @param  array<int|string, mixed>  $items
     */
    public function calculateDraftTotalWeight(array $items): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $subItems = is_array($item['sub_components'] ?? null) ? $item['sub_components'] : [];

            if ($subItems !== []) {
                foreach ($subItems as $subItem) {
                    if (! is_array($subItem)) {
                        continue;
                    }

                    $total += (float) ($subItem['weight'] ?? 0);
                }

                continue;
            }

            $total += (float) ($item['weight'] ?? 0);
        }

        return round($total, 2);
    }

    /**
     * Recompute the 6 PDDIKTI Neo Feeder Pelaporan Metode Evaluasi weights strictly from leaf
     * CourseEvaluationComponent rows (preventing double-counting when sub-methods exist),
     * while preserving any existing bilingual descriptions.
     */
    public function recalculateReportWeights(Course $course): void
    {
        $sumsByCode = [];

        foreach (self::neoFeederEvaluationTypes() as $type) {
            $sumsByCode[$type['code']] = 0.0;
        }

        $topLevel = $course->evaluationComponents()
            ->with('children')
            ->get();

        foreach ($topLevel as $parent) {
            if ($parent->children->isNotEmpty()) {
                foreach ($parent->children as $child) {
                    $code = filled($child->evaluation_type_code)
                        ? (string) $child->evaluation_type_code
                        : (string) ($parent->evaluation_type_code ?? '');

                    if (array_key_exists($code, $sumsByCode)) {
                        $sumsByCode[$code] = round($sumsByCode[$code] + (float) $child->weight, 2);
                    }
                }

                continue;
            }

            $code = (string) ($parent->evaluation_type_code ?? '');

            if (array_key_exists($code, $sumsByCode)) {
                $sumsByCode[$code] = round($sumsByCode[$code] + (float) $parent->weight, 2);
            }
        }

        foreach ($sumsByCode as $code => $weight) {
            $existing = CourseEvaluationReport::query()
                ->where('course_id', $course->getKey())
                ->where('evaluation_type_code', $code)
                ->first();

            if ($existing instanceof CourseEvaluationReport) {
                $existing->update(['weight' => $weight]);
            } else {
                CourseEvaluationReport::query()->create([
                    'course_id' => $course->getKey(),
                    'evaluation_type_code' => $code,
                    'weight' => $weight,
                    'description_id' => null,
                    'description_en' => null,
                ]);
            }
        }
    }

    /**
     * Validate 100% total weight (when non-empty), replace nested evaluation components
     * transactionally, and synchronize Pelaporan Metode Evaluasi weights.
     *
     * @param  array<int|string, mixed>  $items
     */
    public function syncComponents(Course $course, array $items): void
    {
        $normalizedItems = array_values(array_filter(
            $items,
            static fn (mixed $item): bool => is_array($item),
        ));

        if ($normalizedItems !== []) {
            $effectiveTotal = $this->calculateDraftTotalWeight($normalizedItems);

            if (abs($effectiveTotal - 100.0) > 0.01) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.courses.evaluation.validation.total_must_be_100', [
                        'total' => self::formatPercentage($effectiveTotal),
                    ]),
                );
            }
        }

        DB::transaction(function () use ($course, $normalizedItems): void {
            CourseEvaluationComponent::query()
                ->where('course_id', $course->getKey())
                ->delete();

            $parentSort = 1;

            foreach ($normalizedItems as $item) {
                $subItems = array_values(array_filter(
                    is_array($item['sub_components'] ?? null) ? $item['sub_components'] : [],
                    static fn (mixed $sub): bool => is_array($sub),
                ));

                $parentTypeCode = filled($item['evaluation_type_code'] ?? null)
                    ? (string) $item['evaluation_type_code']
                    : null;

                $parentWeight = $subItems !== []
                    ? round(array_reduce(
                        $subItems,
                        static fn (float $carry, array $sub): float => $carry + (float) ($sub['weight'] ?? 0),
                        0.0,
                    ), 2)
                    : round((float) ($item['weight'] ?? 0), 2);

                $parent = CourseEvaluationComponent::query()->create([
                    'course_id' => $course->getKey(),
                    'parent_id' => null,
                    'grade_element_id' => filled($item['grade_element_id'] ?? null) ? (int) $item['grade_element_id'] : null,
                    'custom_name' => filled($item['custom_name'] ?? null) ? trim((string) $item['custom_name']) : null,
                    'evaluation_type_code' => $parentTypeCode,
                    'weight' => $parentWeight,
                    'is_passing_requirement' => filter_var($item['is_passing_requirement'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'sort_order' => $parentSort,
                ]);

                $childSort = 1;

                foreach ($subItems as $sub) {
                    $childTypeCode = filled($sub['evaluation_type_code'] ?? null)
                        ? (string) $sub['evaluation_type_code']
                        : $parentTypeCode;

                    CourseEvaluationComponent::query()->create([
                        'course_id' => $course->getKey(),
                        'parent_id' => $parent->getKey(),
                        'grade_element_id' => filled($sub['grade_element_id'] ?? null) ? (int) $sub['grade_element_id'] : null,
                        'custom_name' => filled($sub['custom_name'] ?? null) ? trim((string) $sub['custom_name']) : null,
                        'evaluation_type_code' => $childTypeCode,
                        'weight' => round((float) ($sub['weight'] ?? 0), 2),
                        'is_passing_requirement' => filter_var($sub['is_passing_requirement'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'sort_order' => $childSort,
                    ]);

                    $childSort++;
                }

                $parentSort++;
            }

            $this->recalculateReportWeights($course);
        });
    }

    /**
     * Save Indonesian & English descriptions for the 6 PDDIKTI Neo Feeder report rows
     * inside a transaction and re-sync authoritative weights from leaf components.
     *
     * @param  array<string, array{description_id?: string|null, description_en?: string|null}>  $descriptionsByCode
     */
    public function saveReportDescriptions(Course $course, array $descriptionsByCode): void
    {
        DB::transaction(function () use ($course, $descriptionsByCode): void {
            foreach (self::neoFeederEvaluationTypes() as $type) {
                $code = $type['code'];
                $payload = $descriptionsByCode[$code] ?? [];
                $descId = trim((string) ($payload['description_id'] ?? ''));
                $descEn = trim((string) ($payload['description_en'] ?? ''));

                CourseEvaluationReport::query()->updateOrCreate(
                    [
                        'course_id' => $course->getKey(),
                        'evaluation_type_code' => $code,
                    ],
                    [
                        'description_id' => $descId !== '' ? $descId : null,
                        'description_en' => $descEn !== '' ? $descEn : null,
                    ],
                );
            }

            $this->recalculateReportWeights($course);
        });
    }

    /**
     * Transactionally reset the course's Komponen Evaluasi by pulling from the matching
     * Manajemen Kurikulum > Template Evaluasi record (study_program_id, curriculum_year,
     * course_type_id) first, converting any sub-method shares into effective course weights,
     * and falling back to the institutional 4-item default when no matching template exists.
     */
    public function resetToDefaultTemplate(Course $course): void
    {
        if (
            $course->course_type_id !== null
            && Schema::hasTable('evaluation_templates')
            && Schema::hasTable('evaluation_template_components')
        ) {
            $matchingTemplate = EvaluationTemplate::query()
                ->withoutUnitScope()
                ->where('study_program_id', $course->study_program_id)
                ->where('curriculum_year', trim((string) $course->curriculum_year))
                ->where('course_type_id', $course->course_type_id)
                ->with('topLevelComponents.children')
                ->first();

            if (
                $matchingTemplate instanceof EvaluationTemplate
                && $matchingTemplate->topLevelComponents->isNotEmpty()
            ) {
                $templateItems = [];

                foreach ($matchingTemplate->topLevelComponents as $parent) {
                    $parentWeight = round((float) $parent->weight, 2);
                    $children = $parent->children;

                    if ($children->isNotEmpty()) {
                        $subItems = [];
                        $effectiveSum = 0.0;
                        $childCount = $children->count();

                        foreach ($children->values() as $childIndex => $child) {
                            $effectiveWeight = round(($parentWeight * (float) $child->weight) / 100.0, 2);

                            if ($childIndex === $childCount - 1) {
                                $residual = round($parentWeight - ($effectiveSum + $effectiveWeight), 2);
                                if (abs($residual) <= 0.05) {
                                    $effectiveWeight = round($effectiveWeight + $residual, 2);
                                }
                            }

                            $effectiveSum = round($effectiveSum + $effectiveWeight, 2);

                            $subItems[] = [
                                'grade_element_id' => (int) $child->grade_element_id,
                                'custom_name' => null,
                                'evaluation_type_code' => $child->evaluation_type_code,
                                'weight' => $effectiveWeight,
                                'is_passing_requirement' => (bool) $child->is_passing_requirement,
                            ];
                        }

                        $templateItems[] = [
                            'grade_element_id' => (int) $parent->grade_element_id,
                            'custom_name' => null,
                            'evaluation_type_code' => null,
                            'weight' => $parentWeight,
                            'is_passing_requirement' => false,
                            'sub_components' => $subItems,
                        ];

                        continue;
                    }

                    $templateItems[] = [
                        'grade_element_id' => (int) $parent->grade_element_id,
                        'custom_name' => null,
                        'evaluation_type_code' => $parent->evaluation_type_code,
                        'weight' => $parentWeight,
                        'is_passing_requirement' => (bool) $parent->is_passing_requirement,
                        'sub_components' => [],
                    ];
                }

                $this->syncComponents($course, $templateItems);

                return;
            }
        }

        $elementsByName = RefGradeComponent::query()
            ->get(['id', 'name'])
            ->mapWithKeys(static fn (RefGradeComponent $element): array => [
                mb_strtoupper(trim((string) $element->name)) => (int) $element->getKey(),
            ])
            ->all();

        $template = [
            [
                'name' => 'TUGAS INDIVIDU',
                'evaluation_type_code' => self::TYPE_COGNITIVE_ASSIGNMENT,
                'weight' => 20.00,
                'is_passing_requirement' => false,
            ],
            [
                'name' => 'UTS',
                'evaluation_type_code' => self::TYPE_COGNITIVE_MIDTERM,
                'weight' => 30.00,
                'is_passing_requirement' => false,
            ],
            [
                'name' => 'UAS',
                'evaluation_type_code' => self::TYPE_COGNITIVE_FINAL,
                'weight' => 40.00,
                'is_passing_requirement' => false,
            ],
            [
                'name' => 'KEHADIRAN',
                'evaluation_type_code' => self::TYPE_PARTICIPATORY,
                'weight' => 10.00,
                'is_passing_requirement' => false,
            ],
        ];

        $items = [];

        foreach ($template as $entry) {
            $gradeElementId = $elementsByName[$entry['name']] ?? null;

            $items[] = [
                'grade_element_id' => $gradeElementId,
                'custom_name' => $gradeElementId === null ? $entry['name'] : null,
                'evaluation_type_code' => $entry['evaluation_type_code'],
                'weight' => $entry['weight'],
                'is_passing_requirement' => $entry['is_passing_requirement'],
                'sub_components' => [],
            ];
        }

        $this->syncComponents($course, $items);
    }

    /**
     * Prepare logic-free ViewModel rows for Section 1 (Komponen Evaluasi) View Mode.
     *
     * @return array{
     *     is_empty: bool,
     *     rows: list<array{
     *         number: string,
     *         is_child: bool,
     *         method_name: string,
     *         type_label: string,
     *         weight_display: string,
     *         passing_label: string,
     *         is_passing: bool
     *     }>,
     *     total_display: string
     * }
     */
    public function buildComponentViewRows(Course $course): array
    {
        $topLevel = $course->evaluationComponents()
            ->with(['gradeElement', 'children.gradeElement'])
            ->get();

        if ($topLevel->isEmpty()) {
            return [
                'is_empty' => true,
                'rows' => [],
                'total_display' => self::formatPercentage(0.0),
            ];
        }

        $rows = [];
        $effectiveTotal = 0.0;
        $parentNumber = 1;

        foreach ($topLevel as $parent) {
            $hasChildren = $parent->children->isNotEmpty();
            $parentWeight = $hasChildren
                ? round((float) $parent->children->sum('weight'), 2)
                : round((float) $parent->weight, 2);

            $effectiveTotal = round($effectiveTotal + $parentWeight, 2);

            $rows[] = [
                'number' => (string) $parentNumber,
                'is_child' => false,
                'method_name' => $parent->display_name,
                'type_label' => self::resolveEvaluationTypeLabel($parent->evaluation_type_code),
                'weight_display' => self::formatPercentage($parentWeight),
                'passing_label' => $parent->is_passing_requirement
                    ? __('academic.curriculum_management.courses.evaluation.passing.required')
                    : __('academic.curriculum_management.courses.evaluation.passing.optional'),
                'is_passing' => (bool) $parent->is_passing_requirement,
            ];

            $childNumber = 1;

            foreach ($parent->children as $child) {
                $childTypeCode = filled($child->evaluation_type_code)
                    ? (string) $child->evaluation_type_code
                    : $parent->evaluation_type_code;

                $rows[] = [
                    'number' => sprintf('%d.%d', $parentNumber, $childNumber),
                    'is_child' => true,
                    'method_name' => $child->display_name,
                    'type_label' => self::resolveEvaluationTypeLabel($childTypeCode),
                    'weight_display' => self::formatPercentage((float) $child->weight),
                    'passing_label' => $child->is_passing_requirement
                        ? __('academic.curriculum_management.courses.evaluation.passing.required')
                        : __('academic.curriculum_management.courses.evaluation.passing.optional'),
                    'is_passing' => (bool) $child->is_passing_requirement,
                ];

                $childNumber++;
            }

            $parentNumber++;
        }

        return [
            'is_empty' => false,
            'rows' => $rows,
            'total_display' => self::formatPercentage($effectiveTotal),
        ];
    }

    /**
     * Prepare logic-free ViewModel rows for Section 2 (Pelaporan Metode Evaluasi) View Mode.
     *
     * @return list<array{
     *     code: string,
     *     basis_no: int,
     *     basis_label: string,
     *     show_basis_cell: bool,
     *     basis_rowspan: int,
     *     component_label: string,
     *     weight_display: string,
     *     description_id: string,
     *     description_en: string
     * }>
     */
    public function buildReportViewRows(Course $course): array
    {
        $reportsByCode = $course->evaluationReports()
            ->get()
            ->keyBy('evaluation_type_code');

        $rows = [];

        foreach (self::neoFeederEvaluationTypes() as $type) {
            /** @var CourseEvaluationReport|null $report */
            $report = $reportsByCode->get($type['code']);
            $weight = $report instanceof CourseEvaluationReport ? (float) $report->weight : 0.0;

            $rows[] = [
                'code' => $type['code'],
                'basis_no' => $type['basis_no'],
                'basis_label' => $type['basis_label'],
                'show_basis_cell' => $type['show_basis_cell'],
                'basis_rowspan' => $type['basis_rowspan'],
                'component_label' => $type['component_label'],
                'weight_display' => $weight > 0 ? self::formatPercentage($weight) : '-',
                'description_id' => $report instanceof CourseEvaluationReport && filled($report->description_id)
                    ? (string) $report->description_id
                    : '-',
                'description_en' => $report instanceof CourseEvaluationReport && filled($report->description_en)
                    ? (string) $report->description_en
                    : '-',
            ];
        }

        return $rows;
    }

    /**
     * Hydrate the nested Repeater Edit Mode form state for Section 1 (Komponen Evaluasi).
     *
     * @return list<array<string, mixed>>
     */
    public function buildComponentsFormState(Course $course): array
    {
        $topLevel = $course->evaluationComponents()
            ->with('children')
            ->get();

        if ($topLevel->isEmpty()) {
            return [[
                'grade_element_id' => null,
                'custom_name' => null,
                'evaluation_type_code' => null,
                'weight' => 0,
                'is_passing_requirement' => '0',
                'sub_components' => [],
            ]];
        }

        return $topLevel
            ->map(static fn (CourseEvaluationComponent $parent): array => [
                'grade_element_id' => $parent->grade_element_id !== null ? (int) $parent->grade_element_id : null,
                'custom_name' => $parent->custom_name,
                'evaluation_type_code' => $parent->evaluation_type_code,
                'weight' => (float) $parent->weight,
                'is_passing_requirement' => $parent->is_passing_requirement ? '1' : '0',
                'sub_components' => $parent->children
                    ->map(static fn (CourseEvaluationComponent $child): array => [
                        'grade_element_id' => $child->grade_element_id !== null ? (int) $child->grade_element_id : null,
                        'custom_name' => $child->custom_name,
                        'evaluation_type_code' => $child->evaluation_type_code,
                        'weight' => (float) $child->weight,
                        'is_passing_requirement' => $child->is_passing_requirement ? '1' : '0',
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Hydrate the 6-row Edit Mode form state for Section 2 (Pelaporan Metode Evaluasi).
     *
     * @return array<string, array{weight_display: string, description_id: ?string, description_en: ?string}>
     */
    public function buildReportsFormState(Course $course): array
    {
        $reportsByCode = $course->evaluationReports()
            ->get()
            ->keyBy('evaluation_type_code');

        $state = [];

        foreach (self::neoFeederEvaluationTypes() as $type) {
            /** @var CourseEvaluationReport|null $report */
            $report = $reportsByCode->get($type['code']);
            $weight = $report instanceof CourseEvaluationReport ? (float) $report->weight : 0.0;

            $state[$type['code']] = [
                'weight_display' => $weight > 0 ? self::formatPercentage($weight) : '-',
                'description_id' => $report instanceof CourseEvaluationReport ? $report->description_id : null,
                'description_en' => $report instanceof CourseEvaluationReport ? $report->description_en : null,
            ];
        }

        return $state;
    }
}
