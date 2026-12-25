<?php

namespace App\Filament\Academic\Resources\TransferStudents;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\TransferStudents\Pages\ListTransferStudents;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\TransferStudentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Administrasi >
 * Transfer Mahasiswa (slug: set-transfermhs, heading: Mahasiswa Pindahan).
 *
 * Uses the locked $navigationParentItem ('academic.perkuliahan.administrasi') pattern
 * with 2x2 filters, Nilai Konversi eye action, and Edit Data Pindahan modal.
 */
class TransferStudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $slug = 'set-transfermhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 5;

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
        return __('academic.administrasi.transfer_student.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.administrasi.transfer_student.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.administrasi.transfer_student.plural_label');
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
     * Scope Transfer Mahasiswa list strictly to students with a populated transfer_type.
     *
     * @return Builder<Student>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNotNull('transfer_type')
            ->with(['studyProgram', 'entryPeriod']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nim', 'asc')
            ->columns([
                TextColumn::make('nim')
                    ->label(__('academic.administrasi.transfer_student.columns.nim'))
                    ->searchable()
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600;']),

                TextColumn::make('full_name')
                    ->label(__('academic.administrasi.transfer_student.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('entry_period_display')
                    ->label(__('academic.administrasi.transfer_student.columns.entry_period'))
                    ->state(static fn (Student $record): string => (string) (
                        $record->entryPeriod?->name
                        ?: $record->entry_period_code
                        ?: $record->getCohortYear()
                    ))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('studyProgram.degree_level')
                    ->label(__('academic.administrasi.transfer_student.columns.degree_level'))
                    ->placeholder('-')
                    ->alignCenter(),

                TextColumn::make('studyProgram.name')
                    ->label(__('academic.administrasi.transfer_student.columns.study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('transfer_type')
                    ->label(__('academic.administrasi.transfer_student.columns.transfer_type'))
                    ->formatStateUsing(static fn (mixed $state): string => TransferStudentService::transferTypeLabel(is_string($state) ? $state : null))
                    ->badge()
                    ->color(static fn (mixed $state): string => match ((string) $state) {
                        TransferStudentService::TYPE_INTERNAL_TRANSFER => 'warning',
                        TransferStudentService::TYPE_LEVEL_TRANSFER => 'primary',
                        TransferStudentService::TYPE_CROSS_TRACK => 'success',
                        default => 'info',
                    })
                    ->alignCenter(),

                TextColumn::make('origin_university')
                    ->label(__('academic.administrasi.transfer_student.columns.origin_university'))
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('origin_study_program')
                    ->label(__('academic.administrasi.transfer_student.columns.origin_study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('origin_ipk')
                    ->label(__('academic.administrasi.transfer_student.columns.origin_ipk'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.') : '-')
                    ->placeholder('-')
                    ->alignCenter(),

                TextColumn::make('recognized_transfer_credits')
                    ->label(__('academic.administrasi.transfer_student.columns.recognized_credits'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('study_program_id')
                    ->label(__('academic.administrasi.transfer_student.filters.study_program'))
                    ->options(static fn (): array => app(TransferStudentService::class)->getStudyProgramOptions())
                    ->placeholder(__('academic.administrasi.transfer_student.filters.all_programs'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('entry_year')
                    ->label(__('academic.administrasi.transfer_student.filters.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.administrasi.transfer_student.filters.all_entry_years'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryYear = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryYear === '') {
                            return $query;
                        }

                        $yearInt = (int) $entryYear;

                        return $query->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                            $inner->where('cohort_year', $yearInt)
                                ->orWhere('entry_period_code', 'like', $entryYear.'%');
                        });
                    }),

                SelectFilter::make('transfer_type')
                    ->label(__('academic.administrasi.transfer_student.filters.transfer_type'))
                    ->options(static fn (): array => TransferStudentService::transferTypeOptions())
                    ->placeholder(__('academic.administrasi.transfer_student.filters.all_transfer_types'))
                    ->native(false),

                SelectFilter::make('transfer_credit_status')
                    ->label(__('academic.administrasi.transfer_student.filters.credit_status'))
                    ->options(static fn (): array => [
                        'has_credits' => __('academic.administrasi.transfer_student.filters.credit_status_options.has_credits'),
                        'no_credits' => __('academic.administrasi.transfer_student.filters.credit_status_options.no_credits'),
                    ])
                    ->placeholder(__('academic.administrasi.transfer_student.filters.all_credit_statuses'))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = is_string($data['value'] ?? null) ? $data['value'] : null;

                        if ($val === 'has_credits') {
                            return $query->where('recognized_transfer_credits', '>', 0);
                        }

                        if ($val === 'no_credits') {
                            return $query->where(static function (Builder $inner): void {
                                $inner->whereNull('recognized_transfer_credits')
                                    ->orWhere('recognized_transfer_credits', '<=', 0);
                            });
                        }

                        return $query;
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                // 1. Cyan Eye: Open student's Nilai Konversi page in a new tab
                Action::make('gradeConversions')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.transfer_student.actions.grade_conversions'))
                    ->tooltip(__('academic.administrasi.transfer_student.actions.grade_conversions'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (Student $record): string => StudentResource::getUrl(
                        'grade-conversions',
                        ['record' => $record],
                        panel: 'academic',
                    ))
                    ->openUrlInNewTab(),

                // 2. Amber Edit: Edit transfer details modal
                Action::make('editTransferDetails')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.transfer_student.actions.edit_transfer'))
                    ->tooltip(__('academic.administrasi.transfer_student.actions.edit_transfer'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(static fn (): bool => self::canManage())
                    ->modalHeading(__('academic.administrasi.transfer_student.modals.edit.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('academic.administrasi.transfer_student.actions.save'))
                    ->modalCancelActionLabel(__('academic.administrasi.transfer_student.actions.cancel'))
                    ->fillForm(static fn (Student $record): array => [
                        'transfer_type' => $record->transfer_type,
                        'origin_university' => $record->origin_university,
                        'origin_study_program' => $record->origin_study_program,
                        'origin_ipk' => $record->origin_ipk !== null ? number_format((float) $record->origin_ipk, 2, '.', '') : null,
                        'origin_nim' => $record->origin_nim,
                    ])
                    ->schema([
                        Select::make('transfer_type')
                            ->label(__('academic.administrasi.transfer_student.fields.transfer_type'))
                            ->options(static fn (): array => TransferStudentService::transferTypeOptions())
                            ->native(false)
                            ->required(),

                        TextInput::make('origin_university')
                            ->label(__('academic.administrasi.transfer_student.fields.origin_university'))
                            ->maxLength(150)
                            ->nullable(),

                        TextInput::make('origin_study_program')
                            ->label(__('academic.administrasi.transfer_student.fields.origin_study_program'))
                            ->maxLength(150)
                            ->nullable(),

                        TextInput::make('origin_ipk')
                            ->label(__('academic.administrasi.transfer_student.fields.origin_ipk'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(4)
                            ->step(0.01)
                            ->nullable(),

                        TextInput::make('origin_nim')
                            ->label(__('academic.administrasi.transfer_student.fields.origin_nim'))
                            ->maxLength(40)
                            ->nullable(),
                    ])
                    ->action(static function (Student $record, array $data): void {
                        $transferType = (string) ($data['transfer_type'] ?? TransferStudentService::TYPE_EXTERNAL_TRANSFER);

                        $record->forceFill([
                            'transfer_type' => $transferType,
                            'transfer_status' => TransferStudentService::transferTypeLabel($transferType),
                            'origin_university' => filled($data['origin_university'] ?? null) ? trim((string) $data['origin_university']) : null,
                            'origin_study_program' => filled($data['origin_study_program'] ?? null) ? trim((string) $data['origin_study_program']) : null,
                            'origin_ipk' => filled($data['origin_ipk'] ?? null) ? round((float) $data['origin_ipk'], 2) : null,
                            'origin_nim' => filled($data['origin_nim'] ?? null) ? trim((string) $data['origin_nim']) : null,
                        ])->save();

                        Notification::make()
                            ->success()
                            ->title(__('academic.administrasi.transfer_student.notifications.updated'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('academic.administrasi.transfer_student.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransferStudents::route('/'),
        ];
    }
}
