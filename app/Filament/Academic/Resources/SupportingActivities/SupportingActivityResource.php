<?php

namespace App\Filament\Academic\Resources\SupportingActivities;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\SupportingActivities\Pages\CreateSupportingActivity;
use App\Filament\Academic\Resources\SupportingActivities\Pages\CreateSupportingActivityLog;
use App\Filament\Academic\Resources\SupportingActivities\Pages\EditSupportingActivity;
use App\Filament\Academic\Resources\SupportingActivities\Pages\EditSupportingActivityLog;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ListSupportingActivities;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ManageSupportingActivityLogs;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ManageSupportingActivityParticipants;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ManageSupportingActivitySupervisors;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ViewSupportingActivity;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ViewSupportingActivityLog;
use App\Models\Academic\SupportingActivity;
use App\Models\User;
use App\Services\Academic\SupportingActivityService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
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
use Illuminate\Support\HtmlString;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Kegiatan Pendukung
 * (direct top-level item under Perkuliahan sorted right after Data Yudisium, slug: list-kkn).
 *
 * Record Sub-Navigation (SubNavigationPosition::Start):
 * 1. Data Kegiatan (ViewSupportingActivity / EditSupportingActivity)
 * 2. Peserta (ManageSupportingActivityParticipants)
 * 3. Pembimbing (ManageSupportingActivitySupervisors)
 * 4. Rincian Kegiatan (ManageSupportingActivityLogs / Create / View / Edit)
 */
class SupportingActivityResource extends Resource
{
    protected static ?string $model = SupportingActivity::class;

