<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules\Pages;

use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Page inside ThesisProposalStageRuleResource:
 * Syarat Proposal (/academic/ms-syaratajuta/{record}/syarat-proposal).
 *
 * Dynamically renders ordered stage tabs driven by Detail Tahap ($this->record->items),
 * with View mode (native Filament 5 Table + confirmation delete modal) and
 * Edit/Add mode (100% native Filament 5 Repeater).
 *
 * @property-read Schema $requirementsForm
 */
class ManageThesisProposalStageRuleRequirements extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ThesisProposalStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.thesis-proposal-stage-rules.manage-thesis-proposal-stage-rule-requirements';

    public bool $isEditing = false;

    public ?int $activeStageItemId = null;

    public bool $activeTabHasRequirements = false;

    public string $detailStagesUrl = '';

    /**
     * Logic-free 2-column summary strip payload.
     *
     * @var array{unit_label: string, thesis_type_label: string}
     */
    public array $ruleSummary = [
        'unit_label' => '-',
        'thesis_type_label' => '-',
    ];

    /**
     * Ordered stage tab metadata driven dynamically by $this->record->items.
     *
     * @var list<array{id: int, index: int, stage_name: string, label: string, requirements_count: int}>
     */
    public array $stageTabs = [];

    /**
     * Active stage tab requirement rows formatted for logic-free View mode rendering.
     *
     * @var list<array{
     *     id: int,
     *     name: string,
     *     description: string,
     *     requirement_type: string,
     *     requirement_type_label: string,
     *     quantity_display: string,
     *     is_active: bool,
     *     status_label: string
     * }>
     */
    public array $activeRequirements = [];

    /**
     * Mutable Repeater state for Edit/Add mode.
     *
     * @var array<string, mixed>|null
     */
    public ?array $requirementsFormData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.stage_rules.subnav.requirements');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.stage_rules.requirements_page.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.stage_rules.requirements_page.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.stage_rules.subnav.requirements');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposalStageRule
            && ThesisProposalStageRuleResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposalStageRule $rule */
        $rule = $this->record;

        $this->ruleSummary = [
            'unit_label' => (string) $rule->unit_label,
            'thesis_type_label' => ThesisProposalService::thesisTypeLabel((string) $rule->thesis_type),
        ];

        $this->detailStagesUrl = ThesisProposalStageRuleResource::getUrl(
            'stages',
            ['record' => $rule],
            panel: 'academic',
        );

        $requestedTab = request()->query('tab');
        $requestedTabId = is_numeric($requestedTab) ? (int) $requestedTab : null;

        $this->refreshStageTabsAndActiveRequirements($requestedTabId);
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposalStageRule
            && ThesisProposalStageRuleResource::canEdit($this->record);
    }

    /**
     * Switch active dynamic stage tab and cleanly exit edit mode.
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
        $this->loadActiveStageRequirements();
        $this->resetTable();
    }

    /**
     * Enter Edit mode for a populated tab, loading existing requirements into the Repeater.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->activeStageItemId === null) {
            return;
        }

        $this->loadActiveStageRequirements();
        $this->isEditing = true;
    }

    /**
     * Enter Add mode for an empty tab, pre-seeding 1 blank Repeater row.
     */
    public function startAdding(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->activeStageItemId === null) {
            return;
        }

        $this->requirementsForm->fill([
            'requirements' => [
                [
                    'name' => '',
                    'description' => '',
                    'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD,
                    'physical_quantity' => null,
                    'is_active' => 1,
                ],
            ],
        ]);

        $this->isEditing = true;
    }

    /**
     * Discard unsaved Repeater edits and exit Edit/Add mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->loadActiveStageRequirements();
    }

    /**
     * Validate and save active tab requirements transactionally via ThesisProposalGradingAndRulesService.
     */
    public function saveRequirements(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->activeStageItemId === null) {
            return;
        }

        $state = $this->requirementsForm->getState();
        $rows = is_array($state['requirements'] ?? null) ? $state['requirements'] : [];

        /** @var ThesisProposalStageRule $rule */
        $rule = $this->record;

        /** @var ThesisProposalStageRuleItem|null $item */
        $item = $rule->items()->whereKey($this->activeStageItemId)->first();
        if (! $item instanceof ThesisProposalStageRuleItem) {
            return;
        }

        app(ThesisProposalGradingAndRulesService::class)->saveStageRequirements($item, $rows);

        $this->isEditing = false;
        $this->refreshStageTabsAndActiveRequirements($this->activeStageItemId);
        $this->resetTable();

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.stage_rules.requirements_page.notifications.saved'))
            ->send();
    }

    /**
     * Native Filament 5 confirmation modal action for deleting a single requirement row in View mode.
     */
    public function deleteRequirementAction(): Action
    {
        return Action::make('deleteRequirement')
            ->label(__('academic.thesis_proposals.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(__('academic.thesis_proposals.stage_rules.requirements_page.modals.delete_heading'))
            ->modalDescription(__('academic.thesis_proposals.stage_rules.requirements_page.modals.delete_description'))
            ->modalCancelActionLabel(__('academic.thesis_proposals.stage_rules.stages.actions.cancel'))
            ->action(function (array $arguments): void {
                abort_unless($this->canManage(), 403);

                $requirementId = is_numeric($arguments['requirementId'] ?? null)
                    ? (int) $arguments['requirementId']
                    : 0;

                if ($requirementId <= 0 || $this->activeStageItemId === null) {
                    return;
                }

                /** @var ThesisProposalStageRuleRequirement|null $requirement */
                $requirement = ThesisProposalStageRuleRequirement::query()
                    ->where('thesis_proposal_stage_rule_item_id', $this->activeStageItemId)
                    ->whereKey($requirementId)
                    ->first();

                if (! $requirement instanceof ThesisProposalStageRuleRequirement) {
                    return;
                }

                app(ThesisProposalGradingAndRulesService::class)->deleteStageRequirement($requirement);

                $this->refreshStageTabsAndActiveRequirements($this->activeStageItemId);
                $this->resetTable();

                Notification::make()
                    ->success()
                    ->title(__('academic.thesis_proposals.stage_rules.requirements_page.notifications.deleted'))
                    ->send();
            });
    }

    /**
     * 100% Native Filament 5 Repeater form schema for Edit/Add mode.
     */
    public function requirementsForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('requirementsFormData')
            ->components([
                Repeater::make('requirements')
                    ->hiddenLabel()
                    ->addActionLabel(__('academic.thesis_proposals.stage_rules.stages.actions.add_row'))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                    ->columns(['default' => 1, 'lg' => 12])
                    ->schema([
                        TextInput::make('name')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.name'))
                            ->placeholder(__('academic.thesis_proposals.stage_rules.requirements_page.placeholders.select_name'))
                            ->datalist(static fn (): array => app(ThesisProposalGradingAndRulesService::class)->requirementPresetOptions())
                            ->maxLength(255)
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 4]),

                        Textarea::make('description')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.description'))
                            ->placeholder(__('academic.thesis_proposals.stage_rules.requirements_page.placeholders.description'))
                            ->rows(2)
                            ->maxLength(255)
                            ->nullable()
                            ->columnSpan(['default' => 1, 'lg' => 3]),

                        Select::make('requirement_type')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.requirement_type'))
                            ->options(static fn (): array => ThesisProposalGradingAndRulesService::requirementTypeOptions())
                            ->default(ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD)
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                if ((string) $state !== ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD) {
                                    $set('physical_quantity', null);
                                }
                            })
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 2]),

                        TextInput::make('physical_quantity')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.quantity'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(99)
                            ->disabled(static fn (Get $get): bool => (string) ($get('requirement_type') ?? '') !== ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD)
                            ->required(static fn (Get $get): bool => (string) ($get('requirement_type') ?? '') === ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD)
                            ->dehydrateStateUsing(static fn (mixed $state, Get $get): ?int => ((string) ($get('requirement_type') ?? '') === ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD && is_numeric($state))
                                ? (int) $state
                                : null)
                            ->columnSpan(['default' => 1, 'lg' => 1]),

                        Select::make('is_active')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.status'))
                            ->options(static fn (): array => ThesisProposalGradingAndRulesService::requirementStatusOptions())
                            ->default(1)
                            ->native(false)
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 2]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table for View mode displaying active stage requirements.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ThesisProposalStageRuleRequirement::query()
                ->where('thesis_proposal_stage_rule_item_id', $this->activeStageItemId ?? 0)
                ->orderBy('sort_order')
                ->orderBy('id'))
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.thesis_proposals.stage_rules.requirements_page.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.thesis_proposals.stage_rules.requirements_page.columns.name_and_notes'))
                    ->weight('semibold')
                    ->description(static fn (ThesisProposalStageRuleRequirement $record): ?string => filled($record->description) ? (string) $record->description : null)
                    ->wrap(),
                TextColumn::make('requirement_type')
                    ->label(__('academic.thesis_proposals.stage_rules.requirements_page.columns.requirement_type'))
                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalGradingAndRulesService::requirementTypeLabel(is_string($state) ? $state : ''))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('physical_quantity')
                    ->label(__('academic.thesis_proposals.stage_rules.requirements_page.columns.quantity'))
                    ->alignCenter()
                    ->state(static fn (ThesisProposalStageRuleRequirement $record): string => ((string) $record->requirement_type === ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD && $record->physical_quantity !== null)
                        ? (string) $record->physical_quantity
                        : '-')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('is_active')
                    ->label(__('academic.thesis_proposals.stage_rules.requirements_page.columns.status'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.thesis_proposals.stage_rules.requirement_statuses.active')
                        : __('academic.thesis_proposals.stage_rules.requirement_statuses.inactive'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.delete'))
                    ->tooltip(__('academic.thesis_proposals.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('academic.thesis_proposals.stage_rules.requirements_page.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.stage_rules.requirements_page.modals.delete_description'))
                    ->modalCancelActionLabel(__('academic.thesis_proposals.stage_rules.stages.actions.cancel'))
                    ->using(function (ThesisProposalStageRuleRequirement $record): bool {
                        app(ThesisProposalGradingAndRulesService::class)->deleteStageRequirement($record);
                        $this->refreshStageTabsAndActiveRequirements($this->activeStageItemId);

                        return true;
                    })
                    ->successNotificationTitle(__('academic.thesis_proposals.stage_rules.requirements_page.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.stage_rules.requirements_page.empty_requirements'));
    }

    /**
     * Register ALL smart header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalStageRuleResource::getUrl('index', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.thesis_proposals.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage()
                    && ! $this->isEditing
                    && $this->activeStageItemId !== null
                    && $this->activeTabHasRequirements)
                ->action('startEditing'),

            Action::make('add')
                ->label(__('academic.thesis_proposals.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage()
                    && ! $this->isEditing
                    && $this->activeStageItemId !== null
                    && ! $this->activeTabHasRequirements)
                ->action('startAdding'),

            Action::make('save')
                ->label(__('academic.thesis_proposals.stage_rules.stages.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action('saveRequirements'),

            Action::make('cancel')
                ->label(__('academic.thesis_proposals.stage_rules.stages.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),
        ];
    }

    /**
     * Reload ordered stage tabs from $this->record->items and resolve active tab + requirements.
     */
    protected function refreshStageTabsAndActiveRequirements(?int $preferredItemId = null): void
    {
        /** @var ThesisProposalStageRule $rule */
        $rule = $this->record;

        $items = $rule->items()
            ->with(['stage'])
            ->withCount('requirements')
            ->get()
            ->values();

        $tabs = [];
        $tabIds = [];

        foreach ($items as $idx => $item) {
            /** @var ThesisProposalStageRuleItem $item */
            $itemId = (int) $item->getKey();
            $number = $idx + 1;
            $stageName = (string) ($item->stage?->name ?? '-');

            $tabs[] = [
                'id' => $itemId,
                'index' => $number,
                'stage_name' => $stageName,
                'label' => sprintf('%d. %s', $number, $stageName),
                'requirements_count' => (int) ($item->requirements_count ?? 0),
            ];
            $tabIds[] = $itemId;
        }

        $this->stageTabs = $tabs;

        if ($tabIds === []) {
            $this->activeStageItemId = null;
            $this->activeTabHasRequirements = false;
            $this->activeRequirements = [];
            $this->requirementsForm->fill(['requirements' => []]);

            return;
        }

        if ($preferredItemId !== null && in_array($preferredItemId, $tabIds, true)) {
            $this->activeStageItemId = $preferredItemId;
        } elseif ($this->activeStageItemId === null || ! in_array($this->activeStageItemId, $tabIds, true)) {
            $this->activeStageItemId = $tabIds[0];
        }

        $this->loadActiveStageRequirements();
    }

    /**
     * Load active tab requirements into both View-mode table rows and Edit-mode Repeater form.
     */
    protected function loadActiveStageRequirements(): void
    {
        if ($this->activeStageItemId === null) {
            $this->activeTabHasRequirements = false;
            $this->activeRequirements = [];
            $this->requirementsForm->fill(['requirements' => []]);

            return;
        }

        $rows = ThesisProposalStageRuleRequirement::query()
            ->where('thesis_proposal_stage_rule_item_id', $this->activeStageItemId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $viewRows = [];
        $formRows = [];

        foreach ($rows as $row) {
            /** @var ThesisProposalStageRuleRequirement $row */
            $reqType = (string) $row->requirement_type;
            $isNoUpload = $reqType === ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD;

            $viewRows[] = [
                'id' => (int) $row->getKey(),
                'name' => (string) $row->name,
                'description' => (string) ($row->description ?? ''),
                'requirement_type' => $reqType,
                'requirement_type_label' => ThesisProposalGradingAndRulesService::requirementTypeLabel($reqType),
                'quantity_display' => ($isNoUpload && $row->physical_quantity !== null)
                    ? (string) $row->physical_quantity
                    : '-',
                'is_active' => (bool) $row->is_active,
                'status_label' => $row->is_active
                    ? __('academic.thesis_proposals.stage_rules.requirement_statuses.active')
                    : __('academic.thesis_proposals.stage_rules.requirement_statuses.inactive'),
            ];

            $formRows[] = [
                'name' => (string) $row->name,
                'description' => (string) ($row->description ?? ''),
                'requirement_type' => $reqType,
                'physical_quantity' => $isNoUpload ? $row->physical_quantity : null,
                'is_active' => $row->is_active ? 1 : 0,
            ];
        }

        $this->activeRequirements = $viewRows;
        $this->activeTabHasRequirements = $viewRows !== [];
        $this->requirementsForm->fill([
            'requirements' => $formRows,
        ]);
    }
}
