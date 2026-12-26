<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Record Sub-Navigation Detail Page inside FinalThesisStageRuleResource:
 * Detail Tahap (/academic/ms-syaratskripsi/{record}).
 *
 * Displays read-only 3-column rule strip, danger callout when total weight != 100%,
 * neutral fi-ta-* stage list table with clickable "+ Tambahkan" / "Terdapat N Syarat"
 * trigger opening the native Filament 5 "Tambah Syarat - {Nama Tahapan}" modal
 * supporting all 4 Tipe Syarat (Tanpa Upload, Bimbingan, Upload File, Link).
 */
class ViewFinalThesisStageRule extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected string $view = 'filament.academic.pages.final-thesis-stage-rules.view-final-thesis-stage-rule';

    /**
     * Logic-free ViewModel payload for Detail Tahap Blade template.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_rules.subnav.detail_stage');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_rules.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.stage_rules.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.stage_rules.subnav.detail_stage');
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
        $this->refreshDetailViewData();
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesisStageRule
            && FinalThesisStageRuleResource::canEdit($this->record);
    }

    /**
     * Reload logic-free Blade ViewModel from database.
     */
    public function refreshDetailViewData(): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;
        $this->record = $rule->fresh(['effectivePeriod']) ?? $rule;

        $this->detailViewData = app(FinalThesisFinalGradeAndRulesService::class)
            ->buildRuleDetailViewData($this->record);
    }

    /**
     * Resolve an owned FinalThesisStageRuleItem from action arguments safely.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function resolveStageRuleItem(array $arguments): ?FinalThesisStageRuleItem
    {
        $itemId = is_numeric($arguments['itemId'] ?? null) ? (int) $arguments['itemId'] : 0;

        if ($itemId <= 0 || ! $this->record instanceof FinalThesisStageRule) {
            return null;
        }

        return FinalThesisStageRuleItem::query()
            ->where('final_thesis_stage_rule_id', (int) $this->record->getKey())
            ->with(['stage', 'requirements'])
            ->find($itemId);
    }

    /**
     * Native Filament 5 modal action "Tambah Syarat - {Nama Tahapan}" supporting all 4 Tipe Syarat:
     * - Tanpa Upload (Jumlah enabled & required)
     * - Bimbingan (Jumlah enabled & required)
     * - Upload File (Jumlah disabled & cleared)
     * - Link (Jumlah disabled & cleared)
     */
    public function manageRequirementsAction(): Action
    {
        return Action::make('manageRequirements')
            ->label(__('academic.final_theses.stage_rules.stages.add_requirements_btn'))
            ->modalWidth('5xl')
            ->modalHeading(function (array $arguments): string {
                $item = $this->resolveStageRuleItem($arguments);

                return __('academic.final_theses.stage_rules.requirements_modal.heading', [
                    'stage' => (string) ($item?->stage?->name ?? '-'),
                ]);
            })
            ->modalSubmitActionLabel(__('academic.final_theses.stage_rules.requirements_modal.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.final_theses.stage_rules.requirements_modal.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('gray'))
            ->disabled(fn (): bool => ! $this->canManage())
            ->fillForm(function (array $arguments): array {
                $item = $this->resolveStageRuleItem($arguments);
                if (! $item instanceof FinalThesisStageRuleItem || $item->requirements->isEmpty()) {
                    return [
                        'requirements' => [
                            [
                                'name' => '',
                                'description' => '',
                                'requirement_type' => FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
                                'required_quantity' => 1,
                                'is_active' => 1,
                            ],
                        ],
                    ];
                }

                return [
                    'requirements' => $item->requirements
                        ->map(static fn (FinalThesisStageRuleRequirement $req): array => [
                            'name' => (string) $req->name,
                            'description' => (string) ($req->description ?? ''),
                            'requirement_type' => (string) $req->requirement_type,
                            'required_quantity' => FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity((string) $req->requirement_type)
                                ? $req->required_quantity
                                : null,
                            'is_active' => $req->is_active ? 1 : 0,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->schema([
                Callout::make(__('academic.final_theses.stage_rules.requirements_modal.info_heading'))
                    ->info()
                    ->description(static fn (): HtmlString => new HtmlString(
                        '<ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.25rem; font-size: 0.875rem;">'
                        .'<li>'.e(__('academic.final_theses.stage_rules.requirements_modal.info_bullet_1')).'</li>'
                        .'<li>'.e(__('academic.final_theses.stage_rules.requirements_modal.info_bullet_2')).'</li>'
                        .'<li>'.e(__('academic.final_theses.stage_rules.requirements_modal.info_bullet_3')).'</li>'
                        .'</ul>',
                    )),

                Repeater::make('requirements')
                    ->hiddenLabel()
                    ->addActionLabel(__('academic.final_theses.stage_rules.requirements_modal.add_row'))
                    ->reorderable(false)
                    ->defaultItems(1)
                    ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                    ->columns(['default' => 1, 'lg' => 12])
                    ->schema([
                        TextInput::make('name')
                            ->label(__('academic.final_theses.stage_rules.requirements_modal.fields.name'))
                            ->placeholder(__('academic.final_theses.stage_rules.requirements_modal.placeholders.name'))
                            ->datalist(static fn (): array => app(FinalThesisFinalGradeAndRulesService::class)->requirementPresetOptions())
                            ->maxLength(255)
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 4]),

                        Textarea::make('description')
                            ->label(__('academic.final_theses.stage_rules.requirements_modal.fields.description'))
                            ->placeholder(__('academic.final_theses.stage_rules.requirements_modal.placeholders.description'))
                            ->rows(2)
                            ->maxLength(255)
                            ->nullable()
                            ->columnSpan(['default' => 1, 'lg' => 3]),

                        Select::make('requirement_type')
                            ->label(__('academic.final_theses.stage_rules.requirements_modal.fields.requirement_type'))
                            ->options(static fn (): array => FinalThesisFinalGradeAndRulesService::requirementTypeOptions())
                            ->default(FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD)
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                if (! FinalThesisFinalGradeAndRulesService::requirementTypeNeedsQuantity(is_string($state) ? $state : null)) {
                                    $set('required_quantity', null);
                                }
                            })
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 2]),

                        TextInput::make('required_quantity')
                            ->label(__('academic.final_theses.stage_rules.requirements_modal.fields.quantity'))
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
                            ) ? (int) $state : null)
                            ->columnSpan(['default' => 1, 'lg' => 1]),

                        Select::make('is_active')
                            ->label(__('academic.final_theses.stage_rules.requirements_modal.fields.status'))
                            ->options(static fn (): array => FinalThesisFinalGradeAndRulesService::requirementStatusOptions())
                            ->default(1)
                            ->native(false)
                            ->required()
                            ->columnSpan(['default' => 1, 'lg' => 2]),
                    ]),
            ])
            ->action(function (array $data, array $arguments): void {
                abort_unless($this->canManage(), 403);

                $item = $this->resolveStageRuleItem($arguments);
                abort_unless($item instanceof FinalThesisStageRuleItem, 404);

                $rows = is_array($data['requirements'] ?? null) ? $data['requirements'] : [];
                app(FinalThesisFinalGradeAndRulesService::class)->saveStageRuleRequirements($item, $rows);

                $this->refreshDetailViewData();

                Notification::make()
                    ->success()
                    ->title(__('academic.final_theses.stage_rules.requirements_modal.notifications.saved'))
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
                ->label(__('academic.final_theses.stage_rules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('index', panel: 'academic')),

            Action::make('create')
                ->label(__('academic.final_theses.stage_rules.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => FinalThesisStageRuleResource::canCreate())
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.final_theses.stage_rules.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => FinalThesisStageRuleResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),
        ];
    }
}
