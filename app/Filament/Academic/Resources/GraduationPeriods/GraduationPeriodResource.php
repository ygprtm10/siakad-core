<?php

namespace App\Filament\Academic\Resources\GraduationPeriods;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\CreateGraduationGroup;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\CreateGraduationPeriod;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\EditGraduationGroup;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\EditGraduationPeriod;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ListGraduationPeriods;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ManageGraduationGroups;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ManageGraduationYudisiumPeriods;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ViewGraduationGroup;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ViewGraduationPeriod;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\GraduationPeriod;
use App\Models\User;
use App\Services\Academic\GraduationPeriodService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * 1st submenu under SIM Akademik Perkuliahan > Data Wisuda:
 * Periode Wisuda (slug: list-wisuda, sort: 1).
 *
 * Record Sub-Navigation (SubNavigationPosition::Start):
 * 1. Detail Wisuda (ViewGraduationPeriod / EditGraduationPeriod)
 * 2. Periode Yudisium (ManageGraduationYudisiumPeriods)
 * 3. Kelompok Wisuda (ManageGraduationGroups)
 */
class GraduationPeriodResource extends Resource
{
    protected static ?string $model = GraduationPeriod::class;

    protected static ?string $slug = 'list-wisuda';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_wisuda';
    }

    public static function getNavigationLabel(): string
    {
        return __('graduation_period.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('graduation_period.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('graduation_period.plural_label');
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
     * Register left record sub-navigation strictly ordered:
     * Detail Wisuda -> Periode Yudisium -> Kelompok Wisuda.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewGraduationPeriod::class,
            ManageGraduationYudisiumPeriods::class,
            ManageGraduationGroups::class,
        ]);

        if ($page instanceof EditGraduationPeriod && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        if (
            (
                $page instanceof CreateGraduationGroup
                || $page instanceof ViewGraduationGroup
                || $page instanceof EditGraduationGroup
            )
            && isset($items[2])
        ) {
            $items[2]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    /**
     * @return Builder<GraduationPeriod>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['academicPeriod']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                TextInput::make('name')
                    ->label(__('graduation_period.fields.name'))
                    ->maxLength(150)
                    ->required(),

                Select::make('ref_academic_period_id')
                    ->label(__('graduation_period.fields.academic_period'))
                    ->options(static fn (): array => app(GraduationPeriodService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(GraduationPeriodService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('graduation_period.search_placeholder'))
            ->recordActionsColumnLabel(__('graduation_period.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('graduation_period.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('academicPeriod.name')
                    ->label(__('graduation_period.columns.academic_period'))
                    ->sortable()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('graduation_period.filters.academic_period'))
                    ->placeholder(__('graduation_period.filters.all_periods'))
                    ->options(static fn (): array => app(GraduationPeriodService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('graduation_period.actions.detail'))
                    ->url(static fn (GraduationPeriod $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('graduation_period.actions.delete'))
                    ->visible(static fn (GraduationPeriod $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('graduation_period.modals.delete_heading'))
                    ->modalDescription(__('graduation_period.modals.delete_description'))
                    ->modalCancelActionLabel(__('graduation_period.actions.cancel'))
                    ->action(static function (GraduationPeriod $record): void {
                        app(GraduationPeriodService::class)->deletePeriod($record);

                        Notification::make()
                            ->success()
                            ->title(__('graduation_period.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('graduation_period.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedTrash)
                        ->modalCancelActionLabel(__('graduation_period.actions.cancel'))
                        ->visible(static fn (): bool => self::canManage())
                        ->action(static function (Collection $records): void {
                            $service = app(GraduationPeriodService::class);

                            foreach ($records as $record) {
                                if ($record instanceof GraduationPeriod) {
                                    $service->deletePeriod($record);
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title(__('graduation_period.notifications.deleted'))
                                ->send();
                        }),
                ]),
            ])
            ->emptyStateHeading(__('graduation_period.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGraduationPeriods::route('/'),
            'create' => CreateGraduationPeriod::route('/tambah'),
            'view' => ViewGraduationPeriod::route('/{record}'),
            'edit' => EditGraduationPeriod::route('/{record}/edit'),
            'yudisium-periods' => ManageGraduationYudisiumPeriods::route('/{record}/periode-yudisium'),
            'groups' => ManageGraduationGroups::route('/{record}/kelompok-wisuda'),
            'create-group' => CreateGraduationGroup::route('/{record}/kelompok-wisuda/tambah'),
            'view-group' => ViewGraduationGroup::route('/{record}/kelompok-wisuda/{group}'),
            'edit-group' => EditGraduationGroup::route('/{record}/kelompok-wisuda/{group}/edit'),
        ];
    }
}
