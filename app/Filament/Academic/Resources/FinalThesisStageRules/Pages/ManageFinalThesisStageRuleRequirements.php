<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Group;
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
 * Record Sub-Navigation Page inside FinalThesisStageRuleResource:
 * Syarat Tahapan (/academic/ms-syaratskripsi/{record}/syarat-tahapan).
 *
 * Dynamically renders ordered stage tabs driven by Detail Tahap ($this->record->items),
 * with View mode (native Filament 5 Table + solid red icon-only DeleteAction with confirmation)
 * and Add/Edit mode (100% native Filament 5 Table Repeater supporting all 4 Tipe Syarat).
 *
 * @property-read Schema $requirementsForm
 */
class ManageFinalThesisStageRuleRequirements extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = FinalThesisStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.final-thesis-stage-rules.manage-final-thesis-stage-rule-requirements';

    public bool $isEditing = false;

    public ?int $activeStageItemId = null;

    public bool $activeTabHasRequirements = false;

    public string $detailStageUrl = '';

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
     *     requirements_count: int,
     *     badge: string,
     *     badge_color: string,
     *     icon: ?string
     * }>
     */
    public array $stageTabs = [];

    /**
     * Mutable Table Repeater state for Add/Edit mode.
     *
     * @var array<string, mixed>|null
     */
    public ?array $requirementsFormData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_rules.subnav.requirements');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_rules.requirements_page.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.stage_rules.requirements_page.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.stage_rules.subnav.requirements');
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

        $this->detailStageUrl = FinalThesisStageRuleResource::getUrl(
            'view',
            ['record' => $rule],
            panel: 'academic',
        );

        $requestedTab = request()->query('tab');
        $requestedTabId = is_numeric($requestedTab) ? (int) $requestedTab : null;

        $this->refreshStageTabsAndActiveRequirements($requestedTabId);
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesisStageRule
            && FinalThesisStageRuleResource::canEdit($this->record);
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
     * Enter Add mode for an empty tab, pre-seeding 1 blank Table Repeater row.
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
                    'requirement_type' => FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
                    'required_quantity' => null,
                    'is_active' => 1,
                ],
            ],
        ]);

        $this->isEditing = true;
    }

    /**
     * Enter Edit mode for a populated tab, loading existing requirements into the Table Repeater.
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
     * Discard unsaved Table Repeater edits and exit Add/Edit mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->loadActiveStageRequirements();
    }

    /**
     * Validate and persist active tab requirements transactionally via FinalThesisFinalGradeAndRulesService.
     */
    public function saveRequirements(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->activeStageItemId === null) {
            return;
        }

        $state = $this->requirementsForm->getState();
        $rows = is_array($state['requirements'] ?? null) ? $state['requirements'] : [];

        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        /** @var FinalThesisStageRuleItem|null $item */
        $item = $rule->items()->whereKey($this->activeStageItemId)->first();
        if (! $item instanceof FinalThesisStageRuleItem) {
            return;
        }

        app(FinalThesisFinalGradeAndRulesService::class)->saveStageRuleRequirements($item, $rows);

        $this->isEditing = false;
        $this->refreshStageTabsAndActiveRequirements($this->activeStageItemId);
        $this->resetTable();

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.stage_rules.requirements_page.notifications.saved'))
            ->send();
    }

    /**
     * 100% Native Filament 5 Table Repeater schema for Add/Edit mode.
     */
    public function requirementsForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('requirementsFormData')
            ->components([
                Repeater::make('requirements')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make(__('academic.final_theses.stage_rules.requirements_page.columns.name_and_notes'))
                            ->markAsRequired(),
                        TableColumn::make(__('academic.final_theses.stage_rules.requirements_page.columns.requirement_type'))
                            ->markAsRequired()
                            ->width('11.5rem'),
                        TableColumn::make(__('academic.final_theses.stage_rules.requirements_page.columns.quantity'))
                            ->width('7rem'),
                        TableColumn::make(__('academic.final_theses.stage_rules.requirements_page.columns.status'))
                            ->markAsRequired()
                            ->width('9.5rem'),
                    ])
                    ->addActionLabel(__('academic.final_theses.stage_rules.requirements_modal.add_row'))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->deleteAction(static fn (Action $action): Action => $action
                        ->button()
                        ->hiddenLabel()
                        ->size('sm')
                        ->color('danger')
                        ->icon(Heroicon::OutlinedTrash)
                        ->tooltip(__('academic.final_theses.stage_rules.actions.delete')))
                    ->schema([
                        Group::make([
                            TextInput::make('name')
                                ->hiddenLabel()
                                ->placeholder(__('academic.final_theses.stage_rules.requirements_page.placeholders.select_name'))
                                ->datalist(static fn (): array => app(FinalThesisFinalGradeAndRulesService::class)->requirementPresetOptions())
                                ->maxLength(255)
                                ->required(),

                            Textarea::make('description')
                                ->hiddenLabel()
                                ->placeholder(__('academic.final_theses.stage_rules.requirements_page.placeholders.description'))
                                ->rows(2)
                                ->maxLength(255)
                                ->nullable(),
                        ])->columns(1),

                        Select::make('requirement_type')
                            ->hiddenLabel()
                            ->options(static fn (): array => FinalThesisFinalGradeAndRulesService::requirementTypeOptions())
                            ->default(FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD)
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                if (! FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity(is_string($state) ? $state : null)) {
                                    $set('required_quantity', null);
                                }
                            })
                            ->required(),

                        TextInput::make('required_quantity')
                            ->hiddenLabel()
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(999)
                            ->disabled(static fn (Get $get): bool => ! FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity(
                                is_string($get('requirement_type')) ? $get('requirement_type') : null,
                            ))
                            ->required(static fn (Get $get): bool => FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity(
                                is_string($get('requirement_type')) ? $get('requirement_type') : null,
                            ))
                            ->dehydrateStateUsing(static fn (mixed $state, Get $get): ?int => (
                                FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity(
                                    is_string($get('requirement_type')) ? $get('requirement_type') : null,
                                ) && is_numeric($state)
                            ) ? (int) $state : null),

                        Select::make('is_active')
                            ->hiddenLabel()
                            ->options(static fn (): array => FinalThesisFinalGradeAndRulesService::requirementStatusOptions())
                            ->default(1)
                            ->native(false)
                            ->required(),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table for View mode displaying active stage requirements.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => FinalThesisStageRuleRequirement::query()
                ->where('final_thesis_stage_rule_item_id', $this->activeStageItemId ?? 0)
                ->orderBy('sort_order')
                ->orderBy('id'))
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.final_theses.stage_rules.requirements_page.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.final_theses.stage_rules.requirements_page.columns.name_and_notes'))
                    ->weight('semibold')
                    ->description(static fn (FinalThesisStageRuleRequirement $record): ?string => filled($record->description) ? (string) $record->description : null)
                    ->wrap(),

                TextColumn::make('requirement_type')
                    ->label(__('academic.final_theses.stage_rules.requirements_page.columns.requirement_type'))
                    ->formatStateUsing(static fn (mixed $state): string => FinalThesisFinalGradeAndRulesService::requirementTypeLabel(
                        is_string($state) ? $state : null,
                    ))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('required_quantity')
                    ->label(__('academic.final_theses.stage_rules.requirements_page.columns.quantity'))
                    ->alignCenter()
                    ->state(static fn (FinalThesisStageRuleRequirement $record): string => (
                        FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity((string) $record->requirement_type)
                        && $record->required_quantity !== null
                    ) ? (string) $record->required_quantity : '')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('is_active')
                    ->label(__('academic.final_theses.stage_rules.requirements_page.columns.status'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.final_theses.stage_rules.requirement_statuses.active')
                        : __('academic.final_theses.stage_rules.requirement_statuses.inactive'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.final_theses.stage_rules.actions.delete'))
                    ->tooltip(__('academic.final_theses.stage_rules.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('academic.final_theses.stage_rules.requirements_page.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.stage_rules.requirements_page.modals.delete_description'))
                    ->modalCancelActionLabel(__('academic.final_theses.stage_rules.actions.cancel'))
                    ->using(function (FinalThesisStageRuleRequirement $record): bool {
                        app(FinalThesisFinalGradeAndRulesService::class)->deleteStageRuleRequirement($record);
                        $this->refreshStageTabsAndActiveRequirements($this->activeStageItemId);

                        return true;
                    })
                    ->successNotificationTitle(__('academic.final_theses.stage_rules.requirements_page.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.final_theses.stage_rules.requirements_page.empty_requirements'));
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
                ->label(__('academic.final_theses.stage_rules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('index', panel: 'academic')),

            Action::make('add')
                ->label(__('academic.final_theses.stage_rules.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage()
                    && ! $this->isEditing
                    && $this->activeStageItemId !== null
                    && ! $this->activeTabHasRequirements)
                ->action(fn () => $this->startAdding()),

            Action::make('edit')
                ->label(__('academic.final_theses.stage_rules.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage()
                    && ! $this->isEditing
                    && $this->activeStageItemId !== null
                    && $this->activeTabHasRequirements)
                ->action(fn () => $this->startEditing()),

            Action::make('save')
                ->label(__('academic.final_theses.stage_rules.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action(fn () => $this->saveRequirements()),

            Action::make('cancel')
                ->label(__('academic.final_theses.stage_rules.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->cancelEditing()),
        ];
    }

    /**
     * Reload ordered stage tabs from $this->record->items and resolve active tab + requirements.
     */
    protected function refreshStageTabsAndActiveRequirements(?int $preferredItemId = null): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        $items = $rule->items()
            ->with(['stage'])
            ->withCount('requirements')
            ->get()
            ->values();

        $tabs = [];
        $tabIds = [];

        foreach ($items as $idx => $item) {
            /** @var FinalThesisStageRuleItem $item */
            $itemId = (int) $item->getKey();
            $number = $idx + 1;
            $stageName = (string) ($item->stage?->name ?? '-');
            $reqCount = (int) ($item->requirements_count ?? 0);

            $tabs[] = [
                'id' => $itemId,
                'index' => $number,
                'stage_name' => $stageName,
                'label' => sprintf('%d. %s', $number, $stageName),
                'requirements_count' => $reqCount,
                'badge' => (string) $reqCount,
                'badge_color' => $reqCount === 0 ? 'warning' : 'info',
                'icon' => $reqCount === 0 ? 'heroicon-o-exclamation-triangle' : null,
            ];
            $tabIds[] = $itemId;
        }

        $this->stageTabs = $tabs;

        if ($tabIds === []) {
            $this->activeStageItemId = null;
            $this->activeTabHasRequirements = false;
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
     * Load active tab requirements into Edit-mode Table Repeater and compute populated flag.
     */
    protected function loadActiveStageRequirements(): void
    {
        if ($this->activeStageItemId === null) {
            $this->activeTabHasRequirements = false;
            $this->requirementsForm->fill(['requirements' => []]);

            return;
        }

        $rows = FinalThesisStageRuleRequirement::query()
            ->where('final_thesis_stage_rule_item_id', $this->activeStageItemId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $formRows = [];

        foreach ($rows as $row) {
            /** @var FinalThesisStageRuleRequirement $row */
            $reqType = (string) $row->requirement_type;

            $formRows[] = [
                'name' => (string) $row->name,
                'description' => (string) ($row->description ?? ''),
                'requirement_type' => $reqType,
                'required_quantity' => FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity($reqType)
                    ? $row->required_quantity
                    : null,
                'is_active' => $row->is_active ? 1 : 0,
            ];
        }

        $this->activeTabHasRequirements = $formRows !== [];
        $this->requirementsForm->fill([
            'requirements' => $formRows,
        ]);
    }
}
