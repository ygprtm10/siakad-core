<?php

namespace App\Filament\Academic\Resources\ShortSemesterCourses;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\CreateShortSemesterRegistrants;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\ListShortSemesterCourses;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\ViewShortSemesterCourse;
use App\Models\Academic\Employee;
use App\Models\Academic\ShortSemesterCourse;
use App\Models\User;
use App\Services\Academic\ShortSemesterCourseService;
use App\Services\Academic\ShortSemesterPeriodService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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

/**
 * 3rd submenu under SIM Akademik Perkuliahan > Semester Pendek:
 * Buka Mata Kuliah dan Kelas (slug: list-mkpendek, sort: 3).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 * All bulk course lifecycle actions (Selenggarakan MK, Batalkan Penyelenggaraan, Buat Kelas)
 * live inside toolbarActions() so they appear only when >= 1 row is checked.
 */
class ShortSemesterCourseResource extends Resource
{
    protected static ?string $model = ShortSemesterCourse::class;

    protected static ?string $slug = 'list-mkpendek';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 3;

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
        return __('short_semester.courses.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('short_semester.courses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('short_semester.courses.plural_label');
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
     * @return Builder<ShortSemesterCourse>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'period',
                'course',
                'studyProgram',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectable()
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('short_semester.courses.search_placeholder'))
            ->recordActionsColumnLabel(__('short_semester.columns.actions'))
            ->columns([
                TextColumn::make('course_display')
                    ->label(__('short_semester.courses.columns.course'))
                    ->state(static function (ShortSemesterCourse $record): string {
                        $code = $record->course?->code ?: '-';
                        $name = $record->course?->name ?: '-';

                        return sprintf('%s - %s', $code, $name);
                    })
                    ->description(static function (ShortSemesterCourse $record): string {
                        $sks = $record->course?->formatted_credits ?: '0';

                        return __('short_semester.courses.course_meta', [
                            'sks' => $sks,
                            'year' => $record->curriculum_year,
                        ]);
                    })
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->whereHas('course', static function (Builder $courseQuery) use ($like): void {
                            $courseQuery->withoutUnitScope()
                                ->where(static function (Builder $inner) use ($like): void {
                                    $inner->where('code', 'like', $like)
                                        ->orWhere('name', 'like', $like);
                                });
                        });
                    })
                    ->wrap(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('short_semester.courses.columns.study_program'))
                    ->state(static fn (ShortSemesterCourse $record): string => $record->studyProgram?->formatted_name ?: '-')
                    ->wrap(),

                TextColumn::make('is_mandatory')
                    ->label(__('short_semester.courses.columns.course_kind'))
                    ->state(static fn (ShortSemesterCourse $record): string => $record->is_mandatory
                        ? __('short_semester.courses.kinds.mandatory')
                        : __('short_semester.courses.kinds.elective'))
                    ->badge()
                    ->color(static fn (ShortSemesterCourse $record): string => $record->is_mandatory ? 'primary' : 'gray')
                    ->alignCenter(),

