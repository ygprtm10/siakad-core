<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisStageComposition;
use App\Services\Academic\FinalThesisExamAndGradeService;
use App\Services\Academic\FinalThesisService;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Child Page 2 under Nilai per Tahap:
 * Komposisi Nilai ({record}/nilai-per-tahap/komposisi-nilai).
 *
 * Keeps Nilai per Tahap highlighted in left sub-navigation.
 * Exposes View & Edit modes for Komposisi & Bobot Penilai (role weights + lecturer portions)
 * and Komposisi & Bobot Komponen Penilaian (100% native Filament 5 Repeater in edit mode).
 *
 * @property-read Schema $form
 */
class ManageFinalThesisStageComposition extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-stage-composition';

    /**
     * Native Filament 5 Repeater form state (supervisor_components & examiner_components).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public string $activeStageKey = FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;

    public bool $isEditing = false;

    /**
     * Logic-free composition view payload.
     *
     * @var array<string, mixed>
     */
    public array $compositionViewData = [];

    public string $supervisorRoleWeight = '0.00';

    public string $examinerRoleWeight = '0.00';

    /**
     * Mutable supervisor lecturer portions keyed by employee_id.
     *
     * @var array<int, string>
     */
    public array $supervisorPortions = [];

    /**
     * Mutable examiner lecturer portions keyed by employee_id.
     *
     * @var array<int, string>
     */
    public array $examinerPortions = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.composition.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.composition.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.composition.title');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $requestedStage = request()->query('stage');
        if (is_string($requestedStage) && trim($requestedStage) !== '') {
            $this->activeStageKey = trim($requestedStage);
        }

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
        $this->reloadComposition();
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    public function selectStageTab(string $stageKey): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->activeStageKey = trim($stageKey);
        $this->reloadComposition();
    }

    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->reloadComposition();
    }

    /**
     * Live-recalculate Sumbangan ke Nilai Tahap & portion/role totals whenever role weights or portions change.
     */
    public function updatedSupervisorRoleWeight(): void
    {
        $this->recomputeLiveEvaluatorPreview();
    }

    public function updatedExaminerRoleWeight(): void
    {
        $this->recomputeLiveEvaluatorPreview();
    }

    public function updatedSupervisorPortions(): void
    {
        $this->recomputeLiveEvaluatorPreview();
    }

    public function updatedExaminerPortions(): void
    {
        $this->recomputeLiveEvaluatorPreview();
    }

    /**
     * Native Filament 5 Repeater schema for Komponen Penilaian Pembimbing (and Penguji when examiners exist).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make(__('academic.final_theses.composition.sections.supervisor_components'))
                    ->description(__('academic.final_theses.composition.helpers.supervisor_components'))
                    ->schema([
                        $this->buildComponentRepeater(
                            fieldName: 'supervisor_components',
                            label: __('academic.final_theses.composition.columns.supervisor_component'),
                        ),
                    ]),

                Section::make(__('academic.final_theses.composition.sections.examiner_components'))
                    ->description(__('academic.final_theses.composition.helpers.examiner_components'))
                    ->visible(fn (): bool => ! empty($this->compositionViewData['has_examiners']))
                    ->schema([
                        $this->buildComponentRepeater(
                            fieldName: 'examiner_components',
                            label: __('academic.final_theses.composition.columns.examiner_component'),
                        ),
                    ]),
            ]);
    }

    /**
     * Live computed summary label for supervisor component weights while editing the Repeater.
     */
    public function getLiveSupervisorComponentTotalLabelProperty(): string
    {
        return $this->computeRepeaterTotalLabel('supervisor_components');
    }

    public function getLiveSupervisorComponentTotalValidProperty(): bool
    {
        return $this->isRepeaterTotalValid('supervisor_components');
    }

    public function getLiveExaminerComponentTotalLabelProperty(): string
    {
        return $this->computeRepeaterTotalLabel('examiner_components');
    }

    public function getLiveExaminerComponentTotalValidProperty(): bool
    {
        return $this->isRepeaterTotalValid('examiner_components');
    }

    /**
     * Validate and save role weights, portions, and Repeater components transactionally.
     */
    public function saveComposition(): void
    {
        abort_unless($this->canManage(), 403);

        $formState = $this->form->getState();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        app(FinalThesisExamAndGradeService::class)->saveStageComposition(
            thesis: $thesis,
            stageKey: $this->activeStageKey,
            payload: [
                'supervisor_role_weight' => $this->supervisorRoleWeight,
                'examiner_role_weight' => $this->examinerRoleWeight,
                'supervisor_portions' => $this->supervisorPortions,
                'examiner_portions' => $this->examinerPortions,
                'supervisor_components' => $formState['supervisor_components'] ?? [],
                'examiner_components' => $formState['examiner_components'] ?? [],
            ],
        );

        $this->isEditing = false;
        $this->resetValidation();
        $this->reloadComposition();

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.composition.notifications.saved'))
            ->send();
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToStageGrades')
                ->label(__('academic.final_theses.composition.actions.back_to_stage_grades'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => FinalThesisResource::getUrl('stage-grades', [
                    'record' => $this->record,
                    'stage' => $this->activeStageKey,
                ], panel: 'academic')),

            Action::make('editData')
                ->label(__('academic.final_theses.stage_grades.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing)
                ->action('startEditing'),

            Action::make('saveComposition')
                ->label(__('academic.final_theses.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action('saveComposition'),

            Action::make('cancelEdit')
                ->label(__('academic.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),
        ];
    }

    /**
     * Build one native Filament 5 Repeater for Komponen Penilaian.
     */
    private function buildComponentRepeater(string $fieldName, string $label): Repeater
    {
        return Repeater::make($fieldName)
            ->hiddenLabel()
            ->addActionLabel(__('academic.final_theses.composition.actions.add_row'))
            ->addAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedPlus))
            ->reorderable(false)
            ->defaultItems(0)
            ->deleteAction(static fn (Action $action): Action => $action
                ->button()
                ->hiddenLabel()
                ->size('sm')
                ->color('danger')
                ->icon('heroicon-m-trash')
                ->tooltip(__('academic.final_theses.actions.delete')))
            ->schema([
                Grid::make(['default' => 1, 'md' => 12])
                    ->schema([
                        Select::make('element_id')
                            ->label($label)
                            ->placeholder(__('academic.final_theses.composition.placeholders.select_component'))
                            ->options(static fn (): array => app(FinalThesisExamAndGradeService::class)->getGradeElementOptions())
                            ->searchable()
                            ->native(false)
                            ->distinct()
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 8]),

                        TextInput::make('weight')
                            ->label(__('academic.final_theses.composition.columns.component_weight'))
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(100)
                            ->step(0.01)
                            ->suffix('%')
                            ->live(onBlur: true)
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 4]),
                    ]),
            ]);
    }

    protected function reloadComposition(): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        $payload = app(FinalThesisExamAndGradeService::class)
            ->buildCompositionViewData($thesis, $this->activeStageKey);

        $this->activeStageKey = (string) $payload['stage_key'];
        $this->compositionViewData = $payload;

        $this->supervisorRoleWeight = number_format((float) ($payload['supervisor_role_weight'] ?? 0), 2, '.', '');
        $this->examinerRoleWeight = number_format((float) ($payload['examiner_role_weight'] ?? 0), 2, '.', '');

        $supPortions = [];
        foreach (($payload['supervisor_rows'] ?? []) as $row) {
            $supPortions[(int) $row['employee_id']] = number_format((float) $row['portion'], 2, '.', '');
        }
        $this->supervisorPortions = $supPortions;

        $exmPortions = [];
        foreach (($payload['examiner_rows'] ?? []) as $row) {
            $exmPortions[(int) $row['employee_id']] = number_format((float) $row['portion'], 2, '.', '');
        }
        $this->examinerPortions = $exmPortions;

        $supFormRows = array_map(static fn (array $item): array => [
            'element_id' => (int) $item['element_id'],
            'weight' => number_format((float) $item['weight'], 2, '.', ''),
        ], $payload['supervisor_components'] ?? []);

        $exmFormRows = array_map(static fn (array $item): array => [
            'element_id' => (int) $item['element_id'],
            'weight' => number_format((float) $item['weight'], 2, '.', ''),
        ], $payload['examiner_components'] ?? []);

        $this->form->fill([
            'supervisor_components' => $supFormRows,
            'examiner_components' => $exmFormRows,
        ]);
    }

    /**
     * Update live stage contribution preview values inside $compositionViewData during Edit mode.
     */
    private function recomputeLiveEvaluatorPreview(): void
    {
        $service = app(FinalThesisExamAndGradeService::class);
        $supWeight = $this->safeFloat($this->supervisorRoleWeight);
        $exmWeight = ! empty($this->compositionViewData['has_examiners'])
            ? $this->safeFloat($this->examinerRoleWeight)
            : 0.0;

        $supPortionSum = 0.0;
        foreach (($this->compositionViewData['supervisor_rows'] ?? []) as $idx => $row) {
            $empId = (int) $row['employee_id'];
            $portion = $this->safeFloat($this->supervisorPortions[$empId] ?? 0);
            $supPortionSum += $portion;
            $contrib = round(($supWeight * $portion) / 100.0, 2);

            $this->compositionViewData['supervisor_rows'][$idx]['portion'] = $portion;
            $this->compositionViewData['supervisor_rows'][$idx]['portion_formatted'] = $service->formatPercent($portion);
            $this->compositionViewData['supervisor_rows'][$idx]['stage_contribution'] = $contrib;
            $this->compositionViewData['supervisor_rows'][$idx]['stage_contribution_formatted'] = $service->formatPercent($contrib);
        }

        $exmPortionSum = 0.0;
        foreach (($this->compositionViewData['examiner_rows'] ?? []) as $idx => $row) {
            $empId = (int) $row['employee_id'];
            $portion = $this->safeFloat($this->examinerPortions[$empId] ?? 0);
            $exmPortionSum += $portion;
            $contrib = round(($exmWeight * $portion) / 100.0, 2);

            $this->compositionViewData['examiner_rows'][$idx]['portion'] = $portion;
            $this->compositionViewData['examiner_rows'][$idx]['portion_formatted'] = $service->formatPercent($portion);
            $this->compositionViewData['examiner_rows'][$idx]['stage_contribution'] = $contrib;
            $this->compositionViewData['examiner_rows'][$idx]['stage_contribution_formatted'] = $service->formatPercent($contrib);
        }

        $totalRoleWeight = round($supWeight + $exmWeight, 2);

        $this->compositionViewData['supervisor_role_weight'] = $supWeight;
        $this->compositionViewData['supervisor_role_weight_formatted'] = $service->formatPercent($supWeight);
        $this->compositionViewData['examiner_role_weight'] = $exmWeight;
        $this->compositionViewData['examiner_role_weight_formatted'] = $service->formatPercent($exmWeight);
        $this->compositionViewData['supervisor_portion_sum'] = round($supPortionSum, 2);
        $this->compositionViewData['supervisor_portion_sum_formatted'] = $service->formatPercent(round($supPortionSum, 2));
        $this->compositionViewData['supervisor_portion_valid'] = empty($this->compositionViewData['has_supervisors']) || abs(round($supPortionSum, 2) - 100.0) <= 0.01;
        $this->compositionViewData['examiner_portion_sum'] = round($exmPortionSum, 2);
        $this->compositionViewData['examiner_portion_sum_formatted'] = $service->formatPercent(round($exmPortionSum, 2));
        $this->compositionViewData['examiner_portion_valid'] = empty($this->compositionViewData['has_examiners']) || abs(round($exmPortionSum, 2) - 100.0) <= 0.01;
        $this->compositionViewData['total_role_weight'] = $totalRoleWeight;
        $this->compositionViewData['total_role_weight_formatted'] = $service->formatPercent($totalRoleWeight);
        $this->compositionViewData['total_role_weight_valid'] = abs($totalRoleWeight - 100.0) <= 0.01;
    }

    private function computeRepeaterTotalLabel(string $fieldName): string
    {
        $rows = is_array($this->data[$fieldName] ?? null) ? $this->data[$fieldName] : [];
        if ($rows === []) {
            return __('academic.final_theses.composition.unfilled');
        }

        $sum = 0.0;
        foreach ($rows as $row) {
            if (is_array($row)) {
                $sum += $this->safeFloat($row['weight'] ?? 0);
            }
        }

        return app(FinalThesisExamAndGradeService::class)->formatPercent(round($sum, 2));
    }

    private function isRepeaterTotalValid(string $fieldName): bool
    {
        $rows = is_array($this->data[$fieldName] ?? null) ? $this->data[$fieldName] : [];
        if ($rows === []) {
            return true;
        }

        $sum = 0.0;
        foreach ($rows as $row) {
            if (is_array($row)) {
                $sum += $this->safeFloat($row['weight'] ?? 0);
            }
        }

        return abs(round($sum, 2) - 100.0) <= 0.01;
    }

    private function safeFloat(mixed $value): float
    {
        $normalized = str_replace(',', '.', trim((string) ($value ?? '0')));

        return is_numeric($normalized) ? round((float) $normalized, 2) : 0.0;
    }
}