    protected static ?string $slug = 'list-kkn';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 7;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('supporting_activity.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('supporting_activity.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('supporting_activity.plural_label');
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
     * Data Kegiatan -> Peserta -> Pembimbing -> Rincian Kegiatan.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewSupportingActivity::class,
            ManageSupportingActivityParticipants::class,
            ManageSupportingActivitySupervisors::class,
            ManageSupportingActivityLogs::class,
        ]);

        if ($page instanceof EditSupportingActivity && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        if (
            ($page instanceof CreateSupportingActivityLog
                || $page instanceof ViewSupportingActivityLog
                || $page instanceof EditSupportingActivityLog)
            && isset($items[3])
        ) {
            $items[3]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    /**
     * @return Builder<SupportingActivity>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'academicPeriod',
                'studyPrograms',
                'supervisors',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('supporting_activity.search_placeholder'))
            ->recordActionsColumnLabel(__('supporting_activity.columns.actions'))
            ->columns([
                TextColumn::make('activity_type_code')
                    ->label(__('supporting_activity.columns.type'))
                    ->formatStateUsing(static fn (?string $state): string => SupportingActivityService::activityTypeLabel($state))
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->wrap(),

                TextColumn::make('name')
                    ->label(__('supporting_activity.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->description(static fn (SupportingActivity $record): ?string => filled($record->group_name)
                        ? (string) $record->group_name
                        : (filled($record->name_en) ? (string) $record->name_en : null))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->where(static function (Builder $inner) use ($like): void {
                                $inner->where('name', 'like', $like)
                                    ->orWhere('name_en', 'like', $like)
                                    ->orWhere('group_name', 'like', $like)
                                    ->orWhere('institution_name', 'like', $like)
                                    ->orWhere('sk_number', 'like', $like);
                            });
                        },
                    )
                    ->sortable()
                    ->wrap(),

                TextColumn::make('study_programs_display')
                    ->label(__('supporting_activity.columns.study_program'))
                    ->state(static fn (SupportingActivity $record): string => app(SupportingActivityService::class)
                        ->formatStudyProgramsDisplay($record))
                    ->wrap(),

                TextColumn::make('institution_name')
                    ->label(__('supporting_activity.columns.institution'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('supervisors_display')
                    ->label(__('supporting_activity.columns.supervisors'))
                    ->state(static fn (SupportingActivity $record): HtmlString => app(SupportingActivityService::class)
                        ->formatSupervisorsColumnHtml($record))
                    ->html()
                    ->wrap(),

                TextColumn::make('start_date')
                    ->label(__('supporting_activity.columns.start_date'))
                    ->formatStateUsing(static fn (SupportingActivity $record): string => app(SupportingActivityService::class)
                        ->formatDateDisplay($record->start_date))
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('end_date')
                    ->label(__('supporting_activity.columns.end_date'))
                    ->formatStateUsing(static fn (SupportingActivity $record): string => app(SupportingActivityService::class)
                        ->formatDateDisplay($record->end_date))
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('supporting_activity.filters.period'))
                    ->placeholder(__('supporting_activity.filters.all_periods'))
                    ->options(static fn (): array => app(SupportingActivityService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(SupportingActivityService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit')
                    ->label(__('supporting_activity.filters.unit'))
                    ->options(static fn (): array => app(SupportingActivityService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(SupportingActivityService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim((string) $data['value'])
                            : app(SupportingActivityService::class)->resolveDefaultUnitKey();

                        return app(SupportingActivityService::class)->applyUnitScopeConstraint($query, $unitKey);
                    }),

                SelectFilter::make('activity_type_code')
                    ->label(__('supporting_activity.filters.activity_type'))
                    ->placeholder(__('supporting_activity.filters.all_types'))
                    ->options(static fn (): array => SupportingActivityService::activityTypeOptions())
                    ->native(false),

                SelectFilter::make('student_id')
                    ->label(__('supporting_activity.filters.student'))
                    ->placeholder(__('supporting_activity.filters.student_placeholder'))
                    ->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(SupportingActivityService::class)
                        ->searchStudentOptions($search, 40))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(SupportingActivityService::class)
                        ->getStudentOptionLabel($value))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $studentId = $data['value'] ?? null;

                        if (! is_numeric($studentId) || (int) $studentId <= 0) {
                            return $query;
                        }

                        return $query->whereHas('participants', static fn (Builder $p): Builder => $p
                            ->where('student_id', (int) $studentId));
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
                    ->tooltip(__('supporting_activity.actions.detail'))
                    ->url(static fn (SupportingActivity $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('supporting_activity.actions.delete'))
                    ->visible(static fn (SupportingActivity $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('supporting_activity.modals.delete_heading'))
                    ->modalDescription(__('supporting_activity.modals.delete_description'))
                    ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                    ->action(static function (SupportingActivity $record): void {
                        app(SupportingActivityService::class)->deleteActivity($record);

                        Notification::make()
                            ->success()
                            ->title(__('supporting_activity.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('supporting_activity.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedTrash)
                        ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                        ->visible(static fn (): bool => self::canManage())
                        ->action(static function (Collection $records): void {
                            $service = app(SupportingActivityService::class);
                            foreach ($records as $record) {
                                if ($record instanceof SupportingActivity) {
                                    $service->deleteActivity($record);
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title(__('supporting_activity.notifications.deleted'))
                                ->send();
                        }),
                ]),
            ])
            ->emptyStateHeading(__('supporting_activity.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupportingActivities::route('/'),
            'create' => CreateSupportingActivity::route('/tambah'),
            'view' => ViewSupportingActivity::route('/{record}'),
            'edit' => EditSupportingActivity::route('/{record}/edit'),
            'participants' => ManageSupportingActivityParticipants::route('/{record}/peserta'),
            'supervisors' => ManageSupportingActivitySupervisors::route('/{record}/pembimbing'),
            'logs' => ManageSupportingActivityLogs::route('/{record}/rincian-kegiatan'),
            'create-log' => CreateSupportingActivityLog::route('/{record}/rincian-kegiatan/tambah'),
            'view-log' => ViewSupportingActivityLog::route('/{record}/rincian-kegiatan/{log}'),
            'edit-log' => EditSupportingActivityLog::route('/{record}/rincian-kegiatan/{log}/edit'),
        ];
    }
}
