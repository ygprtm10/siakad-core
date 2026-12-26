<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\CreateFinalThesisStageRule;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\EditFinalThesisStageRule;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ListFinalThesisStageRules;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ManageFinalThesisStageRuleRequirements;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ViewFinalThesisStageRule;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ViewFinalThesisStageRuleCompositions;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\User;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\FinalThesisService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Aturan Tahap dan Syarat Ujian TA
 * (slug: ms-syaratskripsi, heading: Pengaturan Tahap dan Syarat Ujian).
 *
 * Record sub-navigation (SubNavigationPosition::Start) exposes all 3 items:
 * 1. Detail Tahap (ViewFinalThesisStageRule / EditFinalThesisStageRule)
 * 2. Syarat Tahapan (ManageFinalThesisStageRuleRequirements)
 * 3. Komposisi Nilai Tugas Akhir (ViewFinalThesisStageRuleCompositions — View & Ubah Data Edit mode)
 */
class FinalThesisStageRuleResource extends Resource
{
    protected static ?string $model = FinalThesisStageRule::class;

    protected static ?string $slug = 'ms-syaratskripsi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 3;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_rules.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.final_theses.stage_rules.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.final_theses.stage_rules.plural_label');
    }

    /**
     * Register left record sub-navigation in exact order:
     * 1. Detail Tahap
     * 2. Syarat Tahapan
     * 3. Komposisi Nilai Tugas Akhir
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewFinalThesisStageRule::class,
            ManageFinalThesisStageRuleRequirements::class,
            ViewFinalThesisStageRuleCompositions::class,
        ]);

        if ($page instanceof EditFinalThesisStageRule && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        if (method_exists($page, 'getRecord')) {
            $record = $page->getRecord();
            if ($record instanceof FinalThesisStageRule) {
                $badges = app(FinalThesisFinalGradeAndRulesService::class)->buildRuleSubnavBadges($record);

                if (isset($items[1]) && $badges['requirements_badge'] !== null) {
                    $items[1]->badge(
                        $badges['requirements_badge'],
                        color: $badges['requirements_badge_color'],
                    );
                }

                if (isset($items[2]) && $badges['compositions_badge'] !== null) {
                    $items[2]->badge(
                        $badges['compositions_badge'],
                        color: $badges['compositions_badge_color'],
                    );
                }
            }
        }

        return $items;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDeleteAny(): bool
    {
        return self::canManage();
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    /**
     * @return Builder<FinalThesisStageRule>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['effectivePeriod']);
    }

    /**
     * Native Filament 5 form for Create & Edit (Data Syarat Skripsi / Detail Tahap)
     * featuring 3-column header fields and native Filament 5 Table Repeater for Daftar Tahapan.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        Select::make('unit_key')
                            ->label(__('academic.final_theses.stage_rules.fields.unit'))
                            ->placeholder(__('academic.final_theses.stage_rules.placeholders.select_unit'))
                            ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->unique(
                                table: FinalThesisStageRule::class,
                                column: 'unit_key',
                                ignoreRecord: true,
                                modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('thesis_type', (string) ($get('thesis_type') ?? FinalThesis::TYPE_SKRIPSI))
                                    ->where('effective_period_id', (int) ($get('effective_period_id') ?? 0)),
                            )
                            ->validationMessages([
                                'unique' => __('academic.final_theses.stage_rules.validation.unit_type_period_unique'),
                            ]),

                        Select::make('effective_period_id')
                            ->label(__('academic.final_theses.stage_rules.fields.effective_period'))
                            ->placeholder(__('academic.final_theses.stage_rules.placeholders.select_period'))
                            ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        Select::make('thesis_type')
                            ->label(__('academic.final_theses.stage_rules.fields.thesis_type'))
                            ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                            ->default(FinalThesis::TYPE_SKRIPSI)
                            ->native(false)
                            ->live()
                            ->required(),
                    ]),

                Section::make(__('academic.final_theses.stage_rules.stages.section_heading'))
                    ->schema([
                        Repeater::make('stages')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make(__('academic.final_theses.stage_rules.stages.columns.stage_name'))
                                    ->markAsRequired(),
                                TableColumn::make(__('academic.final_theses.stage_rules.stages.columns.stage_type'))
                                    ->markAsRequired()
                                    ->width('12rem'),
                                TableColumn::make(__('academic.final_theses.stage_rules.stages.columns.weight'))
                                    ->width('8.5rem'),
                                TableColumn::make(__('academic.final_theses.stage_rules.stages.columns.requirements'))
                                    ->width('10rem'),
                                TableColumn::make(__('academic.final_theses.stage_rules.stages.columns.composition_status'))
                                    ->width('10rem'),
                            ])
                            ->reorderable(true)
                            ->addActionLabel(__('academic.final_theses.stage_rules.stages.add_stage'))
                            ->helperText(__('academic.final_theses.stage_rules.stages.reorder_helper'))
                            ->defaultItems(0)
                            ->live()
                            ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                            ->schema([
                                Hidden::make('id'),
                                Hidden::make('requirements_count')->default(0),
                                Hidden::make('composition_configured')->default(false),

                                Select::make('final_thesis_stage_id')
                                    ->hiddenLabel()
                                    ->placeholder(__('academic.final_theses.stage_rules.placeholders.select_stage'))
                                    ->options(static fn (): array => app(FinalThesisFinalGradeAndRulesService::class)->getStageOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->required(),

                                Select::make('stage_type')
                                    ->hiddenLabel()
                                    ->options(static fn (): array => FinalThesisFinalGradeAndRulesService::stageTypeOptions())
                                    ->default(FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM)
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                        if ((string) $state !== FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM) {
                                            $set('weight', null);
                                        }
                                    })
                                    ->required(),

                                TextInput::make('weight')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step(0.01)
                                    ->suffix('%')
                                    ->placeholder('-')
                                    ->live(onBlur: true)
                                    ->disabled(static fn (Get $get): bool => (string) ($get('stage_type') ?? '') !== FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM)
                                    ->dehydrateStateUsing(static fn (mixed $state, Get $get): ?float => (
                                        (string) ($get('stage_type') ?? '') === FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM
                                        && is_numeric($state)
                                    ) ? round((float) $state, 2) : null),

                                TextEntry::make('requirements_summary')
                                    ->hiddenLabel()
                                    ->state(static function (Get $get): string {
                                        $count = (int) ($get('requirements_count') ?? 0);

                                        return $count > 0
                                            ? __('academic.final_theses.stage_rules.stages.requirements_count_text', ['count' => $count])
                                            : __('academic.final_theses.stage_rules.stages.no_requirements_text');
                                    }),

                                TextEntry::make('composition_status_summary')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->color(static function (Get $get): string {
                                        if ((string) ($get('stage_type') ?? '') !== FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM) {
                                            return 'gray';
                                        }

                                        return (bool) ($get('composition_configured') ?? false) ? 'success' : 'warning';
                                    })
                                    ->state(static function (Get $get): string {
                                        if ((string) ($get('stage_type') ?? '') !== FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM) {
                                            return __('academic.final_theses.stage_rules.composition_statuses.not_needed');
                                        }

                                        return (bool) ($get('composition_configured') ?? false)
                                            ? __('academic.final_theses.stage_rules.composition_statuses.complete')
                                            : __('academic.final_theses.stage_rules.composition_statuses.unfilled');
                                    }),
                            ]),

                        TextEntry::make('total_weight_live')
                            ->label(__('academic.final_theses.stage_rules.stages.total_weight'))
                            ->inlineLabel()
                            ->badge()
                            ->color(static fn (Get $get): string => abs(self::computeLiveTotalWeight($get('stages')) - 100.0) <= 0.01 ? 'success' : 'danger')
                            ->state(static fn (Get $get): string => app(FinalThesisFinalGradeAndRulesService::class)
                                ->formatCompactPercent(self::computeLiveTotalWeight($get('stages')))),
                    ]),
            ]);
    }

    /**
     * Compute live total weight across with_exam stages in the Table Repeater.
     */
    public static function computeLiveTotalWeight(mixed $stages): float
    {
        if (! is_array($stages)) {
            return 0.0;
        }

        $sum = 0.0;

        foreach ($stages as $row) {
            if (! is_array($row)) {
                continue;
            }

            if ((string) ($row['stage_type'] ?? '') !== FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM) {
                continue;
            }

            $raw = $row['weight'] ?? null;
            if ($raw !== null && is_numeric(str_replace(',', '.', (string) $raw))) {
                $sum += (float) str_replace(',', '.', (string) $raw);
            }
        }

        return round($sum, 2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->searchPlaceholder(__('academic.final_theses.stage_rules.search_placeholder'))
            ->recordActionsColumnLabel(__('academic.final_theses.stage_rules.columns.actions'))
            ->columns([
                TextColumn::make('unit_label')
                    ->label(__('academic.final_theses.stage_rules.columns.unit'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('thesis_type')
                    ->label(__('academic.final_theses.stage_rules.columns.thesis_type'))
                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalService::thesisTypeLabel(is_string($state) ? $state : null))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('effectivePeriod.name')
                    ->label(__('academic.final_theses.stage_rules.columns.effective_period'))
                    ->placeholder('-')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('stage_count')
                    ->label(__('academic.final_theses.stage_rules.columns.description'))
                    ->formatStateUsing(static fn (FinalThesisStageRule $record): string => __(
                        'academic.final_theses.stage_rules.stage_count_description',
                        ['count' => (int) $record->stage_count],
                    ))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('unit_key')
                    ->label(__('academic.final_theses.stage_rules.filters.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(FinalThesisService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim($data['value'])
                            : app(FinalThesisService::class)->resolveDefaultUnitKey();

                        $keys = app(FinalThesisFinalGradeAndRulesService::class)->resolveRuleUnitKeys($unitKey);

                        if ($keys === []) {
                            return $query;
                        }

                        return $query->whereIn('unit_key', $keys);
                    }),

                SelectFilter::make('thesis_type')
                    ->label(__('academic.final_theses.stage_rules.filters.thesis_type'))
                    ->placeholder(__('academic.final_theses.stage_rules.filters.all_thesis_types'))
                    ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                    ->native(false),

                SelectFilter::make('effective_period_id')
                    ->label(__('academic.final_theses.stage_rules.filters.effective_period'))
                    ->placeholder(__('academic.final_theses.stage_rules.filters.all_periods'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.final_theses.stage_rules.actions.detail'))
                    ->tooltip(__('academic.final_theses.stage_rules.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (FinalThesisStageRule $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.final_theses.stage_rules.actions.delete'))
                    ->tooltip(__('academic.final_theses.stage_rules.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(static fn (FinalThesisStageRule $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->modalHeading(__('academic.final_theses.stage_rules.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.stage_rules.modals.delete_description'))
                    ->successNotificationTitle(__('academic.final_theses.stage_rules.notifications.deleted')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.final_theses.stage_rules.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(static fn (): bool => self::canDeleteAny()),
                ]),
            ])
            ->emptyStateHeading(__('academic.final_theses.stage_rules.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinalThesisStageRules::route('/'),
            'create' => CreateFinalThesisStageRule::route('/tambah'),
            'view' => ViewFinalThesisStageRule::route('/{record}'),
            'edit' => EditFinalThesisStageRule::route('/{record}/edit'),
            'requirements' => ManageFinalThesisStageRuleRequirements::route('/{record}/syarat-tahapan'),
            'compositions' => ViewFinalThesisStageRuleCompositions::route('/{record}/komposisi-nilai'),
        ];
    }
}
