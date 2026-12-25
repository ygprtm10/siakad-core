<?php

namespace App\Filament\Academic\Resources\GradeConversions;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\GradeConversions\Pages\ListGradeConversions;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\TransferStudentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Administrasi > Konversi Nilai
 * (slug: list-ekivnilai, subtitle: Daftar Mahasiswa dengan Konversi Nilai).
 *
 * Scoped strictly to students who have student_grade_conversions rows, with Detail / Kelola
 * Konversi linking directly to StudentResource grade-conversions (panel: 'academic') and
 * a per-row Hitung Ulang confirmation action.
 */
class GradeConversionListResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $slug = 'list-ekivnilai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 8;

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
        return __('academic.administrasi.grade_conversion.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.administrasi.grade_conversion.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.administrasi.grade_conversion.plural_label');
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
                || $user->can('ViewAny:Student')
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
     * Scope strictly to students who have at least one StudentGradeConversion record.
     *
     * @return Builder<Student>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('gradeConversions')
            ->with([
                'studyProgram',
                'gradeConversions.academicPeriod',
                'semesterStatuses.academicPeriod',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nim', 'asc')
            ->searchPlaceholder(__('academic.administrasi.grade_conversion.search_placeholder'))
            ->columns([
                TextColumn::make('nim')
                    ->label(__('academic.administrasi.grade_conversion.columns.nim'))
                    ->searchable()
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600;']),

                TextColumn::make('full_name')
                    ->label(__('academic.administrasi.grade_conversion.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('semester_status_display')
                    ->label(__('academic.administrasi.grade_conversion.columns.semester_status'))
                    ->state(static function (Student $record, mixed $livewire): string {
                        $periodId = self::resolveSelectedPeriodFilterId($livewire);
                        $akm = self::resolveStudentAkmForPeriod($record, $periodId);
                        $statusSlug = $akm instanceof StudentSemesterStatus
                            ? (string) $akm->status
                            : StudentSemesterStatus::statusCodeToSlug($record->status_code);
                        $options = SemesterStatusService::semesterStatusOptions();

                        return $options[$statusSlug] ?? '-';
                    })
                    ->badge()
                    ->color(static function (Student $record, mixed $livewire): string {
                        $periodId = self::resolveSelectedPeriodFilterId($livewire);
                        $akm = self::resolveStudentAkmForPeriod($record, $periodId);
                        $statusSlug = $akm instanceof StudentSemesterStatus
                            ? (string) $akm->status
                            : StudentSemesterStatus::statusCodeToSlug($record->status_code);

                        return match ($statusSlug) {
                            StudentSemesterStatus::STATUS_ACTIVE => 'success',
                            StudentSemesterStatus::STATUS_LEAVE, StudentSemesterStatus::STATUS_DOUBLE_DEGREE, StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => 'info',
                            StudentSemesterStatus::STATUS_GRADUATED => 'primary',
                            StudentSemesterStatus::STATUS_DROPOUT, StudentSemesterStatus::STATUS_WITHDRAWN => 'danger',
                            default => 'warning',
                        };
                    })
                    ->alignCenter(),

                TextColumn::make('conversion_period_display')
                    ->label(__('academic.administrasi.grade_conversion.columns.conversion_period'))
                    ->state(static function (Student $record, mixed $livewire): string {
                        $periodId = self::resolveSelectedPeriodFilterId($livewire);
                        $conversions = $record->gradeConversions;

                        if ($periodId !== null) {
                            $matched = $conversions->first(
                                static fn (StudentGradeConversion $c): bool => (int) $c->ref_academic_period_id === $periodId,
                            );

                            if ($matched instanceof StudentGradeConversion && $matched->academicPeriod !== null) {
                                return (string) ($matched->academicPeriod->name ?: $matched->academicPeriod->code ?: '-');
                            }
                        }

                        $latest = $conversions
                            ->filter(static fn (StudentGradeConversion $c): bool => $c->academicPeriod !== null)
                            ->sortByDesc(static fn (StudentGradeConversion $c): string => (string) ($c->academicPeriod?->code ?? ''))
                            ->first();

                        return $latest instanceof StudentGradeConversion && $latest->academicPeriod !== null
                            ? (string) ($latest->academicPeriod->name ?: $latest->academicPeriod->code ?: '-')
                            : '-';
                    })
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('study_program_display')
                    ->label(__('academic.administrasi.grade_conversion.columns.study_program'))
                    ->state(static function (Student $record): string {
                        $program = $record->studyProgram;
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

                TextColumn::make('conversion_credits_display')
                    ->label(__('academic.administrasi.grade_conversion.columns.conversion_credits'))
                    ->state(static function (Student $record, mixed $livewire): int {
                        $periodId = self::resolveSelectedPeriodFilterId($livewire);

                        $rows = $record->gradeConversions;
                        if ($periodId !== null) {
                            $rows = $rows->filter(
                                static fn (StudentGradeConversion $c): bool => (int) $c->ref_academic_period_id === $periodId,
                            );
                        }

                        return (int) $rows->sum('target_credits');
                    })
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('krs_credits_display')
                    ->label(__('academic.administrasi.grade_conversion.columns.krs_credits'))
                    ->state(static function (Student $record, mixed $livewire): int {
                        $periodId = self::resolveSelectedPeriodFilterId($livewire);
                        $akm = self::resolveStudentAkmForPeriod($record, $periodId);

                        return $akm instanceof StudentSemesterStatus
                            ? (int) $akm->semester_credits
                            : (int) ($record->semester_credits ?? 0);
                    })
                    ->numeric()
                    ->alignEnd(),
            ])
            ->filters([
                SelectFilter::make('unit_filter')
                    ->label(__('academic.administrasi.grade_conversion.filters.study_program'))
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

                        return $query->whereIn('study_program_id', $programIds);
                    }),

                SelectFilter::make('conversion_period_id')
                    ->label(__('academic.administrasi.grade_conversion.filters.conversion_period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId())
                    ->placeholder(__('academic.administrasi.grade_conversion.filters.all_periods'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (! is_numeric($value) || (int) $value <= 0) {
                            return $query;
                        }

                        $periodId = (int) $value;

                        return $query->whereHas('gradeConversions', static fn (Builder $q): Builder => $q
                            ->where('ref_academic_period_id', $periodId));
                    }),

                SelectFilter::make('semester_status')
                    ->label(__('academic.administrasi.grade_conversion.filters.semester_status'))
                    ->options(static fn (): array => SemesterStatusService::semesterStatusOptions())
                    ->placeholder(__('academic.administrasi.grade_conversion.filters.all_statuses'))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($status === '') {
                            return $query;
                        }

                        return $query->whereHas('semesterStatuses', static fn (Builder $q): Builder => $q
                            ->where('status', $status));
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 3])
            ->recordActions([
                // 1. Cyan Eye: Open StudentResource grade-conversions in new tab
                Action::make('manageConversions')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.grade_conversion.actions.detail'))
                    ->tooltip(__('academic.administrasi.grade_conversion.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (Student $record): string => StudentResource::getUrl(
                        'grade-conversions',
                        ['record' => $record],
                        panel: 'academic',
                    ))
                    ->openUrlInNewTab(),

                // 2. Green Refresh: Hitung Ulang
                Action::make('recalculate')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.grade_conversion.actions.recalculate'))
                    ->tooltip(__('academic.administrasi.grade_conversion.actions.recalculate'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedArrowPath)
                    ->modalHeading(__('academic.administrasi.grade_conversion.modals.recalculate.heading'))
                    ->modalDescription(__('academic.administrasi.grade_conversion.modals.recalculate.description'))
                    ->modalSubmitActionLabel(__('academic.administrasi.grade_conversion.modals.recalculate.confirm_button'))
                    ->modalCancelActionLabel(__('academic.administrasi.grade_conversion.actions.cancel'))
                    ->action(static function (Student $record): void {
                        $transferService = app(TransferStudentService::class);
                        $result = $transferService->recalculateTransferCredits([$record->getKey()]);

                        $credits = $result['updated'] > 0
                            ? $result['total_credits']
                            : $transferService->syncStudentConversionCredits($record);

                        Notification::make()
                            ->success()
                            ->title(__('academic.administrasi.grade_conversion.notifications.recalculated', [
                                'nim' => (string) $record->nim,
                                'credits' => $credits,
                            ]))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('academic.administrasi.grade_conversion.empty_table'));
    }

    /**
     * Extract the currently active conversion_period_id filter value from the Livewire page.
     */
    public static function resolveSelectedPeriodFilterId(mixed $livewire): ?int
    {
        if (! is_object($livewire) || ! property_exists($livewire, 'tableFilters')) {
            return null;
        }

        $filters = is_array($livewire->tableFilters) ? $livewire->tableFilters : [];
        $raw = $filters['conversion_period_id']['value'] ?? null;

        return is_numeric($raw) && (int) $raw > 0 ? (int) $raw : null;
    }

    /**
     * Resolve the student's AKM row for the selected conversion period or fall back to their latest AKM.
     */
    public static function resolveStudentAkmForPeriod(Student $record, ?int $periodId): ?StudentSemesterStatus
    {
        if ($periodId !== null) {
            $matched = $record->semesterStatuses->first(
                static fn (StudentSemesterStatus $s): bool => (int) $s->ref_academic_period_id === $periodId,
            );

            if ($matched instanceof StudentSemesterStatus) {
                return $matched;
            }
        }

        return $record->resolveLatestSemesterStatus();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradeConversions::route('/'),
        ];
    }
}
