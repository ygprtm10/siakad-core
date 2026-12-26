<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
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
 * Record Sub-Navigation Page inside FinalThesisStageRuleResource:
 * Komposisi Nilai Tugas Akhir (/academic/ms-syaratskripsi/{record}/komposisi-nilai).
 *
 * Supports both View mode and Ubah Data Edit mode across every dynamic stage tab:
 * - Native Filament 5 checkboxes & numeric Bobot Peran inputs for Pembimbing & Penguji
 * - Conditional per-role native Filament 5 Repeater sections selecting from FinalThesisGradeElement
 * - Transactional persistence via FinalThesisFinalGradeAndRulesService::saveRuleStageComposition()
 *   automatically updating composition_configured and refreshing tab & sub-nav status badges.
 *
 * @property-read Schema $form
 */
class ViewFinalThesisStageRuleCompositions extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected string $view = 'filament.academic.pages.final-thesis-stage-rules.view-final-thesis-stage-rule-compositions';

    public ?int $activeStageItemId = null;

    public bool $isEditing = false;

    public bool $useSupervisorRole = false;

    public string $supervisorRoleWeight = '';

    public bool $useExaminerRole = false;

    public string $examinerRoleWeight = '';

    /**
     * Native Filament 5 Repeater form state for supervisor_components & examiner_components.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Logic-free 3-column summary strip payload.
     *
     * @var array{unit_label: string, effective_period_label: string, thesis_type_label: string}
     */
    public array $ruleSummary = [
        'unit_label' => '-',
        'effective_period_label' => '-',
        'thesis_type_label' => '-',
    ];

    /**
     * Ordered stage tab metadata driven dynamically by $this->record->items.
     *
     * @var list<array{
     *     id: int,
     *     index: int,
     *     stage_name: string,
     *     label: string,
     *     weight_badge: string,
     *     badge_color: string,
     *     icon: ?string,
     *     composition_configured: bool
     * }>
     */
    public array $stageTabs = [];

    /**
     * Logic-free ViewModel payload for the active stage's Komposisi & Bobot Penilai section.
     *
     * @var array<string, mixed>
     */
    public array $compositionViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_rules.subnav.compositions');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_rules.compositions_page.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.stage_rules.subnav.compositions');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesisStageRule
            && FinalThesisStageRuleResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;
        $rule->loadMissing(['effectivePeriod']);

        $this->ruleSummary = [
            'unit_label' => (string) $rule->unit_label,
            'effective_period_label' => (string) ($rule->effectivePeriod?->name ?? '-'),
            'thesis_type_label' => ThesisProposalService::thesisTypeLabel((string) $rule->thesis_type),
        ];

        $requestedTab = request()->query('tab');
        $requestedTabId = is_numeric($requestedTab) ? (int) $requestedTab : null;

        $this->refreshStageTabsAndActiveComposition($requestedTabId);
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesisStageRule
            && FinalThesisStageRuleResource::canEdit($this->record);
    }

    /**
     * Switch active dynamic stage tab, exit edit mode cleanly, and reload target composition.
     */
    public function switchStageTab(int $stageItemId): void
    {
        $validIds = array_column($this->stageTabs, 'id');
        if (! in_array($stageItemId, $validIds, true)) {
            return;
        }

        $this->isEditing = false;
        $this->resetValidation();
        $this->activeStageItemId = $stageItemId;
        $this->loadActiveStageComposition();
    }

    /**
     * Enter Ubah Data edit mode hydrated from the active FinalThesisStageRuleItem.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage() && $this->activeStageItemId !== null, 403);

        $this->resetValidation();
        $this->syncEditorStateFromComposition();
        $this->isEditing = true;
    }

    /**
     * Discard unsaved changes and return to read-only View mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->loadActiveStageComposition();
    }

    /**
     * Clear Pembimbing weight & components when unchecked, or refresh live preview when toggled.
     */
    public function updatedUseSupervisorRole(bool $value): void
    {
        if (! $value) {
            $this->supervisorRoleWeight = '';
            $this->data['supervisor_components'] = [];
        }

        $this->recomputeLivePreview();
    }

    /**
     * Clear Penguji weight & components when unchecked, or refresh live preview when toggled.
     */
    public function updatedUseExaminerRole(bool $value): void
    {
        if (! $value) {
            $this->examinerRoleWeight = '';
            $this->data['examiner_components'] = [];
        }

        $this->recomputeLivePreview();
    }

    public function updatedSupervisorRoleWeight(): void
    {
        $this->recomputeLivePreview();
    }

    public function updatedExaminerRoleWeight(): void
    {
        $this->recomputeLivePreview();
    }

    /**
     * Native Filament 5 Repeater form schema for per-role Komponen Penilaian.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make(__('academic.final_theses.stage_rules.compositions_page.sections.supervisor_components'))
                    ->description(__('academic.final_theses.stage_rules.compositions_page.helpers.supervisor_components'))
                    ->visible(fn (): bool => $this->useSupervisorRole)
                    ->schema([
                        $this->buildComponentRepeater(
                            fieldName: 'supervisor_components',
                            label: __('academic.final_theses.stage_rules.compositions_page.columns.component_name'),
                        ),
                    ]),

                Section::make(__('academic.final_theses.stage_rules.compositions_page.sections.examiner_components'))
                    ->description(__('academic.final_theses.stage_rules.compositions_page.helpers.examiner_components'))
                    ->visible(fn (): bool => $this->useExaminerRole)
                    ->schema([
                        $this->buildComponentRepeater(
                            fieldName: 'examiner_components',
                            label: __('academic.final_theses.stage_rules.compositions_page.columns.component_name'),
                        ),
                    ]),
            ]);
    }

    /**
     * Validate and save active stage composition transactionally via FinalThesisFinalGradeAndRulesService.
     */
    public function saveComposition(): void
    {
        abort_unless($this->canManage() && $this->activeStageItemId !== null, 403);

        $formState = ($this->useSupervisorRole || $this->useExaminerRole)
            ? $this->form->getState()
            : ['supervisor_components' => [], 'examiner_components' => []];

        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        /** @var FinalThesisStageRuleItem|null $item */
        $item = $rule->items()
            ->with(['stage'])
            ->whereKey($this->activeStageItemId)
            ->first();

        if (! $item instanceof FinalThesisStageRuleItem) {
            return;
        }

        app(FinalThesisFinalGradeAndRulesService::class)->saveRuleStageComposition($item, [
            'use_supervisor_role' => $this->useSupervisorRole,
            'supervisor_role_weight' => $this->useSupervisorRole ? $this->supervisorRoleWeight : null,
            'supervisor_components' => $this->useSupervisorRole ? ($formState['supervisor_components'] ?? []) : [],
            'use_examiner_role' => $this->useExaminerRole,
            'examiner_role_weight' => $this->useExaminerRole ? $this->examinerRoleWeight : null,
            'examiner_components' => $this->useExaminerRole ? ($formState['examiner_components'] ?? []) : [],
        ]);

        $this->isEditing = false;
        $this->resetValidation();
        $this->record->refresh();
        $this->refreshStageTabsAndActiveComposition($this->activeStageItemId);

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.stage_rules.compositions_page.notifications.saved'))
            ->send();
    }

    /**
     * Live computed summary label for Pembimbing component weights in Edit mode.
     */
    public function getLiveSupervisorComponentTotalLabelProperty(): string
    {
        return $this->computeRepeaterTotalLabel('supervisor_components');
    }

    public function getLiveSupervisorComponentTotalBadgeColorProperty(): string
    {
        return $this->computeRepeaterTotalBadgeColor('supervisor_components');
    }

    /**
     * Live computed summary label for Penguji component weights in Edit mode.
     */
    public function getLiveExaminerComponentTotalLabelProperty(): string
    {
        return $this->computeRepeaterTotalLabel('examiner_components');
    }

    public function getLiveExaminerComponentTotalBadgeColorProperty(): string
    {
        return $this->computeRepeaterTotalBadgeColor('examiner_components');
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly with ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.stage_rules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('index', panel: 'academic')),

            Action::make('editData')
                ->label(__('academic.final_theses.stage_rules.compositions_page.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing && $this->activeStageItemId !== null)
                ->action(fn () => $this->startEditing()),

            Action::make('saveData')
                ->label(__('academic.final_theses.stage_rules.compositions_page.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action(fn () => $this->saveComposition()),

            Action::make('cancelEdit')
                ->label(__('academic.final_theses.stage_rules.compositions_page.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->cancelEditing()),
        ];
    }

    /**
     * Reload ordered stage tabs from $this->record->items and resolve active tab composition data.
     */
    protected function refreshStageTabsAndActiveComposition(?int $preferredItemId = null): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        $service = app(FinalThesisFinalGradeAndRulesService::class);
        $items = $rule->items()
            ->with(['stage'])
            ->get()
            ->values();

        $tabs = [];
        $tabIds = [];

        foreach ($items as $idx => $item) {
            /** @var FinalThesisStageRuleItem $item */
            $itemId = (int) $item->getKey();
            $number = $idx + 1;
            $stageName = (string) ($item->stage?->name ?? '-');
            $weightFormatted = $service->formatCompactPercent((float) ($item->weight ?? 0.0));
            $configured = (bool) $item->composition_configured;

            $tabs[] = [
                'id' => $itemId,
                'index' => $number,
                'stage_name' => $stageName,
                'label' => sprintf('%d. %s', $number, $stageName),
                'weight_badge' => __('academic.final_theses.stage_rules.compositions_page.stage_weight_label', [
                    'weight' => $weightFormatted,
                ]),
                'badge_color' => $configured ? 'success' : 'warning',
                'icon' => $configured ? null : 'heroicon-o-exclamation-triangle',
                'composition_configured' => $configured,
            ];
            $tabIds[] = $itemId;
        }

        $this->stageTabs = $tabs;

        if ($tabIds === []) {
            $this->activeStageItemId = null;
            $this->compositionViewData = [];

            return;
        }

        if ($preferredItemId !== null && in_array($preferredItemId, $tabIds, true)) {
            $this->activeStageItemId = $preferredItemId;
        } elseif ($this->activeStageItemId === null || ! in_array($this->activeStageItemId, $tabIds, true)) {
            $this->activeStageItemId = $tabIds[0];
        }

        $this->loadActiveStageComposition();
    }

    /**
     * Build logic-free composition ViewModel payload for the active stage tab
     * and synchronize editor properties.
     */
    protected function loadActiveStageComposition(): void
    {
        if ($this->activeStageItemId === null || ! $this->record instanceof FinalThesisStageRule) {
            $this->compositionViewData = [];

            return;
        }

        /** @var FinalThesisStageRuleItem|null $item */
        $item = $this->record->items()
            ->with(['stage'])
            ->whereKey($this->activeStageItemId)
            ->first();

        if (! $item instanceof FinalThesisStageRuleItem) {
            $this->compositionViewData = [];

            return;
        }

        $this->compositionViewData = app(FinalThesisFinalGradeAndRulesService::class)
            ->buildRuleStageCompositionViewData($item);

        $this->syncEditorStateFromComposition();
    }

    /**
     * Populate mutable Livewire form properties from the currently loaded $compositionViewData.
     */
    protected function syncEditorStateFromComposition(): void
    {
        $data = $this->compositionViewData;

        $this->useSupervisorRole = (bool) ($data['use_supervisor_role'] ?? false);
        $this->supervisorRoleWeight = ($this->useSupervisorRole && ($data['supervisor_role_weight'] ?? null) !== null)
            ? number_format((float) $data['supervisor_role_weight'], 2, '.', '')
            : '';

        $this->useExaminerRole = (bool) ($data['use_examiner_role'] ?? false);
        $this->examinerRoleWeight = ($this->useExaminerRole && ($data['examiner_role_weight'] ?? null) !== null)
            ? number_format((float) $data['examiner_role_weight'], 2, '.', '')
            : '';

        $supComponents = array_values(array_filter(array_map(static function (array $row): ?array {
            $elId = $row['element_id'] ?? null;
            if (! is_numeric($elId) || (int) $elId <= 0) {
                return null;
            }

            return [
                'element_id' => (int) $elId,
                'weight' => number_format((float) ($row['weight'] ?? 0), 2, '.', ''),
            ];
        }, is_array($data['supervisor_components'] ?? null) ? $data['supervisor_components'] : [])));

        $exmComponents = array_values(array_filter(array_map(static function (array $row): ?array {
            $elId = $row['element_id'] ?? null;
            if (! is_numeric($elId) || (int) $elId <= 0) {
                return null;
            }

            return [
                'element_id' => (int) $elId,
                'weight' => number_format((float) ($row['weight'] ?? 0), 2, '.', ''),
            ];
        }, is_array($data['examiner_components'] ?? null) ? $data['examiner_components'] : [])));

        $this->form->fill([
            'supervisor_components' => $supComponents,
            'examiner_components' => $exmComponents,
        ]);
    }

    /**
     * Recompute live Sumbangan ke Nilai Tahap & Total Bobot Penilai inside $compositionViewData.
     */
    protected function recomputeLivePreview(): void
    {
        $service = app(FinalThesisFinalGradeAndRulesService::class);
        $unfilledLabel = __('academic.final_theses.stage_rules.compositions_page.unfilled');

        $supWeight = $this->useSupervisorRole ? $this->parseOptionalFloat($this->supervisorRoleWeight) : null;
        $exmWeight = $this->useExaminerRole ? $this->parseOptionalFloat($this->examinerRoleWeight) : null;

        $hasAnyWeight = $supWeight !== null || $exmWeight !== null;
        $totalWeight = round(($supWeight ?? 0.0) + ($exmWeight ?? 0.0), 2);

        $this->compositionViewData['use_supervisor_role'] = $this->useSupervisorRole;
        $this->compositionViewData['supervisor_role_weight'] = $supWeight;
        $this->compositionViewData['supervisor_weight_is_filled'] = $supWeight !== null;
        $this->compositionViewData['supervisor_weight_label'] = $supWeight !== null
            ? $service->formatDecimalPercent($supWeight)
            : $unfilledLabel;
        $this->compositionViewData['supervisor_contribution_label'] = $supWeight !== null
            ? $service->formatDecimalPercent($supWeight)
            : '-';

        $this->compositionViewData['use_examiner_role'] = $this->useExaminerRole;
        $this->compositionViewData['examiner_role_weight'] = $exmWeight;
        $this->compositionViewData['examiner_weight_is_filled'] = $exmWeight !== null;
        $this->compositionViewData['examiner_weight_label'] = $exmWeight !== null
            ? $service->formatDecimalPercent($exmWeight)
            : $unfilledLabel;
        $this->compositionViewData['examiner_contribution_label'] = $exmWeight !== null
            ? $service->formatDecimalPercent($exmWeight)
            : '-';

        $this->compositionViewData['total_weight'] = $totalWeight;
        $this->compositionViewData['total_weight_is_filled'] = $hasAnyWeight;
        $this->compositionViewData['total_weight_is_valid'] = $hasAnyWeight && abs($totalWeight - 100.0) <= 0.01;
        $this->compositionViewData['total_weight_exceeds'] = $totalWeight > 100.001;
        $this->compositionViewData['total_weight_label'] = $hasAnyWeight
            ? $service->formatDecimalPercent($totalWeight)
            : $unfilledLabel;
        $this->compositionViewData['total_contribution_formatted'] = $service->formatDecimalPercent($totalWeight);
    }

    /**
     * Build one native Filament 5 Repeater selecting elements from FinalThesisGradeElement.
     */
    private function buildComponentRepeater(string $fieldName, string $label): Repeater
    {
        return Repeater::make($fieldName)
            ->hiddenLabel()
            ->addActionLabel(__('academic.final_theses.stage_rules.compositions_page.actions.add_component'))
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
                            ->placeholder(__('academic.final_theses.stage_rules.compositions_page.placeholders.select_component'))
                            ->options(static fn (): array => app(FinalThesisFinalGradeAndRulesService::class)->getGradeElementOptions())
                            ->searchable()
                            ->native(false)
                            ->distinct()
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 8]),

                        TextInput::make('weight')
                            ->label(__('academic.final_theses.stage_rules.compositions_page.columns.component_weight'))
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

    private function computeRepeaterTotalLabel(string $fieldName): string
    {
        $rows = is_array($this->data[$fieldName] ?? null) ? $this->data[$fieldName] : [];
        if ($rows === []) {
            return __('academic.final_theses.stage_rules.compositions_page.unfilled');
        }

        $sum = $this->computeRepeaterWeightSum($rows);

        return app(FinalThesisFinalGradeAndRulesService::class)->formatDecimalPercent($sum);
    }

    private function computeRepeaterTotalBadgeColor(string $fieldName): string
    {
        $rows = is_array($this->data[$fieldName] ?? null) ? $this->data[$fieldName] : [];
        if ($rows === []) {
            return 'gray';
        }

        $sum = $this->computeRepeaterWeightSum($rows);
        if ($sum > 100.001) {
            return 'danger';
        }

        return abs($sum - 100.0) <= 0.01 ? 'success' : 'warning';
    }

    /**
     * @param  array<int|string, mixed>  $rows
     */
    private function computeRepeaterWeightSum(array $rows): float
    {
        $sum = 0.0;
        foreach ($rows as $row) {
            if (is_array($row)) {
                $val = $this->parseOptionalFloat($row['weight'] ?? null);
                if ($val !== null) {
                    $sum += $val;
                }
            }
        }

        return round($sum, 2);
    }

    private function parseOptionalFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $normalized = str_replace(',', '.', trim((string) $value));
        if ($normalized === '' || ! is_numeric($normalized)) {
            return null;
        }

        return round((float) $normalized, 2);
    }
}
