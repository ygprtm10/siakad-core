<?php

namespace App\Services\Academic;

use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamExaminer;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Academic\ThesisProposalScore;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Academic\ThesisRequirementReference;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Proposal Tugas Akhir:
 * 1. Proposal Grading (Nilai Ujian examiner matrix & Nilai Akhir supervisor matrix)
 * 2. Stage Rules & Requirements (Aturan Tahap dan Syarat Ujian Proposal: Detail Tahap & Tambah Syarat)
 */
class ThesisProposalGradingAndRulesService
{
    public function __construct(
        public readonly ThesisProposalService $proposalService,
        public readonly ThesisProposalWorkflowService $workflowService,
    ) {}

    /**
     * Stage type options for Detail Tahap (Tanpa Ujian / Dengan Ujian).
     *
     * @return array<string, string>
     */
    public static function stageTypeOptions(): array
    {
        return [
            ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM => __('academic.thesis_proposals.stage_rules.stage_types.without_exam'),
            ThesisProposalStageRuleItem::STAGE_TYPE_WITH_EXAM => __('academic.thesis_proposals.stage_rules.stage_types.with_exam'),
        ];
    }

    /**
     * Resolve localized label for a stage type key.
     */
    public static function stageTypeLabel(?string $type): string
    {
        $options = self::stageTypeOptions();

        if ($type === null || $type === '') {
            return $options[ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM];
        }

        return $options[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * Requirement type options for Tambah Syarat modal (Upload File / Link / Tanpa Upload).
     *
     * @return array<string, string>
     */
    public static function requirementTypeOptions(): array
    {
        return [
            ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE => __('academic.thesis_proposals.stage_rules.requirement_types.upload_file'),
            ThesisProposalStageRuleRequirement::TYPE_LINK => __('academic.thesis_proposals.stage_rules.requirement_types.link'),
            ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD => __('academic.thesis_proposals.stage_rules.requirement_types.no_upload'),
        ];
    }

    /**
     * Resolve localized label for a requirement type key.
     */
    public static function requirementTypeLabel(?string $type): string
    {
        $options = self::requirementTypeOptions();

        if ($type === null || $type === '') {
            return $options[ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE];
        }

        return $options[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * Requirement active status options for Tambah Syarat modal (Aktif / Tidak Aktif).
     *
     * @return array<int, string>
     */
    public static function requirementStatusOptions(): array
    {
        return [
            1 => __('academic.thesis_proposals.stage_rules.requirement_statuses.active'),
            0 => __('academic.thesis_proposals.stage_rules.requirement_statuses.inactive'),
        ];
    }

    /**
     * Preset list of standard proposal requirement names merged with existing DB records
     * for datalist auto-suggestions in the Tambah Syarat modal.
     *
     * @return list<string>
     */
    public function requirementPresetOptions(): array
    {
        $referenceNames = [];
        if (Schema::hasTable('thesis_requirement_references')) {
            $referenceNames = ThesisRequirementReference::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name')
                ->filter(static fn (mixed $v): bool => is_string($v) && trim($v) !== '')
                ->map(static fn (string $v): string => trim($v))
                ->all();
        }

        $presets = [
            'Draf Proposal (yang sudah di setujui dosen Pembimbing)',
            'Formulir Pendaftaran Seminar Proposal Skripsi',
            'Kartu Bimbingan Seminar',
            'Kartu Bimbingan Proposal Skripsi',
            'Kartu Hadir Seminar',
            'KHS Semester 1- Akhir',
            'KRS Semester 1- Akhir',
            'KTM - Kartu Tanda Mahasiswa Aktif',
            'Surat Keterangan Bebas Tanggungan',
            'Surat Keterangan Bebas Tanggungan (Bebas Administrasi BAUK)',
            'Surat Perbaikan Proposal',
            'Transkrip Nilai Sementara',
        ];

        $existingExamReqs = ThesisProposalExamRequirement::query()
            ->distinct()
            ->pluck('name')
            ->filter(static fn (mixed $v): bool => is_string($v) && trim($v) !== '')
            ->all();

        $existingRuleReqs = ThesisProposalStageRuleRequirement::query()
            ->distinct()
            ->pluck('name')
            ->filter(static fn (mixed $v): bool => is_string($v) && trim($v) !== '')
            ->all();

        $shared = array_column(app(FinalThesisSettingsService::class)->read()['requirements'], 'name');
        $fallback = array_values(array_unique(array_merge($presets, $existingExamReqs, $existingRuleReqs, $shared)));
        sort($fallback);

        return array_values(array_unique(array_merge($referenceNames, $fallback)));
    }

    /**
     * Master ThesisProposalStage dropdown options ordered by sort_order.
     *
     * @return array<int, string>
     */
    public function getStageOptions(): array
    {
        return ThesisProposalStage::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Return active ThesisProposalGradeComponent rows for the given education level first,
     * falling back to thesis_type and then 'skripsi' defaults when none are defined for that scope.
     *
     * @return Collection<int, ThesisProposalGradeComponent>
     */
    public function getActiveGradeComponents(string $thesisType, ?int $educationLevelId = null): Collection
    {
        if ($educationLevelId !== null && $educationLevelId > 0) {
            $levelComponents = ThesisProposalGradeComponent::query()
                ->where('education_level_id', $educationLevelId)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($levelComponents->isNotEmpty()) {
                return $levelComponents;
            }
        }

        $normalized = trim($thesisType) !== '' ? trim($thesisType) : ThesisProposal::TYPE_SKRIPSI;

        $components = ThesisProposalGradeComponent::query()
            ->where('thesis_type', $normalized)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($components->isEmpty() && $normalized !== ThesisProposal::TYPE_SKRIPSI) {
            $components = ThesisProposalGradeComponent::query()
                ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return $components;
    }

    /**
     * Resolve RefEducationLevel options for Komposisi Nilai Proposal Jenjang filter ("{code} - {name}").
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        $levels = RefEducationLevel::query()
            ->where('is_higher_education', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($levels->isEmpty()) {
            $levels = RefEducationLevel::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $options = [];
        foreach ($levels as $level) {
            /** @var RefEducationLevel $level */
            $options[(int) $level->getKey()] = sprintf('%s - %s', (string) $level->code, (string) $level->name);
        }

        return $options;
    }

    /**
     * Resolve default Jenjang ID (preferring S1 - Strata 1, then first higher-education level).
     */
    public function resolveDefaultEducationLevelId(): ?int
    {
        $s1Id = RefEducationLevel::query()
            ->whereRaw('LOWER(code) = ?', ['s1'])
            ->value('id');

        if (is_numeric($s1Id)) {
            return (int) $s1Id;
        }

        $firstHigherId = RefEducationLevel::query()
            ->where('is_higher_education', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');

        if (is_numeric($firstHigherId)) {
            return (int) $firstHigherId;
        }

        $anyId = RefEducationLevel::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');

        return is_numeric($anyId) ? (int) $anyId : null;
    }

    /**
     * Resolve the RefEducationLevel ID corresponding to a ThesisProposal student's StudyProgram.
     */
    public function resolveEducationLevelIdForProposal(ThesisProposal $proposal): ?int
    {
        $proposal->loadMissing('student');
        $student = $proposal->student;

        if ($student === null || ! is_numeric($student->study_program_id)) {
            return null;
        }

        /** @var StudyProgram|null $program */
        $program = StudyProgram::query()
            ->withoutUnitScope()
            ->find((int) $student->study_program_id);

        if (! $program instanceof StudyProgram) {
            return null;
        }

        $explicitId = $program->getAttribute('education_level_id');
        if (is_numeric($explicitId) && (int) $explicitId > 0) {
            return (int) $explicitId;
        }

        $degreeLevel = trim((string) ($program->degree_level ?? ''));
        if ($degreeLevel === '') {
            return null;
        }

        $matchedId = RefEducationLevel::query()
            ->whereRaw('LOWER(code) = ?', [strtolower($degreeLevel)])
            ->value('id');

        return is_numeric($matchedId) ? (int) $matchedId : null;
    }

    /**
     * Format weight percentage using Indonesian decimal comma & trailing space-percent (e.g. "20,00 %", "100,00 %").
     */
    public function formatPercentIndonesian(float $weight): string
    {
        return number_format(round($weight, 2), 2, ',', '.').' %';
    }

    /**
     * Return selectable ThesisProposalGradeElement options not yet assigned to the given Jenjang
     * (keeping $includeElementId selectable during edit).
     *
     * @return array<int, string>
     */
    public function getAvailableGradeElementOptions(?int $educationLevelId, ?int $includeElementId = null): array
    {
        $usedElementIds = [];

        if ($educationLevelId !== null && $educationLevelId > 0) {
            $usedElementIds = ThesisProposalGradeComponent::query()
                ->where('education_level_id', $educationLevelId)
                ->whereNotNull('thesis_proposal_grade_element_id')
                ->pluck('thesis_proposal_grade_element_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        $query = ThesisProposalGradeElement::query()
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($usedElementIds !== []) {
            $filtered = array_values(array_filter(
                $usedElementIds,
                static fn (int $id): bool => $includeElementId === null || $id !== $includeElementId,
            ));

            if ($filtered !== []) {
                $query->whereNotIn('id', $filtered);
            }
        }

        return $query
            ->get()
            ->mapWithKeys(static fn (ThesisProposalGradeElement $element): array => [
                (int) $element->getKey() => sprintf('%s — %s', (string) $element->code, (string) $element->name),
            ])
            ->all();
    }

    /**
     * Determine whether a ThesisProposalGradeElement is referenced by any Komposisi Nilai or score row.
     */
    public function isGradeElementInUse(ThesisProposalGradeElement $element): bool
    {
        $componentIds = $element->compositions()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($componentIds !== []) {
            return true;
        }

        return false;
    }

    /**
     * Propagate code & name updates on a ThesisProposalGradeElement to all linked
     * ThesisProposalGradeComponent rows so Nilai Ujian & Nilai Akhir headers stay consistent.
     */
    public function syncElementRenameToComponents(ThesisProposalGradeElement $element): void
    {
        DB::transaction(static function () use ($element): void {
            ThesisProposalGradeComponent::query()
                ->where('thesis_proposal_grade_element_id', (int) $element->getKey())
                ->update([
                    'code' => (string) $element->code,
                    'name' => (string) $element->name,
                    'updated_at' => now(),
                ]);
        });
    }

    /**
     * Sum active component weights for the given RefEducationLevel ID (excluding optional component ID)
     * to validate that total composition weight never exceeds 100.00%.
     */
    public function resolveEducationLevelWeightTotal(int $educationLevelId, ?int $ignoreComponentId = null): float
    {
        $query = ThesisProposalGradeComponent::query()
            ->where('education_level_id', $educationLevelId)
            ->where('is_active', true);

        if ($ignoreComponentId !== null && $ignoreComponentId > 0) {
            $query->whereKeyNot($ignoreComponentId);
        }

        return round((float) $query->sum('weight'), 2);
    }

    /**
     * Recalculate proposal score summaries for proposals whose study program matches $educationLevelId
     * whenever Komposisi Nilai rows are added, updated, or deleted.
     */
    public function recalculateProposalScoresForEducationLevel(?int $educationLevelId = null): int
    {
        return DB::transaction(function () use ($educationLevelId): int {
            $levelCode = null;
            if ($educationLevelId !== null && $educationLevelId > 0) {
                $rawCode = RefEducationLevel::query()->whereKey($educationLevelId)->value('code');
                $levelCode = is_string($rawCode) && trim($rawCode) !== '' ? strtolower(trim($rawCode)) : null;

                // Normalize sequential sort_order on active components for this education level
                $ordered = ThesisProposalGradeComponent::query()
                    ->where('education_level_id', $educationLevelId)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                $order = 1;
                foreach ($ordered as $component) {
                    /** @var ThesisProposalGradeComponent $component */
                    if ((int) $component->sort_order !== $order) {
                        $component->update(['sort_order' => $order]);
                    }
                    $order++;
                }
            }

            $programIds = null;
            if ($levelCode !== null) {
                $programIds = StudyProgram::query()
                    ->withoutUnitScope()
                    ->whereRaw('LOWER(degree_level) = ?', [$levelCode])
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();

                if ($programIds === []) {
                    return 0;
                }
            }

            $proposalsQuery = ThesisProposal::query()->with(['student']);
            if ($programIds !== null) {
                $proposalsQuery->whereHas('student', static function ($query) use ($programIds): void {
                    $query->withoutUnitScope()->whereIn('study_program_id', $programIds);
                });
            }

            $proposals = $proposalsQuery->get();
            $recalculated = 0;

            foreach ($proposals as $proposal) {
                /** @var ThesisProposal $proposal */
                $this->buildExamScoresMatrix($proposal);
                $this->buildFinalScoresMatrix($proposal);
                $recalculated++;
            }

            return $recalculated;
        });
    }

    /**
     * Format component percentage weight cleanly (e.g. 20.00 -> "20%", 12.50 -> "12,5%").
     */
    public function formatWeightPercent(float $weight): string
    {
        $rounded = round($weight, 2);

        if (abs($rounded - round($rounded)) < 0.005) {
            return sprintf('%d%%', (int) round($rounded));
        }

        $formatted = rtrim(rtrim(number_format($rounded, 2, ',', '.'), '0'), ',');

        return $formatted.'%';
    }

    /**
     * Format a numeric score using Indonesian decimal comma (e.g. 85.5 -> "85,50") or '-' when empty.
     */
    public function formatScore(?float $value): string
    {
        if ($value === null) {
            return '-';
        }

        return number_format($value, 2, ',', '.');
    }

    /**
     * Compute weighted total = sum(score_i * weight_i / 100) across components.
     * Returns null if no component has a numeric score entered.
     *
     * @param  array<int|string, mixed>  $scoresByComponentId
     * @param  list<array{id: int, weight: float}>  $components
     */
    public function computeWeightedTotal(array $scoresByComponentId, array $components): ?float
    {
        $sum = 0.0;
        $hasAny = false;

        foreach ($components as $component) {
            $compId = (int) $component['id'];
            $raw = $scoresByComponentId[$compId] ?? $scoresByComponentId[(string) $compId] ?? null;

            $parsed = $this->parseNullableScore($raw);
            if ($parsed === null) {
                continue;
            }

            $hasAny = true;
            $sum += ($parsed * (float) $component['weight']) / 100.0;
        }

        return $hasAny ? round($sum, 2) : null;
    }

    /**
     * Build view-ready examiner x component score matrices for Nilai Ujian Proposal.
     *
     * @return array{
     *     has_exams: bool,
     *     components: list<array{id: int, code: ?string, name: string, weight: float, weight_formatted: string, header_label: string}>,
     *     exams: list<array{
     *         exam_id: int,
     *         stage_name: string,
     *         exam_date_formatted: string,
     *         time_range: string,
     *         section_heading: string,
     *         examiners: list<array{
     *             no: int,
     *             employee_id: int,
     *             label: string,
     *             scores: array<int, ?float>,
     *             scores_formatted: array<int, string>,
     *             weighted_total: ?float,
     *             weighted_total_formatted: string
     *         }>,
     *         exam_average: ?float,
     *         exam_average_formatted: string
     *     }>
     * }
     */
    public function buildExamScoresMatrix(ThesisProposal $proposal): array
    {
        $educationLevelId = $this->resolveEducationLevelIdForProposal($proposal);
        $componentsCollection = $this->getActiveGradeComponents((string) $proposal->thesis_type, $educationLevelId);
        $components = $this->formatComponentsPayload($componentsCollection);

        $exams = $proposal->exams()
            ->with(['stage', 'examExaminers.lecturer'])
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        if ($exams->isEmpty()) {
            return [
                'has_exams' => false,
                'components' => $components,
                'exams' => [],
            ];
        }

        $scoreRows = ThesisProposalScore::query()
            ->where('thesis_proposal_id', $proposal->getKey())
            ->where('scorer_role', ThesisProposalScore::ROLE_EXAMINER)
            ->whereNotNull('thesis_proposal_exam_id')
            ->get();

        $scoreLookup = [];
        foreach ($scoreRows as $row) {
            /** @var ThesisProposalScore $row */
            $examId = (int) $row->thesis_proposal_exam_id;
            $empId = (int) $row->employee_id;
            $compId = (int) $row->thesis_proposal_grade_component_id;
            $scoreLookup[$examId][$empId][$compId] = $row->score !== null ? (float) $row->score : null;
        }

        $examPayloads = [];

        foreach ($exams as $exam) {
            /** @var ThesisProposalExam $exam */
            $examId = (int) $exam->getKey();
            $stageName = (string) ($exam->stage?->name ?? '-');
            $examDateFormatted = $this->proposalService->formatDateLong($exam->exam_date);
            $timeRange = $exam->time_range;

            $examinerRows = [];
            $totals = [];
            $no = 1;

            foreach ($exam->examExaminers as $examExaminer) {
                /** @var ThesisProposalExamExaminer $examExaminer */
                $lecturer = $examExaminer->lecturer;
                if (! $lecturer instanceof Lecturer) {
                    continue;
                }

                $empId = (int) $lecturer->getKey();
                $scores = [];
                $scoresFormatted = [];

                foreach ($components as $component) {
                    $compId = (int) $component['id'];
                    $val = $scoreLookup[$examId][$empId][$compId] ?? null;
                    $scores[$compId] = $val;
                    $scoresFormatted[$compId] = $this->formatScore($val);
                }

                $weightedTotal = $this->computeWeightedTotal($scores, $components);
                if ($weightedTotal !== null) {
                    $totals[] = $weightedTotal;
                }

                $examinerRows[] = [
                    'no' => $no++,
                    'employee_id' => $empId,
                    'label' => $this->workflowService->formatLecturerOptionLabel($lecturer),
                    'scores' => $scores,
                    'scores_formatted' => $scoresFormatted,
                    'weighted_total' => $weightedTotal,
                    'weighted_total_formatted' => $this->formatScore($weightedTotal),
                ];
            }

            $examAverage = $totals !== [] ? round(array_sum($totals) / count($totals), 2) : null;

            $examPayloads[] = [
                'exam_id' => $examId,
                'stage_name' => $stageName,
                'exam_date_formatted' => $examDateFormatted,
                'time_range' => $timeRange,
                'section_heading' => sprintf('%s — %s (%s)', $stageName, $examDateFormatted, $timeRange),
                'examiners' => $examinerRows,
                'exam_average' => $examAverage,
                'exam_average_formatted' => $this->formatScore($examAverage),
            ];
        }

        return [
            'has_exams' => true,
            'components' => $components,
            'exams' => $examPayloads,
        ];
    }

    /**
     * Validate and upsert examiner scores for Nilai Ujian Proposal inside DB::transaction.
     *
     * @param  array<int|string, array<int|string, array<int|string, mixed>>>  $matrix
     */
    public function saveExamScores(ThesisProposal $proposal, array $matrix): int
    {
        $validExamIds = $proposal->exams()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $validExamLookup = array_flip($validExamIds);

        $validComponentIds = ThesisProposalGradeComponent::query()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $validComponentLookup = array_flip($validComponentIds);

        $validatedRows = [];
        $errors = [];

        foreach ($matrix as $examKey => $examiners) {
            $examId = is_numeric($examKey) ? (int) $examKey : 0;
            if ($examId <= 0 || ! isset($validExamLookup[$examId]) || ! is_array($examiners)) {
                continue;
            }

            foreach ($examiners as $empKey => $components) {
                $employeeId = is_numeric($empKey) ? (int) $empKey : 0;
                if ($employeeId <= 0 || ! is_array($components)) {
                    continue;
                }

                foreach ($components as $compKey => $rawValue) {
                    $componentId = is_numeric($compKey) ? (int) $compKey : 0;
                    if ($componentId <= 0 || ! isset($validComponentLookup[$componentId])) {
                        continue;
                    }

                    $parsed = $this->validateScoreInput($rawValue, "scoreInputs.{$examId}.{$employeeId}.{$componentId}", $errors);

                    $validatedRows[] = [
                        'exam_id' => $examId,
                        'employee_id' => $employeeId,
                        'component_id' => $componentId,
                        'score' => $parsed,
                    ];
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(static function () use ($proposal, $validatedRows): int {
            $updated = 0;

            foreach ($validatedRows as $row) {
                ThesisProposalScore::query()->updateOrCreate(
                    [
                        'thesis_proposal_id' => (int) $proposal->getKey(),
                        'thesis_proposal_exam_id' => $row['exam_id'],
                        'scorer_role' => ThesisProposalScore::ROLE_EXAMINER,
                        'employee_id' => $row['employee_id'],
                        'thesis_proposal_grade_component_id' => $row['component_id'],
                    ],
                    [
                        'score' => $row['score'],
                    ],
                );

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Build view-ready supervisor x component score matrix for Nilai Akhir Proposal.
     *
     * @return array{
     *     components: list<array{id: int, code: ?string, name: string, weight: float, weight_formatted: string, header_label: string}>,
     *     supervisors: list<array{
     *         no: int,
     *         employee_id: int,
     *         label: string,
     *         scores: array<int, ?float>,
     *         scores_formatted: array<int, string>,
     *         weighted_total: ?float,
     *         weighted_total_formatted: string
     *     }>,
     *     overall_average: ?float,
     *     overall_average_formatted: string
     * }
     */
    public function buildFinalScoresMatrix(ThesisProposal $proposal): array
    {
        $educationLevelId = $this->resolveEducationLevelIdForProposal($proposal);
        $componentsCollection = $this->getActiveGradeComponents((string) $proposal->thesis_type, $educationLevelId);
        $components = $this->formatComponentsPayload($componentsCollection);

        $supervisors = $proposal->supervisors()
            ->with('lecturer')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $scoreRows = ThesisProposalScore::query()
            ->where('thesis_proposal_id', $proposal->getKey())
            ->where('scorer_role', ThesisProposalScore::ROLE_SUPERVISOR)
            ->whereNull('thesis_proposal_exam_id')
            ->get();

        $scoreLookup = [];
        foreach ($scoreRows as $row) {
            /** @var ThesisProposalScore $row */
            $empId = (int) $row->employee_id;
            $compId = (int) $row->thesis_proposal_grade_component_id;
            $scoreLookup[$empId][$compId] = $row->score !== null ? (float) $row->score : null;
        }

        $supervisorRows = [];
        $totals = [];
        $no = 1;

        foreach ($supervisors as $supervisor) {
            /** @var ThesisProposalSupervisor $supervisor */
            $lecturer = $supervisor->lecturer;
            if (! $lecturer instanceof Lecturer) {
                continue;
            }

            $empId = (int) $lecturer->getKey();
            $scores = [];
            $scoresFormatted = [];

            foreach ($components as $component) {
                $compId = (int) $component['id'];
                $val = $scoreLookup[$empId][$compId] ?? null;
                $scores[$compId] = $val;
                $scoresFormatted[$compId] = $this->formatScore($val);
            }

            $weightedTotal = $this->computeWeightedTotal($scores, $components);
            if ($weightedTotal !== null) {
                $totals[] = $weightedTotal;
            }

            $supervisorRows[] = [
                'no' => $no++,
                'employee_id' => $empId,
                'label' => $this->workflowService->formatLecturerOptionLabel($lecturer),
                'scores' => $scores,
                'scores_formatted' => $scoresFormatted,
                'weighted_total' => $weightedTotal,
                'weighted_total_formatted' => $this->formatScore($weightedTotal),
            ];
        }

        $overallAverage = $totals !== [] ? round(array_sum($totals) / count($totals), 2) : null;

        return [
            'components' => $components,
            'supervisors' => $supervisorRows,
            'overall_average' => $overallAverage,
            'overall_average_formatted' => $this->formatScore($overallAverage),
        ];
    }

    /**
     * Validate and upsert supervisor scores for Nilai Akhir Proposal inside DB::transaction.
     *
     * @param  array<int|string, array<int|string, mixed>>  $matrix
     */
    public function saveFinalScores(ThesisProposal $proposal, array $matrix): int
    {
        $validComponentIds = ThesisProposalGradeComponent::query()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $validComponentLookup = array_flip($validComponentIds);

        $validatedRows = [];
        $errors = [];

        foreach ($matrix as $empKey => $components) {
            $employeeId = is_numeric($empKey) ? (int) $empKey : 0;
            if ($employeeId <= 0 || ! is_array($components)) {
                continue;
            }

            foreach ($components as $compKey => $rawValue) {
                $componentId = is_numeric($compKey) ? (int) $compKey : 0;
                if ($componentId <= 0 || ! isset($validComponentLookup[$componentId])) {
                    continue;
                }

                $parsed = $this->validateScoreInput($rawValue, "scoreInputs.{$employeeId}.{$componentId}", $errors);

                $validatedRows[] = [
                    'employee_id' => $employeeId,
                    'component_id' => $componentId,
                    'score' => $parsed,
                ];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(static function () use ($proposal, $validatedRows): int {
            $updated = 0;

            foreach ($validatedRows as $row) {
                ThesisProposalScore::query()->updateOrCreate(
                    [
                        'thesis_proposal_id' => (int) $proposal->getKey(),
                        'thesis_proposal_exam_id' => null,
                        'scorer_role' => ThesisProposalScore::ROLE_SUPERVISOR,
                        'employee_id' => $row['employee_id'],
                        'thesis_proposal_grade_component_id' => $row['component_id'],
                    ],
                    [
                        'score' => $row['score'],
                    ],
                );

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Synchronize ordered stages on a ThesisProposalStageRule inside DB::transaction,
     * preserving existing ThesisProposalStageRuleItem IDs (and their child requirements)
     * across reordering and stage-type edits, and keeping stage_count in sync.
     *
     * @param  array<int|string, mixed>  $rows
     */
    public function syncRuleStages(ThesisProposalStageRule $rule, array $rows): void
    {
        $normalized = [];
        $seenStageIds = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $stageId = is_numeric($row['thesis_proposal_stage_id'] ?? null)
                ? (int) $row['thesis_proposal_stage_id']
                : 0;

            if ($stageId <= 0 || isset($seenStageIds[$stageId])) {
                continue;
            }

            $seenStageIds[$stageId] = true;

            $stageType = (string) ($row['stage_type'] ?? ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM);
            if (! array_key_exists($stageType, self::stageTypeOptions())) {
                $stageType = ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM;
            }

            $normalized[] = [
                'id' => is_numeric($row['id'] ?? null) && (int) $row['id'] > 0 ? (int) $row['id'] : null,
                'thesis_proposal_stage_id' => $stageId,
                'stage_type' => $stageType,
            ];
        }

        DB::transaction(function () use ($rule, $normalized): void {
            $existingItems = $rule->items()->get();
            $existingById = $existingItems->keyBy('id');
            $existingByStageId = $existingItems->keyBy('thesis_proposal_stage_id');

            $planned = [];
            $keptIds = [];

            foreach ($normalized as $index => $row) {
                $sortOrder = $index + 1;
                $stageId = $row['thesis_proposal_stage_id'];
                $matchedItem = null;

                // Prefer matching by stage_id so existing requirements always stay with their stage
                if ($existingByStageId->has($stageId)) {
                    /** @var ThesisProposalStageRuleItem $candidate */
                    $candidate = $existingByStageId->get($stageId);
                    if (! in_array((int) $candidate->getKey(), $keptIds, true)) {
                        $matchedItem = $candidate;
                    }
                }

                // Fallback to matching by row id when changing a row to a brand-new stage
                if ($matchedItem === null && $row['id'] !== null && $existingById->has($row['id'])) {
                    /** @var ThesisProposalStageRuleItem $candidate */
                    $candidate = $existingById->get($row['id']);
                    if (
                        ! in_array((int) $candidate->getKey(), $keptIds, true)
                        && ! $existingByStageId->has($stageId)
                    ) {
                        $matchedItem = $candidate;
                    }
                }

                if ($matchedItem instanceof ThesisProposalStageRuleItem) {
                    $keptIds[] = (int) $matchedItem->getKey();
                }

                $planned[] = [
                    'item' => $matchedItem,
                    'thesis_proposal_stage_id' => $stageId,
                    'stage_type' => $row['stage_type'],
                    'sort_order' => $sortOrder,
                ];
            }

            // Delete removed stages first so unique (rule_id, stage_id) is freed cleanly
            $toDeleteIds = $existingItems
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->reject(static fn (int $id): bool => in_array($id, $keptIds, true))
                ->values()
                ->all();

            if ($toDeleteIds !== []) {
                ThesisProposalStageRuleItem::query()
                    ->where('thesis_proposal_stage_rule_id', $rule->getKey())
                    ->whereIn('id', $toDeleteIds)
                    ->delete();
            }

            foreach ($planned as $entry) {
                if ($entry['item'] instanceof ThesisProposalStageRuleItem) {
                    $entry['item']->update([
                        'thesis_proposal_stage_id' => $entry['thesis_proposal_stage_id'],
                        'stage_type' => $entry['stage_type'],
                        'sort_order' => $entry['sort_order'],
                    ]);
                } else {
                    ThesisProposalStageRuleItem::query()->create([
                        'thesis_proposal_stage_rule_id' => (int) $rule->getKey(),
                        'thesis_proposal_stage_id' => $entry['thesis_proposal_stage_id'],
                        'stage_type' => $entry['stage_type'],
                        'sort_order' => $entry['sort_order'],
                    ]);
                }
            }

            $this->syncRuleStageCount($rule);
        });
    }

    /**
     * Delete a single stage item from a rule, re-sequence remaining sort_order 1..N,
     * and synchronize the parent rule's stage_count.
     */
    public function deleteRuleStage(ThesisProposalStageRuleItem $item): void
    {
        DB::transaction(function () use ($item): void {
            /** @var ThesisProposalStageRule|null $rule */
            $rule = $item->rule;
            $item->delete();

            if (! $rule instanceof ThesisProposalStageRule) {
                return;
            }

            $remaining = $rule->items()->get();
            $order = 1;
            foreach ($remaining as $remainingItem) {
                /** @var ThesisProposalStageRuleItem $remainingItem */
                if ((int) $remainingItem->sort_order !== $order) {
                    $remainingItem->update(['sort_order' => $order]);
                }
                $order++;
            }

            $this->syncRuleStageCount($rule);
        });
    }

    /**
     * Replace all requirement rows on a ThesisProposalStageRuleItem transactionally,
     * enforcing physical_quantity = null whenever requirement_type !== 'no_upload'.
     *
     * @param  array<int|string, mixed>  $rows
     */
    public function saveStageRequirements(ThesisProposalStageRuleItem $item, array $rows): int
    {
        $normalized = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $reqType = (string) ($row['requirement_type'] ?? ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE);
            if (! array_key_exists($reqType, self::requirementTypeOptions())) {
                $reqType = ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE;
            }

            $physicalQty = null;
            if ($reqType === ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD) {
                $rawQty = $row['physical_quantity'] ?? null;
                $physicalQty = is_numeric($rawQty) && (int) $rawQty >= 1 ? (int) $rawQty : 1;
            }

            $isActiveRaw = $row['is_active'] ?? true;
            $isActive = is_bool($isActiveRaw)
                ? $isActiveRaw
                : ((int) $isActiveRaw === 1 || $isActiveRaw === 'true');

            $description = filled($row['description'] ?? null)
                ? trim((string) $row['description'])
                : null;

            $normalized[] = [
                'name' => mb_substr($name, 0, 255),
                'description' => $description !== null ? mb_substr($description, 0, 255) : null,
                'requirement_type' => $reqType,
                'physical_quantity' => $physicalQty,
                'is_active' => $isActive,
            ];
        }

        return DB::transaction(static function () use ($item, $normalized): int {
            $item->requirements()->delete();

            $order = 1;
            foreach ($normalized as $entry) {
                ThesisProposalStageRuleRequirement::query()->create([
                    'thesis_proposal_stage_rule_item_id' => (int) $item->getKey(),
                    'name' => $entry['name'],
                    'description' => $entry['description'],
                    'requirement_type' => $entry['requirement_type'],
                    'physical_quantity' => $entry['physical_quantity'],
                    'is_active' => $entry['is_active'],
                    'sort_order' => $order++,
                ]);
            }

            return count($normalized);
        });
    }

    /**
     * Delete a single stage requirement row transactionally and re-sequence remaining sort_order 1..N.
     */
    public function deleteStageRequirement(ThesisProposalStageRuleRequirement $requirement): void
    {
        DB::transaction(static function () use ($requirement): void {
            $itemId = (int) $requirement->thesis_proposal_stage_rule_item_id;
            $requirement->delete();

            $remaining = ThesisProposalStageRuleRequirement::query()
                ->where('thesis_proposal_stage_rule_item_id', $itemId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $order = 1;
            foreach ($remaining as $row) {
                /** @var ThesisProposalStageRuleRequirement $row */
                if ((int) $row->sort_order !== $order) {
                    $row->update(['sort_order' => $order]);
                }
                $order++;
            }
        });
    }

    /**
     * Keep thesis_proposal_stage_rules.stage_count & description aligned with actual item count.
     */
    public function syncRuleStageCount(ThesisProposalStageRule $rule): void
    {
        $count = $rule->items()->count();

        $rule->update([
            'stage_count' => $count,
            'description' => __('academic.thesis_proposals.stage_rules.stage_count_description', ['count' => $count]),
        ]);
    }

    /**
     * Format grade component collection into view-ready arrays.
     *
     * @param  Collection<int, ThesisProposalGradeComponent>  $components
     * @return list<array{id: int, code: ?string, name: string, weight: float, weight_formatted: string, header_label: string}>
     */
    public function formatComponentsPayload(Collection $components): array
    {
        $payload = [];

        foreach ($components as $component) {
            $weight = (float) $component->weight;
            $weightFormatted = $this->formatWeightPercent($weight);

            $payload[] = [
                'id' => (int) $component->getKey(),
                'code' => $component->code,
                'name' => (string) $component->name,
                'weight' => $weight,
                'weight_formatted' => $weightFormatted,
                'header_label' => sprintf('%s %s', (string) $component->name, $weightFormatted),
            ];
        }

        return $payload;
    }

    /**
     * Parse a possibly comma-formatted numeric string into float|null without throwing.
     */
    public function parseNullableScore(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        $normalized = str_replace(',', '.', $trimmed);
        if (! is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    /**
     * Validate a single score input (nullable, 0..100) and record validation messages on error.
     *
     * @param  array<string, string>  $errors
     */
    private function validateScoreInput(mixed $raw, string $errorKey, array &$errors): ?float
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return null;
        }

        $parsed = $this->parseNullableScore($raw);
        if ($parsed === null || $parsed < 0.0 || $parsed > 100.0) {
            $errors[$errorKey] = __('academic.thesis_proposals.scores.validation.range');

            return null;
        }

        return round($parsed, 2);
    }
}