                TextColumn::make('min_applicants')
                    ->label(__('short_semester.courses.columns.min_applicants'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('interested_count')
                    ->label(__('short_semester.courses.columns.interested'))
                    ->numeric()
                    ->alignCenter()
                    ->extraHeaderAttributes(static fn (): array => [
                        'title' => __('short_semester.courses.tooltips.interested'),
                    ])
                    ->tooltip(__('short_semester.courses.tooltips.interested'))
                    ->sortable(),

                TextColumn::make('registered_count')
                    ->label(__('short_semester.courses.columns.registered'))
                    ->numeric()
                    ->alignCenter()
                    ->extraHeaderAttributes(static fn (): array => [
                        'title' => __('short_semester.courses.tooltips.registered'),
                    ])
                    ->tooltip(__('short_semester.courses.tooltips.registered'))
                    ->sortable(),

                TextColumn::make('participant_count')
                    ->label(__('short_semester.courses.columns.participants'))
                    ->numeric()
                    ->alignCenter()
                    ->extraHeaderAttributes(static fn (): array => [
                        'title' => __('short_semester.courses.tooltips.participants'),
                    ])
                    ->tooltip(__('short_semester.courses.tooltips.participants'))
                    ->sortable(),

                TextColumn::make('classes_count')
                    ->label(__('short_semester.courses.columns.classes_count'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('short_semester.courses.columns.status'))
                    ->state(static fn (ShortSemesterCourse $record): string => ShortSemesterCourseService::statusLabel($record->status))
                    ->badge()
                    ->color(static fn (ShortSemesterCourse $record): string => ShortSemesterCourseService::statusColor($record->status))
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('short_semester_period_id')
                    ->label(__('short_semester.courses.filters.period'))
                    ->options(static fn (): array => app(ShortSemesterPeriodService::class)->getPeriodFilterOptions())
                    ->default(static fn (): ?int => app(ShortSemesterPeriodService::class)->resolveDefaultPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit_key')
                    ->label(__('short_semester.courses.filters.unit'))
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

                        return $query->whereIn('short_semester_courses.study_program_id', $programIds);
                    }),

                SelectFilter::make('curriculum_year')
                    ->label(__('short_semester.courses.filters.curriculum'))
                    ->placeholder(__('short_semester.courses.filters.all_curricula'))
                    ->options(static fn (): array => app(ShortSemesterCourseService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('status')
                    ->label(__('short_semester.courses.filters.status'))
                    ->placeholder(__('short_semester.courses.filters.choose_status'))
                    ->options(static fn (): array => ShortSemesterCourseService::statusOptions())
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->toolbarActions([
                BulkAction::make('holdCourses')
                    ->label(__('short_semester.courses.actions.hold_courses'))
                    ->color('success')
                    ->icon('heroicon-m-check-circle')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckCircle)
                    ->modalHeading(__('short_semester.courses.modals.hold_courses.heading'))
                    ->modalDescription(__('short_semester.courses.modals.hold_courses.description'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $result = app(ShortSemesterCourseService::class)->holdCourses($records);

                        $bodyParts = [];
                        if ($result['skipped'] > 0) {
                            $bodyParts[] = __('short_semester.courses.notifications.hold_skipped', [
                                'skipped' => $result['skipped'],
                            ]);
                        }
                        if ($result['below_min_warning'] > 0) {
                            $bodyParts[] = __('short_semester.courses.notifications.hold_below_min_warning', [
                                'count' => $result['below_min_warning'],
                            ]);
                        }

                        $notification = Notification::make()
                            ->color($result['held'] > 0
                                ? ($result['below_min_warning'] > 0 || $result['skipped'] > 0 ? 'warning' : 'success')
                                : 'warning')
                            ->title(__('short_semester.courses.notifications.hold_result', [
                                'held' => $result['held'],
                            ]));

                        if ($bodyParts !== []) {
                            $notification->body(implode(' ', $bodyParts));
                        }

                        $notification->send();
                    }),

                BulkAction::make('cancelCourses')
                    ->label(__('short_semester.courses.actions.cancel_courses'))
                    ->color('danger')
                    ->icon('heroicon-m-x-circle')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedXCircle)
                    ->modalHeading(__('short_semester.courses.modals.cancel_courses.heading'))
                    ->modalDescription(__('short_semester.courses.modals.cancel_courses.description'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $result = app(ShortSemesterCourseService::class)->cancelCourses($records);

                        $notification = Notification::make()
                            ->color($result['cancelled'] > 0
                                ? ($result['blocked'] > 0 ? 'warning' : 'success')
                                : 'danger')
                            ->title(__('short_semester.courses.notifications.cancel_result', [
                                'cancelled' => $result['cancelled'],
                                'blocked' => $result['blocked'],
                            ]));

                        if ($result['blocked'] > 0) {
                            $notification->body(__('short_semester.courses.notifications.cancel_blocked_hint'));
                        }

                        $notification->send();
                    }),

                BulkAction::make('createClasses')
                    ->label(__('short_semester.courses.actions.create_classes'))
                    ->color('warning')
                    ->icon('heroicon-m-building-library')
                    ->visible(static fn (): bool => self::canManage())
                    ->modalIcon(Heroicon::OutlinedBuildingLibrary)
                    ->modalHeading(__('short_semester.courses.modals.create_classes.heading'))
                    ->modalDescription(__('short_semester.courses.modals.create_classes.description'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('short_semester.courses.actions.create_classes'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->schema([
                        TextInput::make('class_name_prefix')
                            ->label(__('short_semester.courses.modals.create_classes.fields.class_name_prefix'))
                            ->default('SP-A')
                            ->maxLength(40)
                            ->required(),

                        TextInput::make('capacity')
                            ->label(__('short_semester.courses.modals.create_classes.fields.capacity'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(500)
                            ->default(30)
                            ->required(),

                        Select::make('lecture_system_id')
                            ->label(__('short_semester.courses.modals.create_classes.fields.lecture_system'))
                            ->placeholder(__('short_semester.courses.modals.create_classes.placeholders.lecture_system'))
                            ->options(static fn (): array => app(ShortSemesterCourseService::class)->getLectureSystemOptions())
                            ->searchable()
                            ->native(false),

                        Select::make('lecturer_id')
                            ->label(__('short_semester.courses.modals.create_classes.fields.lecturer'))
                            ->placeholder(__('short_semester.courses.modals.create_classes.placeholders.lecturer'))
                            ->searchable()
                            ->native(false)
                            ->getSearchResultsUsing(static fn (string $search): array => app(ShortSemesterCourseService::class)->searchLecturerOptions($search))
                            ->getOptionLabelUsing(static function (mixed $value): ?string {
                                if (! is_numeric($value) || (int) $value <= 0) {
                                    return null;
                                }

                                $employee = Employee::query()->withoutUnitScope()->find((int) $value);

                                return $employee instanceof Employee
                                    ? app(ShortSemesterCourseService::class)->formatLecturerOptionLabel($employee)
                                    : null;
                            }),
                    ])
                    ->action(static function (Collection $records, array $data): void {
                        abort_unless(self::canManage(), 403);

                        $result = app(ShortSemesterCourseService::class)->createClassesForCourses($records, $data);

                        Notification::make()
                            ->color($result['created'] > 0
                                ? ($result['skipped'] > 0 ? 'warning' : 'success')
                                : 'warning')
                            ->title(__('short_semester.courses.notifications.create_classes_result', [
                                'created' => $result['created'],
                                'skipped' => $result['skipped'],
                            ]))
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
                    ->url(static fn (ShortSemesterCourse $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('short_semester.actions.delete'))
                    ->visible(static fn (ShortSemesterCourse $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('short_semester.courses.modals.delete_offering.heading'))
                    ->modalDescription(__('short_semester.courses.modals.delete_offering.description'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->action(static function (ShortSemesterCourse $record): void {
                        abort_unless(self::canDelete($record), 403);

                        app(ShortSemesterCourseService::class)->deleteOffering($record);

                        Notification::make()
                            ->success()
                            ->title(__('short_semester.courses.notifications.offering_deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('short_semester.courses.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShortSemesterCourses::route('/'),
            'create' => CreateShortSemesterRegistrants::route('/tambah'),
            'view' => ViewShortSemesterCourse::route('/{record}'),
        ];
    }
}
