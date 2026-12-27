<?php

namespace App\Filament\Academic\Resources\YudisiumPeriodRequirements;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\CreateYudisiumPeriodRequirement;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\EditYudisiumPeriodRequirement;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\ListYudisiumPeriodRequirements;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\ViewYudisiumPeriodRequirement;
use App\Filament\Academic\Resources\YudisiumRequirements\YudisiumRequirementResource;
use App\Models\Academic\YudisiumPeriodRequirement;
use App\Models\User;
use App\Services\Academic\YudisiumRequirementService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;

/**
 * 7th submenu under SIM Akademik Perkuliahan > Data Yudisium:
 * Syarat Yudisium Per Prodi (slug: list-syaratperiodeyudisium, sort: 7).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster)
 * and native Filament 5 Table Repeater (Repeater::make('items')->table([...])).
 */
class YudisiumPeriodRequirementResource extends Resource
{
    protected static ?string $model = YudisiumPeriodRequirement::class;

    protected static ?string $slug = 'list-syaratperiodeyudisium';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_yudisium';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.period_requirements.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.period_requirements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.period_requirements.plural_label');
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

    /**
     * @return Builder<YudisiumPeriodRequirement>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['academicPeriod', 'items.requirement']);
    }

    public static function form(Schema $schema): Schema
    {
        $requirementsUrl = YudisiumRequirementResource::getUrl('index', panel: 'academic');
        $calloutDescription = new HtmlString(
            '<ul style="margin: 0; padding-left: 1.25rem; list-style-type: disc; display: grid; gap: 0.25rem; font-size: 0.875rem;">'
            .'<li>'.e(__('yudisium.period_requirements.callout.bullet_1')).'</li>'
            .'<li>'.e(__('yudisium.period_requirements.callout.bullet_2_prefix')).' '
            .'<a href="'.e($requirementsUrl).'" class="fi-link" style="text-decoration: underline; font-weight: 600;">'
            .e(__('yudisium.period_requirements.callout.bullet_2_link'))
            .'</a></li>'
            .'</ul>',
        );

        return $schema
            ->columns(1)
            ->components([
                Callout::make()
                    ->info()
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->description($calloutDescription),

                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('ref_academic_period_id')
                            ->label(__('yudisium.period_requirements.fields.academic_period'))
                            ->placeholder(__('yudisium.period_requirements.placeholders.select_period'))
                            ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                            ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultAcademicPeriodId())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        Select::make('unit_key')
                            ->label(__('yudisium.period_requirements.fields.unit'))
                            ->placeholder(__('yudisium.period_requirements.placeholders.select_unit'))
                            ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                            ->default(static fn (): string => app(YudisiumRequirementService::class)->resolveDefaultUnitKey())
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->unique(
                                table: YudisiumPeriodRequirement::class,
                                column: 'unit_key',
                                ignoreRecord: true,
                                modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('ref_academic_period_id', (int) ($get('ref_academic_period_id') ?? 0)),
                            )
                            ->validationMessages([
                                'unique' => __('yudisium.period_requirements.validation.period_unit_unique'),
                            ]),
                    ]),

                Section::make(__('yudisium.period_requirements.sections.items_heading'))
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make(__('yudisium.period_requirements.columns.requirement_name'))
                                    ->markAsRequired(),
                                TableColumn::make(__('yudisium.period_requirements.columns.description')),
                                TableColumn::make(__('yudisium.period_requirements.columns.upload'))
                                    ->width('7rem')
                                    ->alignment(Alignment::Center),
                                TableColumn::make(__('yudisium.period_requirements.columns.is_required'))
                                    ->width('8.5rem')
                                    ->alignment(Alignment::Center),
                            ])
                            ->reorderable(false)
                            ->addActionLabel(__('yudisium.period_requirements.actions.add_requirement'))
                            ->defaultItems(1)
                            ->live()
                            ->deleteAction(static fn (Action $action): Action => $action
                                ->button()
                                ->hiddenLabel()
                                ->size('sm')
                                ->color('danger')
                                ->icon('heroicon-m-trash')
                                ->tooltip(__('yudisium.actions.delete')))
                            ->schema([
                                Select::make('yudisium_requirement_id')
                                    ->hiddenLabel()
                                    ->placeholder(__('yudisium.period_requirements.placeholders.select_requirement'))
                                    ->options(static fn (): array => app(YudisiumRequirementService::class)->getActiveRequirementOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->live()
                                    ->required(),

                                TextEntry::make('requirement_description')
                                    ->hiddenLabel()
                                    ->state(static function (Get $get): string {
                                        $reqId = $get('yudisium_requirement_id');
                                        if (! is_numeric($reqId) || (int) $reqId <= 0) {
                                            return '-';
                                        }

                                        $descriptions = app(YudisiumRequirementService::class)->getRequirementDescriptionsMap();

                                        return $descriptions[(int) $reqId] ?? '-';
                                    }),

                                Checkbox::make('requires_upload')
                                    ->hiddenLabel()
                                    ->default(true),

                                Checkbox::make('is_required')
                                    ->hiddenLabel()
                                    ->default(true),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->searchPlaceholder(__('yudisium.period_requirements.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.period_requirements.columns.actions'))
            ->columns([
                TextColumn::make('unit_label')
                    ->label(__('yudisium.period_requirements.columns.study_program'))
                    ->weight(FontWeight::Bold)
                    ->description(static function (YudisiumPeriodRequirement $record): ?string {
                        if (! app(YudisiumRequirementService::class)->isHierarchicalParentUnit((string) $record->unit_key)) {
                            return null;
                        }

                        return __('yudisium.period_requirements.inheritance_note', [
                            'unit' => (string) $record->unit_label,
                        ]);
                    })
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->where(static function (Builder $inner) use ($like): void {
                            $inner->where('unit_label', 'like', $like)
                                ->orWhereHas('items.requirement', static fn (Builder $req): Builder => $req
                                    ->where('name', 'like', $like)
                                    ->orWhere('description', 'like', $like));
                        });
                    })
                    ->wrap(),

                TextColumn::make('requirements_preview')
                    ->label(__('yudisium.period_requirements.columns.requirements'))
                    ->html()
                    ->state(static function (YudisiumPeriodRequirement $record): HtmlString {
                        $summary = app(YudisiumRequirementService::class)->formatPreviewItems($record, 5);
                        if ($summary['preview'] === []) {
                            return new HtmlString('<span style="opacity: 0.65;">-</span>');
                        }

                        $lines = array_map(
                            static fn (string $line): string => '<div>'.e($line).'</div>',
                            $summary['preview'],
                        );

                        $seeAllLabel = e(__('yudisium.period_requirements.actions.see_all'));

                        return new HtmlString(
                            '<div style="display: flex; flex-direction: column; gap: 0.2rem; text-align: left;">'
                            .implode('', $lines)
                            .'<div style="margin-top: 0.35rem;">'
                            .'<span class="fi-link" style="font-weight: 600; text-decoration: underline; font-size: 0.8125rem;">'
                            .$seeAllLabel
                            .'</span>'
                            .'</div>'
                            .'</div>',
                        );
                    })
                    ->action(
                        Action::make('viewAllRequirements')
                            ->modalHeading(static fn (YudisiumPeriodRequirement $record): string => __(
                                'yudisium.period_requirements.modals.detail_heading',
                                ['unit' => (string) $record->unit_label],
                            ))
                            ->modalWidth('4xl')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel(__('yudisium.actions.close'))
                            ->extraModalFooterActions(static fn (YudisiumPeriodRequirement $record): array => [
                                Action::make('editFromModal')
                                    ->label(__('yudisium.period_requirements.actions.edit_requirements'))
                                    ->color('warning')
                                    ->icon(Heroicon::OutlinedPencilSquare)
                                    ->visible(static fn (): bool => self::canEdit($record))
                                    ->url(static fn (): string => self::getUrl('edit', ['record' => $record], panel: 'academic')),
                            ])
                            ->modalContent(static fn (YudisiumPeriodRequirement $record): View => view(
                                'filament.academic.components.yudisium-period-requirements-modal',
                                [
                                    'detail' => app(YudisiumRequirementService::class)->buildPeriodRequirementViewData($record),
                                ],
                            )),
                    )
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('yudisium.period_requirements.filters.academic_period'))
                    ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit_key')
                    ->label(__('yudisium.period_requirements.filters.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumRequirementService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim((string) $data['value'])
                            : app(YudisiumRequirementService::class)->resolveDefaultUnitKey();

                        $keys = app(YudisiumRequirementService::class)->resolveFilterUnitKeys($unitKey);
                        if ($keys === []) {
                            return $query;
                        }

                        return $query->whereIn('unit_key', $keys);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('yudisium.actions.detail'))
                    ->url(static fn (YudisiumPeriodRequirement $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('yudisium.actions.delete'))
                    ->visible(static fn (YudisiumPeriodRequirement $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('yudisium.period_requirements.modals.delete_heading'))
                    ->modalDescription(__('yudisium.period_requirements.modals.delete_description'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->successNotificationTitle(__('yudisium.period_requirements.notifications.deleted')),
            ])
            ->emptyStateHeading(__('yudisium.period_requirements.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumPeriodRequirements::route('/'),
            'create' => CreateYudisiumPeriodRequirement::route('/tambah'),
            'view' => ViewYudisiumPeriodRequirement::route('/{record}'),
            'edit' => EditYudisiumPeriodRequirement::route('/{record}/edit'),
        ];
    }
}
