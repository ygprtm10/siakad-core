<?php

namespace App\Filament\Academic\Resources\YudisiumPeriods;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\CreateYudisiumPeriod;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\EditYudisiumPeriod;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\ListYudisiumPeriods;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\ViewYudisiumPeriod;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\YudisiumPeriod;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\YudisiumPeriodService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * 8th and final submenu under SIM Akademik Perkuliahan > Data Yudisium:
 * Periode Yudisium (slug: ms-periodewisuda, sort: 8).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 */
class YudisiumPeriodResource extends Resource
{
    protected static ?string $model = YudisiumPeriod::class;

    protected static ?string $slug = 'ms-periodewisuda';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 8;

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
        return __('yudisium.periods.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.periods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.periods.plural_label');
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
     * @return Builder<YudisiumPeriod>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['academicPeriod', 'studyPrograms.faculty'])
            ->withCount('applications');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('yudisium.periods.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.periods.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('yudisium.periods.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('registration_date_range')
                    ->label(__('yudisium.periods.columns.registration_dates'))
                    ->state(static fn (YudisiumPeriod $record): string => app(YudisiumPeriodService::class)->formatRegistrationDateRange($record))
                    ->wrap(),

                TextColumn::make('study_programs_preview')
                    ->label(__('yudisium.periods.columns.study_programs'))
                    ->html()
                    ->state(static function (YudisiumPeriod $record): HtmlString {
                        $summary = app(YudisiumPeriodService::class)->formatStudyProgramPreview($record, 5);
                        if ($summary['preview'] === []) {
                            return new HtmlString('<span style="opacity: 0.65;">-</span>');
                        }

                        $lines = array_map(
                            static fn (string $line): string => '<div>'.e($line).'</div>',
                            $summary['preview'],
                        );

                        $seeAllLabel = e(__('yudisium.periods.actions.see_all'));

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
                        Action::make('viewAllStudyPrograms')
                            ->modalHeading(static fn (YudisiumPeriod $record): string => __(
                                'yudisium.periods.modals.study_programs_heading',
                                ['name' => (string) $record->name],
                            ))
                            ->modalWidth('3xl')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel(__('yudisium.actions.close'))
                            ->extraModalFooterActions(static fn (YudisiumPeriod $record): array => [
                                Action::make('editStudyProgramsFromModal')
                                    ->label(__('yudisium.periods.actions.edit_study_programs'))
                                    ->color('warning')
                                    ->icon(Heroicon::OutlinedPencilSquare)
                                    ->visible(static fn (): bool => self::canEdit($record))
                                    ->url(static fn (): string => self::getUrl('edit', ['record' => $record], panel: 'academic')),
                            ])
                            ->modalContent(static fn (YudisiumPeriod $record): View => view(
                                'filament.academic.components.yudisium-period-study-programs-modal',
                                [
                                    'groups' => app(YudisiumPeriodService::class)->buildGroupedStudyProgramsForDisplay($record),
                                ],
                            )),
                    )
                    ->wrap(),

                IconColumn::make('auto_graduation_predicate')
                    ->label(__('yudisium.periods.columns.auto_graduation_predicate'))
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label(__('yudisium.periods.columns.status'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => YudisiumPeriodService::statusLabel($state))
                    ->color(static fn (?string $state): string => YudisiumPeriodService::statusColor($state))
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('yudisium.periods.filters.academic_period'))
                    ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit')
                    ->label(__('yudisium.periods.filters.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim((string) $data['value'])
                            : app(YudisiumService::class)->resolveDefaultUnitKey();

                        [$unitType] = app(StudyProgramSettingService::class)->parseUnitKey($unitKey);

                        if ($unitType === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
                            return $query;
                        }

                        $programIds = app(YudisiumService::class)->resolveLeafStudyProgramIds($unitKey);
                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('studyPrograms', static fn (Builder $sp): Builder => $sp
                            ->withoutUnitScope()
                            ->whereIn('ref_study_programs.id', $programIds));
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
                    ->url(static fn (YudisiumPeriod $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('yudisium.actions.delete'))
                    ->visible(static fn (YudisiumPeriod $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('yudisium.periods.modals.delete_heading'))
                    ->modalDescription(__('yudisium.periods.modals.delete_description'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->action(static function (YudisiumPeriod $record): void {
                        try {
                            app(YudisiumPeriodService::class)->deletePeriod($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message)
                                    ? $message
                                    : __('yudisium.periods.validation.cannot_delete_with_participants'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('yudisium.periods.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('yudisium.periods.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumPeriods::route('/'),
            'create' => CreateYudisiumPeriod::route('/tambah'),
            'view' => ViewYudisiumPeriod::route('/{record}'),
            'edit' => EditYudisiumPeriod::route('/{record}/edit'),
        ];
    }
}
