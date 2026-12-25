<?php

namespace App\Filament\Academic\Resources\StudentHolds;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentHolds\Pages\ListStudentHolds;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Administrasi > Cekal
 * (slug: set-cekal, subtitle: Pemberian Cekal Mahasiswa).
 *
 * Uses the locked $navigationParentItem ('academic.perkuliahan.administrasi') pattern
 * with 4 live Filament 5 ToggleColumns updating hold flags on student_semester_statuses.
 */
class StudentHoldResource extends Resource
{
    protected static ?string $model = StudentSemesterStatus::class;

    protected static ?string $slug = 'set-cekal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.administrasi.student_hold.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.administrasi.student_hold.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.administrasi.student_hold.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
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

    /**
     * @return Builder<StudentSemesterStatus>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope())
            ->with(['student.studyProgram', 'academicPeriod']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('academic.administrasi.student_hold.columns.nim'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('nim', 'like', $like));
                        },
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->leftJoin('academic_students as sh_nim_s', 'sh_nim_s.id', '=', 'student_semester_statuses.student_id')
                            ->orderBy('sh_nim_s.nim', $direction)
                            ->select('student_semester_statuses.*'),
                    )
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600;']),

                TextColumn::make('student.full_name')
                    ->label(__('academic.administrasi.student_hold.columns.name'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('full_name', 'like', $like));
                        },
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->leftJoin('academic_students as sh_name_s', 'sh_name_s.id', '=', 'student_semester_statuses.student_id')
                            ->orderBy('sh_name_s.full_name', $direction)
                            ->select('student_semester_statuses.*'),
                    )
                    ->wrap(),

                TextColumn::make('study_program_display')
                    ->label(__('academic.administrasi.student_hold.columns.study_program'))
                    ->state(static function (StudentSemesterStatus $record): string {
                        $program = $record->student?->studyProgram;
                        if ($program === null) {
                            return '-';
                        }

                        $degree = trim((string) ($program->degree_level ?? ''));
                        $name = trim((string) ($program->name ?? ''));

                        return $degree !== '' && $name !== ''
                            ? sprintf('%s - %s', $degree, $name)
                            : ($name !== '' ? $name : '-');
                    })
                    ->wrap(),

                TextColumn::make('entry_year_display')
                    ->label(__('academic.administrasi.student_hold.columns.entry_year'))
                    ->state(static fn (StudentSemesterStatus $record): string => $record->student !== null
                        ? (string) $record->student->getCohortYear()
                        : '-')
                    ->alignCenter(),

                TextColumn::make('semester_number')
                    ->label(__('academic.administrasi.student_hold.columns.semester'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                ColumnGroup::make(__('academic.administrasi.student_hold.columns.hold_group'), [
                    self::makeHoldToggleColumn('is_held_academic', 'academic'),
                    self::makeHoldToggleColumn('is_held_finance', 'finance'),
                    self::makeHoldToggleColumn('is_held_library', 'library'),
                    self::makeHoldToggleColumn('is_held_student_affairs', 'student_affairs'),
                ]),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.administrasi.student_hold.filters.period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId())
                    ->selectablePlaceholder(false)
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit_filter')
                    ->label(__('academic.administrasi.student_hold.filters.study_program'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(SemesterStatusService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim($data['value'])
                            : app(SemesterStatusService::class)->resolveDefaultUnitKey();

                        $programIds = app(SemesterStatusService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('student', static fn (Builder $q): Builder => $q
                            ->withoutUnitScope()
                            ->whereIn('study_program_id', $programIds));
                    }),

                SelectFilter::make('entry_year')
                    ->label(__('academic.administrasi.student_hold.filters.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.administrasi.student_hold.filters.all_entry_years'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryYear = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryYear === '') {
                            return $query;
                        }

                        $yearInt = (int) $entryYear;

                        return $query->whereHas('student', static function (Builder $q) use ($entryYear, $yearInt): void {
                            $q->withoutUnitScope()
                                ->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                                    $inner->where('cohort_year', $yearInt)
                                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                                });
                        });
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->emptyStateHeading(__('academic.administrasi.student_hold.empty_table'));
    }

    /**
     * Build a native Filament 5 ToggleColumn for a student hold flag with live persistence.
     */
    public static function makeHoldToggleColumn(string $column, string $labelKey): ToggleColumn
    {
        return ToggleColumn::make($column)
            ->label(__('academic.administrasi.student_hold.columns.'.$labelKey))
            ->onColor('danger')
            ->alignCenter()
            ->disabled(static fn (): bool => ! self::canManage())
            ->afterStateUpdated(static function (StudentSemesterStatus $record, bool $state) use ($labelKey): void {
                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.student_hold.notifications.updated', [
                        'type' => __('academic.administrasi.student_hold.columns.'.$labelKey),
                        'nim' => (string) ($record->student?->nim ?? '-'),
                        'state' => $state
                            ? __('academic.administrasi.student_hold.states.active')
                            : __('academic.administrasi.student_hold.states.inactive'),
                    ]))
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentHolds::route('/'),
        ];
    }
}
