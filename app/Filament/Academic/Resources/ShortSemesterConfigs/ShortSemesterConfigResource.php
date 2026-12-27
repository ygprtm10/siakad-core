<?php

namespace App\Filament\Academic\Resources\ShortSemesterConfigs;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ShortSemesterConfigs\Pages\EditShortSemesterConfig;
use App\Filament\Academic\Resources\ShortSemesterConfigs\Pages\ListShortSemesterConfigs;
use App\Filament\Academic\Resources\ShortSemesterConfigs\Pages\ViewShortSemesterConfig;
use App\Models\Academic\ShortSemesterConfig;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\ShortSemesterConfigService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group as TableGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * 1st submenu under SIM Akademik Perkuliahan > Semester Pendek:
 * Konfigurasi Semester Pendek (slug: list-settingsemesterpendek, sort: 1).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class ShortSemesterConfigResource extends Resource
{
    protected static ?string $model = StudyProgram::class;

    protected static ?string $slug = 'list-settingsemesterpendek';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.semester_pendek';
    }

    public static function getNavigationLabel(): string
    {
        return __('short_semester.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('short_semester.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('short_semester.plural_label');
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

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<StudyProgram>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutUnitScope()
            ->with([
                'faculty',
                'shortSemesterConfig.systemRules.lectureSystem',
            ]);
    }

    /**
     * @return Builder<StudyProgram>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutUnitScope()
            ->with([
                'faculty',
                'shortSemesterConfig.systemRules.lectureSystem',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->defaultGroup(
                TableGroup::make('faculty.name')
                    ->label(__('short_semester.columns.faculty'))
                    ->titlePrefixedWithLabel(false)
                    ->collapsible(),
            )
            ->searchPlaceholder(__('short_semester.search_placeholder'))
            ->recordActionsColumnLabel(__('short_semester.columns.actions'))
            ->columns([
                TextColumn::make('formatted_name')
                    ->label(__('short_semester.columns.unit'))
                    ->state(static fn (StudyProgram $record): string => $record->formatted_name)
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->where(static function (Builder $inner) use ($like): void {
                            $inner->where('ref_study_programs.name', 'like', $like)
                                ->orWhere('ref_study_programs.code', 'like', $like)
                                ->orWhere('ref_study_programs.degree_level', 'like', $like);
                        });
                    })
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('ref_study_programs.name', $direction))
                    ->wrap(),

                IconColumn::make('sp_is_open')
                    ->label(__('short_semester.columns.is_open'))
                    ->state(static fn (StudyProgram $record): bool => (bool) ($record->shortSemesterConfig?->is_open ?? false))
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('sp_course_scope')
                    ->label(__('short_semester.columns.course_scope'))
                    ->state(static fn (StudyProgram $record): string => ShortSemesterConfigService::courseScopeLabel(
                        $record->shortSemesterConfig?->course_scope,
                    ))
                    ->wrap(),

                TextColumn::make('sp_lecture_systems')
                    ->label(__('short_semester.columns.lecture_systems'))
                    ->state(static fn (StudyProgram $record): array => app(ShortSemesterConfigService::class)
                        ->formatEnabledSystemLabels($record->shortSemesterConfig))
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('sp_tariff')
                    ->label(__('short_semester.columns.tariff'))
                    ->state(static fn (StudyProgram $record): string => app(ShortSemesterConfigService::class)
                        ->formatTariffSummary($record->shortSemesterConfig))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('unit_key')
                    ->label(__('short_semester.filters.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(YudisiumService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereIn('ref_study_programs.id', $programIds);
                    }),

                SelectFilter::make('lecture_system_id')
                    ->label(__('short_semester.filters.lecture_system'))
                    ->placeholder(__('short_semester.filters.all'))
                    ->options(static fn (): array => app(ShortSemesterConfigService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if (! is_numeric($val) || (int) $val <= 0) {
                            return $query;
                        }

                        return $query->whereHas(
                            'shortSemesterConfig.systemRules',
                            static fn (Builder $ruleQuery): Builder => $ruleQuery->where('lecture_system_id', (int) $val),
                        );
                    }),

                SelectFilter::make('is_open')
                    ->label(__('short_semester.filters.is_open'))
                    ->placeholder(__('short_semester.filters.all'))
                    ->options(static fn (): array => [
                        '1' => __('short_semester.boolean.yes'),
                        '0' => __('short_semester.boolean.no'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if ($val === '1') {
                            return $query->whereHas(
                                'shortSemesterConfig',
                                static fn (Builder $cfgQuery): Builder => $cfgQuery->where('is_open', true),
                            );
                        }

                        if ($val === '0') {
                            return $query->where(static function (Builder $inner): void {
                                $inner->whereDoesntHave('shortSemesterConfig')
                                    ->orWhereHas(
                                        'shortSemesterConfig',
                                        static fn (Builder $cfgQuery): Builder => $cfgQuery->where('is_open', false),
                                    );
                            });
                        }

                        return $query;
                    }),

                SelectFilter::make('course_scope')
                    ->label(__('short_semester.filters.course_scope'))
                    ->placeholder(__('short_semester.filters.all'))
                    ->options(static fn (): array => ShortSemesterConfigService::courseScopeOptions())
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($val === '') {
                            return $query;
                        }

                        return $query->whereHas(
                            'shortSemesterConfig',
                            static fn (Builder $cfgQuery): Builder => $cfgQuery->where('course_scope', $val),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->toolbarActions([
                BulkAction::make('setRules')
                    ->label(__('short_semester.actions.set_rules'))
                    ->icon('heroicon-m-cog-6-tooth')
                    ->color('warning')
                    ->visible(static fn (): bool => self::canManage())
                    ->modalHeading(__('short_semester.modals.bulk_set_rules.heading'))
                    ->modalDescription(static function (HasTable $livewire): string {
                        $selected = property_exists($livewire, 'selectedTableRecords') && is_array($livewire->selectedTableRecords)
                            ? count($livewire->selectedTableRecords)
                            : 0;

                        return __('short_semester.modals.bulk_set_rules.subheading', ['count' => $selected]);
                    })
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('short_semester.actions.apply'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->schema([
                        Toggle::make('is_open')
                            ->label(__('short_semester.fields.open_short_semester').' ('.__('short_semester.boolean.yes').')')
                            ->default(false)
                            ->live(),

                        Radio::make('course_scope')
                            ->label(__('short_semester.fields.course_scope_full'))
                            ->options(static fn (): array => ShortSemesterConfigService::courseScopeOptions())
                            ->default(ShortSemesterConfig::SCOPE_RETAKE_ONLY)
                            ->inline(),

                        CheckboxList::make('lecture_system_ids')
                            ->label(__('short_semester.fields.lecture_systems'))
                            ->helperText(__('short_semester.fields.lecture_systems_helper'))
                            ->options(static fn (): array => app(ShortSemesterConfigService::class)->getLectureSystemOptions())
                            ->bulkToggleable()
                            ->columns(2),

                        Callout::make()
                            ->warning()
                            ->icon(Heroicon::OutlinedExclamationTriangle)
                            ->description(__('short_semester.modals.bulk_set_rules.warning')),
                    ])
                    ->action(static function (Collection $records, array $data): void {
                        abort_unless(self::canManage(), 403);

                        $updated = app(ShortSemesterConfigService::class)->applyBulkRules($records, $data);

                        Notification::make()
                            ->success()
                            ->title(__('short_semester.notifications.bulk_updated', ['count' => $updated]))
                            ->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('short_semester.actions.detail'))
                    ->url(static fn (StudyProgram $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),
            ])
            ->emptyStateHeading(__('short_semester.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShortSemesterConfigs::route('/'),
            'view' => ViewShortSemesterConfig::route('/{record}'),
            'edit' => EditShortSemesterConfig::route('/{record}/edit'),
        ];
    }
}
