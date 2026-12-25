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
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Page inside ThesisProposalStageRuleResource:
 * Detail Tahap (/academic/ms-syaratajuta/{record}/detail-tahap).
 *
 * View mode renders a native Filament 5 Table with clickable "Terdapat N Syarat" / "+ Tambahkan"
 * modal triggers ("Tambah Syarat - {Nama Tahapan}") and row delete actions.
 * Edit mode renders a reorderable native Filament 5 Repeater for drag-to-reorder stages.
 *
 * @property-read Schema $stagesForm
 */
class ManageThesisProposalStageRuleStages extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ThesisProposalStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected string $view = 'filament.academic.pages.thesis-proposal-stage-rules.manage-thesis-proposal-stage-rule-stages';

    public bool $isEditing = false;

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
     * Mutable Repeater state for Edit mode.
     *
     * @var array<string, mixed>|null
     */
    public ?array $stagesFormData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.stage_rules.subnav.detail_stages');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.stage_rules.stages.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.stage_rules.stages.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.stage_rules.subnav.detail_stages');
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

        $this->loadStagesFormFromDatabase();
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposalStageRule
            && ThesisProposalStageRuleResource::canEdit($this->record);
    }

    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        $this->loadStagesFormFromDatabase();
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->loadStagesFormFromDatabase();
    }

    /**
     * Validate and synchronize ordered stages transactionally, preserving existing item IDs.
     */
    public function saveStages(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->stagesForm->getState();
        $rows = is_array($state['stages'] ?? null) ? $state['stages'] : [];

        /** @var ThesisProposalStageRule $rule */
        $rule = $this->record;

        app(ThesisProposalGradingAndRulesService::class)->syncRuleStages($rule, $rows);

        $this->isEditing = false;
        $this->loadStagesFormFromDatabase();
        $this->resetTable();

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.stage_rules.stages.notifications.saved'))
            ->send();
    }

    /**
     * Native Filament 5 reorderable Repeater schema for Edit mode.
     */
    public function stagesForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('stagesFormData')
            ->components([
                Repeater::make('stages')
                    ->hiddenLabel()
                    ->reorderable(true)
                    ->reorderableWithButtons(true)
                    ->addActionLabel(__('academic.thesis_proposals.stage_rules.stages.actions.add_row'))
                    ->helperText(__('academic.thesis_proposals.stage_rules.stages.reorder_helper'))
                    ->defaultItems(0)
                    ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                    ->itemLabel(static function (array $state, ?string $uuid, Repeater $component): string {
                        $keys = array_keys((array) ($component->getRawState() ?? []));
                        $index = $uuid !== null ? array_search($uuid, $keys, true) : false;
                        $number = is_int($index) ? $index + 1 : 1;

                        return __('academic.thesis_proposals.stage_rules.stages.order_item_label', [
                            'number' => $number,
                        ]);
                    })
                    ->columns(['default' => 1, 'lg' => 12])
                    ->schema([
                        Hidden::make('id'),
                        Hidden::make('requirements_count')->default(0),

                        Select::make('thesis_proposal_stage_id')
                            ->label(__('academic.thesis_proposals.stage_rules.stages.columns.stage_name'))
                            ->placeholder(__('academic.thesis_proposals.stage_rules.stages.placeholders.select_stage'))
                            ->options(static fn (): array => app(ThesisProposalGradingAndRulesService::class)->getStageOptions())
                            ->searchable()
                            ->native(false)
                            ->distinct()
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 5]),

                        Select::make('stage_type')
                            ->label(__('academic.thesis_proposals.stage_rules.stages.columns.stage_type'))
                            ->options(static fn (): array => ThesisProposalGradingAndRulesService::stageTypeOptions())
                            ->default(ThesisProposalStageRuleItem::STAGE_TYPE_WITHOUT_EXAM)
                            ->native(false)
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 4]),

                        TextEntry::make('requirements_summary')
                            ->label(__('academic.thesis_proposals.stage_rules.stages.columns.requirements'))
                            ->state(static function (Get $get): string {
                                $count = (int) ($get('requirements_count') ?? 0);

                                if ($count > 0) {
                                    return __('academic.thesis_proposals.stage_rules.stages.requirements_count_text', [
                                        'count' => $count,
                                    ]);
                                }

                                return __('academic.thesis_proposals.stage_rules.stages.no_requirements_text');
                            })
                            ->columnSpan(['default' => 1, 'lg' => 3]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table for View mode with clickable Syarat Tahapan modal action.
     */
    public function table(Table $table): Table
    {
        /** @var ThesisProposalStageRule $rule */
        $rule = $this->record;

        return $table
            ->query(fn (): Builder => ThesisProposalStageRuleItem::query()
                ->where('thesis_proposal_stage_rule_id', $rule->getKey())
                ->with(['stage'])
                ->withCount('requirements')
                ->orderBy('sort_order')
                ->orderBy('id'))
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.thesis_proposals.stage_rules.columns.actions'))
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('academic.thesis_proposals.stage_rules.stages.columns.order'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('stage.name')
                    ->label(__('academic.thesis_proposals.stage_rules.stages.columns.stage_name'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('stage_type')
                    ->label(__('academic.thesis_proposals.stage_rules.stages.columns.stage_type'))
                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalGradingAndRulesService::stageTypeLabel(is_string($state) ? $state : null))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('requirements_count')
                    ->label(__('academic.thesis_proposals.stage_rules.stages.columns.requirements'))
                    ->formatStateUsing(static function (ThesisProposalStageRuleItem $record): string {
                        $count = (int) ($record->requirements_count ?? 0);

                        if ($count > 0) {
                            return __('academic.thesis_proposals.stage_rules.stages.requirements_count_text', [
                                'count' => $count,
                            ]);
                        }

                        return __('academic.thesis_proposals.stage_rules.stages.add_requirements_btn');
                    })
                    ->badge(static fn (ThesisProposalStageRuleItem $record): bool => (int) ($record->requirements_count ?? 0) === 0)
                    ->color(static fn (ThesisProposalStageRuleItem $record): string => (int) ($record->requirements_count ?? 0) > 0 ? 'info' : 'success')
                    ->icon(static fn (ThesisProposalStageRuleItem $record): Heroicon => (int) ($record->requirements_count ?? 0) > 0
                        ? Heroicon::OutlinedPencilSquare
                        : Heroicon::OutlinedPlus)
                    ->iconPosition(static fn (ThesisProposalStageRuleItem $record): IconPosition => (int) ($record->requirements_count ?? 0) > 0
                        ? IconPosition::After
                        : IconPosition::Before)
                    ->action($this->makeManageRequirementsAction())
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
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
                    ->modalHeading(__('academic.thesis_proposals.stage_rules.stages.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.stage_rules.stages.modals.delete_description'))
                    ->using(static function (ThesisProposalStageRuleItem $record): bool {
                        app(ThesisProposalGradingAndRulesService::class)->deleteRuleStage($record);

                        return true;
                    })
                    ->successNotificationTitle(__('academic.thesis_proposals.stage_rules.stages.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.stage_rules.stages.empty_table'));
    }

    /**
     * Build the native Filament 5 "Tambah Syarat - {Nama Tahapan}" modal action
     * powered by Repeater + conditional physical_quantity for "Tanpa Upload".
     */
    protected function makeManageRequirementsAction(): Action
    {
        return Action::make('manageRequirements')
            ->label(__('academic.thesis_proposals.stage_rules.stages.add_requirements_btn'))
            ->modalWidth('5xl')
            ->modalHeading(static fn (ThesisProposalStageRuleItem $record): string => __(
                'academic.thesis_proposals.stage_rules.requirements_modal.heading',
                ['stage' => (string) ($record->stage?->name ?? '-')],
            ))
            ->modalSubmitActionLabel(__('academic.thesis_proposals.stage_rules.requirements_modal.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.thesis_proposals.stage_rules.stages.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('info'))
            ->disabled(fn (): bool => ! $this->canManage())
            ->fillForm(static function (ThesisProposalStageRuleItem $record): array {
                $existing = $record->requirements()->get();

                if ($existing->isEmpty()) {
                    return [
                        'requirements' => [
                            [
                                'name' => '',
                                'description' => '',
                                'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
                                'physical_quantity' => null,
                                'is_active' => 1,
                            ],
                        ],
                    ];
                }

                return [
                    'requirements' => $existing
                        ->map(static fn (ThesisProposalStageRuleRequirement $req): array => [
                            'name' => (string) $req->name,
                            'description' => (string) ($req->description ?? ''),
                            'requirement_type' => (string) $req->requirement_type,
                            'physical_quantity' => $req->requirement_type === ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD
                                ? $req->physical_quantity
                                : null,
                            'is_active' => $req->is_active ? 1 : 0,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->schema([
                Callout::make(__('academic.thesis_proposals.stage_rules.requirements_modal.info_heading'))
                    ->info()
                    ->description(__('academic.thesis_proposals.stage_rules.requirements_modal.info_body')),

                Repeater::make('requirements')
                    ->hiddenLabel()
                    ->addActionLabel(__('academic.thesis_proposals.stage_rules.stages.actions.add_row'))
                    ->reorderable(false)
                    ->defaultItems(1)
                    ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                    ->columns(['default' => 1, 'lg' => 12])
                    ->schema([
                        TextInput::make('name')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.name'))
                            ->placeholder(__('academic.thesis_proposals.stage_rules.requirements_modal.placeholders.name'))
                            ->datalist(static fn (): array => app(ThesisProposalGradingAndRulesService::class)->requirementPresetOptions())
                            ->maxLength(255)
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 4]),

                        TextInput::make('description')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.description'))
                            ->placeholder(__('academic.thesis_proposals.stage_rules.requirements_modal.placeholders.description'))
                            ->maxLength(255)
                            ->nullable()
                            ->columnSpan(['default' => 1, 'lg' => 3]),

                        Select::make('requirement_type')
                            ->label(__('academic.thesis_proposals.stage_rules.requirements_modal.fields.requirement_type'))
                            ->options(static fn (): array => ThesisProposalGradingAndRulesService::requirementTypeOptions())
                            ->default(ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE)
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
            ])
            ->action(function (array $data, ThesisProposalStageRuleItem $record): void {
                abort_unless($this->canManage(), 403);

                $rows = is_array($data['requirements'] ?? null) ? $data['requirements'] : [];
                app(ThesisProposalGradingAndRulesService::class)->saveStageRequirements($record, $rows);

                $this->loadStagesFormFromDatabase();
                $this->resetTable();

                Notification::make()
                    ->success()
                    ->title(__('academic.thesis_proposals.stage_rules.requirements_modal.notifications.saved'))
                    ->send();
            });
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible().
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
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing)
                ->action('startEditing'),

            Action::make('save')
                ->label(__('academic.thesis_proposals.stage_rules.stages.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action('saveStages'),

            Action::make('cancel')
                ->label(__('academic.thesis_proposals.stage_rules.stages.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),
        ];
    }

    /**
     * Populate $stagesForm from persisted thesis_proposal_stage_rule_items.
     */
    protected function loadStagesFormFromDatabase(): void
    {
        /** @var ThesisProposalStageRule $rule */
        $rule = $this->record;

        $items = $rule->items()
            ->withCount('requirements')
            ->get();

        $rows = $items
            ->map(static fn (ThesisProposalStageRuleItem $item): array => [
                'id' => (int) $item->getKey(),
                'thesis_proposal_stage_id' => (int) $item->thesis_proposal_stage_id,
                'stage_type' => (string) $item->stage_type,
                'requirements_count' => (int) ($item->requirements_count ?? 0),
            ])
            ->values()
            ->all();

        $this->stagesForm->fill([
            'stages' => $rows,
        ]);
    }
}
