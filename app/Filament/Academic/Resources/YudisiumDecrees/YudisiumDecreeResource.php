<?php

namespace App\Filament\Academic\Resources\YudisiumDecrees;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\CreateYudisiumDecree;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\EditYudisiumDecree;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\ListYudisiumDecrees;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\ViewYudisiumDecree;
use App\Models\Academic\YudisiumDecree;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Data Yudisium > Penetapan Yudisium (slug: list-penetapanyudisium).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 */
class YudisiumDecreeResource extends Resource
{
    protected static ?string $model = YudisiumDecree::class;

    protected static ?string $slug = 'list-penetapanyudisium';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 3;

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
        return __('yudisium.decree.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.decree.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.decree.plural_label');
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
     * @return Builder<YudisiumDecree>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'yudisiumPeriod.academicPeriod',
                'academicPeriod',
                'finalizedByUser',
                'createdByUser',
            ])
            ->withCount('participants');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('yudisium.decree.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.decree.columns.actions'))
            ->columns([
                TextColumn::make('decree_number')
                    ->label(__('yudisium.decree.columns.decree_number'))
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('yudisium_period_label')
                    ->label(__('yudisium.decree.columns.yudisium_period'))
                    ->state(static fn (YudisiumDecree $record): string => (string) (
                        $record->yudisiumPeriod?->name
                        ?: ($record->academicPeriod?->name ?? '-')
                    ))
                    ->description(static fn (YudisiumDecree $record): ?string => $record->yudisiumPeriod !== null
                        ? ($record->academicPeriod?->name ?? $record->yudisiumPeriod->academicPeriod?->name)
                        : null)
                    ->wrap(),

                TextColumn::make('decree_date')
                    ->label(__('yudisium.decree.columns.decree_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->sortable(),

                TextColumn::make('ceremony_date')
                    ->label(__('yudisium.decree.columns.ceremony_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('yudisium.decree.columns.status'))
                    ->formatStateUsing(static fn (?string $state): string => YudisiumService::decreeStatusLabel($state))
                    ->badge()
                    ->color(static fn (?string $state): string => YudisiumService::decreeStatusColor($state))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('participants_count')
                    ->label(__('yudisium.decree.columns.participants_count'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('yudisium.decree.filters.academic_period'))
                    ->placeholder(__('yudisium.decree.filters.all_academic_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('yudisium_period_id')
                    ->label(__('yudisium.decree.filters.yudisium_period'))
                    ->placeholder(__('yudisium.decree.filters.all_yudisium_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('status')
                    ->label(__('yudisium.decree.filters.status'))
                    ->placeholder(__('yudisium.decree.filters.all_statuses'))
                    ->options(static fn (): array => YudisiumService::decreeStatusOptions())
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('yudisium.actions.detail')),

                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('yudisium.actions.edit'))
                    ->visible(static fn (YudisiumDecree $record): bool => self::canEdit($record)),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('yudisium.actions.delete'))
                    ->visible(static fn (YudisiumDecree $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->modalHeading(__('yudisium.decree.modals.delete.heading'))
                    ->modalDescription(__('yudisium.decree.modals.delete.description'))
                    ->using(static function (YudisiumDecree $record): bool {
                        app(YudisiumService::class)->deleteDecree($record);

                        return true;
                    })
                    ->successNotificationTitle(__('yudisium.decree.notifications.deleted')),
            ])
            ->emptyStateHeading(__('yudisium.decree.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumDecrees::route('/'),
            'create' => CreateYudisiumDecree::route('/tambah'),
            'view' => ViewYudisiumDecree::route('/{record}'),
            'edit' => EditYudisiumDecree::route('/{record}/edit'),
        ];
    }
}
