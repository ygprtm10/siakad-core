<?php

namespace App\Filament\Academic\Resources\AcademicAdvisors;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\AcademicAdvisors\Pages\ListAcademicAdvisors;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\StudentConsultationNote;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\RefLearningSystem;
use App\Models\User;
use App\Services\Academic\AcademicAdminReportService;
use App\Services\Academic\AcademicAdvisorService;
use App\Services\Academic\SemesterStatusService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Administrasi > Pembimbing Akademik
 * (SEVIMA slug: list-mhspa, subtitle: Daftar Mahasiswa Bimbingan).
 *
 * Uses the locked $navigationParentItem ('academic.perkuliahan.administrasi') nested sidebar
 * pattern (NO Filament Cluster) and the zero-recursion scalar ID pattern for all 5 BulkActions.
 */
class AcademicAdvisorResource extends Resource
{
    protected static ?string $model = StudentSemesterStatus::class;

    protected static ?string $slug = 'list-mhspa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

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
        return __('academic.administrasi.academic_advisor.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.administrasi.academic_advisor.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.administrasi.academic_advisor.plural_label');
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

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with([
                    'student.studyProgram',
                    'student.lectureSystem',
                    'advisorEmployee',
                    'academicPeriod',
                    'consultations',
                ]))
            ->defaultSort('id', 'asc')
            ->selectable()
            ->columns([
                TextColumn::make('student_identity')
                    ->label(__('academic.administrasi.academic_advisor.columns.name'))
                    ->state(static fn (StudentSemesterStatus $record): string => sprintf(
                        '%s - %s',
                        (string) ($record->student?->nim ?? '-'),
                        (string) ($record->student?->full_name ?? '-'),
                    ))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static function (Builder $studentQuery) use ($like): void {
                                $studentQuery->withoutUnitScope()
                                    ->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('cohort_year_display')
                    ->label(__('academic.administrasi.academic_advisor.columns.entry_year'))
                    ->state(static fn (StudentSemesterStatus $record): string => $record->student !== null
                        ? (string) $record->student->getCohortYear()
                        : '-')
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label(__('academic.administrasi.academic_advisor.columns.status_short'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicAdvisorService::statusShortCode((string) $state))
                    ->badge()
                    ->color(static fn (mixed $state): string => match ((string) $state) {
                        StudentSemesterStatus::STATUS_ACTIVE => 'success',
                        StudentSemesterStatus::STATUS_LEAVE, StudentSemesterStatus::STATUS_DOUBLE_DEGREE, StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => 'info',
                        StudentSemesterStatus::STATUS_GRADUATED => 'primary',
                        StudentSemesterStatus::STATUS_DROPOUT, StudentSemesterStatus::STATUS_WITHDRAWN => 'danger',
                        default => 'warning',
                    })
                    ->alignCenter(),

                TextColumn::make('semester_number')
                    ->label(__('academic.administrasi.academic_advisor.columns.semester'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('semester_credits')
                    ->label(__('academic.administrasi.academic_advisor.columns.sks'))
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('max_credit_limit')
                    ->label(__('academic.administrasi.academic_advisor.columns.max_credits'))
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('total_credits')
                    ->label(__('academic.administrasi.academic_advisor.columns.total_sks'))
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('ips')
                    ->label(__('academic.administrasi.academic_advisor.columns.ips'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),

                TextColumn::make('ipk')
                    ->label(__('academic.administrasi.academic_advisor.columns.ipk_passed'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),

                IconColumn::make('is_krs_submitted')
                    ->label(__('academic.administrasi.academic_advisor.columns.krs_submitted'))
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('is_krs_approved')
                    ->label(__('academic.administrasi.academic_advisor.columns.krs_approved'))
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                TextColumn::make('advisor_display')
                    ->label(__('academic.administrasi.academic_advisor.columns.advisor'))
                    ->state(static fn (StudentSemesterStatus $record): string => app(AcademicAdvisorService::class)
                        ->formatAdvisorLabel($record->advisorEmployee))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('advisorEmployee', static function (Builder $empQuery) use ($like): void {
                                $empQuery->withoutUnitScope()
                                    ->where('nip', 'like', $like)
                                    ->orWhere('nidn', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                            });
                        },
                    )
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('student_activity_points')
                    ->label(__('academic.administrasi.academic_advisor.columns.activity_points'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2) : '')
                    ->placeholder('')
                    ->alignCenter(),

                TextColumn::make('advisor_sk_number')
                    ->label(__('academic.administrasi.academic_advisor.columns.sk_number'))
                    ->placeholder('')
                    ->wrap(),

                TextColumn::make('advisor_sk_date')
                    ->label(__('academic.administrasi.academic_advisor.columns.sk_date'))
                    ->date('d-m-Y')
                    ->placeholder('')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.administrasi.academic_advisor.filters.academic_period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit_key')
                    ->label(__('academic.administrasi.academic_advisor.filters.unit'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(SemesterStatusService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        if (! filled($unitKey)) {
                            return $query;
                        }

                        $programIds = app(SemesterStatusService::class)->resolveLeafStudyProgramIds($unitKey);

                        return $query->whereHas('student', static function (Builder $studentQuery) use ($programIds): void {
                            $studentQuery->withoutUnitScope()
                                ->when($programIds !== [], static fn (Builder $inner): Builder => $inner->whereIn('study_program_id', $programIds))
                                ->when($programIds === [], static fn (Builder $inner): Builder => $inner->whereRaw('1 = 0'));
                        });
                    }),

                SelectFilter::make('advisor_status')
                    ->label(__('academic.administrasi.academic_advisor.filters.advisor_status'))
                    ->options(static fn (): array => AcademicAdvisorService::advisorStatusFilterOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.filters.all_advisor_status'))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = is_string($data['value'] ?? null) ? $data['value'] : null;

                        if ($value === 'assigned') {
                            return $query->whereNotNull('advisor_employee_id');
                        }

                        if ($value === 'unassigned') {
                            return $query->whereNull('advisor_employee_id');
                        }

                        return $query;
                    }),

                SelectFilter::make('krs_status')
                    ->label(__('academic.administrasi.academic_advisor.filters.krs_status'))
                    ->options(static fn (): array => AcademicAdvisorService::krsStatusFilterOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.filters.all_krs_status'))
                    ->native(false),

                SelectFilter::make('entry_year')
                    ->label(__('academic.administrasi.academic_advisor.filters.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.filters.all_entry_years'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryYear = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryYear === '') {
                            return $query;
                        }

                        $yearInt = (int) $entryYear;

                        return $query->whereHas('student', static function (Builder $studentQuery) use ($entryYear, $yearInt): void {
                            $studentQuery->withoutUnitScope()->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                                $inner->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        });
                    }),

                SelectFilter::make('lecture_system_id')
                    ->label(__('academic.administrasi.academic_advisor.filters.lecture_system'))
                    ->options(static fn (): array => app(AcademicAdminReportService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.filters.all_lecture_systems'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $idRaw = $data['value'] ?? null;

                        if (! is_numeric($idRaw)) {
                            return $query;
                        }

                        $lectureSystemId = (int) $idRaw;
                        $lectureSystemName = Schema::hasTable('ref_learning_systems')
                            ? RefLearningSystem::query()->whereKey($lectureSystemId)->value('name')
                            : null;

                        return $query->whereHas('student', static function (Builder $studentQuery) use ($lectureSystemId, $lectureSystemName): void {
                            $studentQuery->withoutUnitScope()->where(static function (Builder $inner) use ($lectureSystemId, $lectureSystemName): void {
                                $inner->where('lecture_system_id', $lectureSystemId);
                                if (filled($lectureSystemName)) {
                                    $inner->orWhere('learning_system', $lectureSystemName);
                                }
                            });
                        });
                    }),

                SelectFilter::make('status')
                    ->label(__('academic.administrasi.academic_advisor.filters.semester_status'))
                    ->options(static fn (): array => SemesterStatusService::semesterStatusOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.filters.all_semester_statuses'))
                    ->native(false),

                SelectFilter::make('data_status')
                    ->label(__('academic.administrasi.academic_advisor.filters.data_status'))
                    ->options(static fn (): array => AcademicAdvisorService::dataStatusFilterOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.filters.all_data_statuses'))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return match ($value) {
                            'valid' => $query->where('is_akm_mismatched', false)->where('is_exceeding_study_limit', false),
                            'akm_mismatch' => $query->where('is_akm_mismatched', true),
                            'exceeding_limit' => $query->where('is_exceeding_study_limit', true),
                            default => $query,
                        };
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->recordActions([
                // 1. Cyan Eye: Detail -> StudentResource Kartu Rencana Studi (KRS) for the student & period in new tab
                Action::make('detail')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.academic_advisor.actions.detail'))
                    ->tooltip(__('academic.administrasi.academic_advisor.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (StudentSemesterStatus $record): string => StudentResource::getUrl(
                        'krs',
                        [
                            'record' => $record->student_id,
                            'period_id' => $record->ref_academic_period_id,
                        ],
                        panel: 'academic',
                    ))
                    ->openUrlInNewTab(),

                // 2. Indigo User: Biodata Singkat & Catatan Konsultasi (100% native Filament 5 form)
                self::makeShortBiodataRowAction(),

                // 3. Amber Edit: Compact modal editing Batas SKS, Pembimbing Akademik, No. SK, Tgl. SK
                self::makeInlineEditRowAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::makeSubmitKrsBulkAction(),
                    self::makeCancelSubmitKrsBulkAction(),
                    self::makeApproveKrsBulkAction(),
                    self::makeCancelApproveKrsBulkAction(),
                    self::makeSetAdvisorBulkAction(),
                ]),
            ])
            ->emptyStateHeading(__('academic.administrasi.academic_advisor.empty.table'));
    }

    /**
     * Row action 2 (Indigo User): Biodata Singkat & Catatan Konsultasi modal.
     */
    protected static function makeShortBiodataRowAction(): Action
    {
        return Action::make('biodataConsultations')
            ->label(__('academic.administrasi.academic_advisor.actions.short_biodata'))
            ->tooltip(__('academic.administrasi.academic_advisor.actions.short_biodata'))
            ->icon(Heroicon::OutlinedUser)
            ->color(Color::Indigo)
            ->button()
            ->hiddenLabel()
            ->size('sm')
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.biodata.heading'))
            ->modalWidth('3xl')
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.actions.save'))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.actions.close'))
            ->fillForm(static function (StudentSemesterStatus $record): array {
                $record->loadMissing(['student', 'consultations']);

                return [
                    'consultations' => $record->consultations
                        ->map(static fn (StudentConsultationNote $note): array => [
                            'id' => $note->getKey(),
                            'consultation_date' => $note->consultation_date?->format('Y-m-d'),
                            'notes' => (string) $note->notes,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->schema([
                Section::make(__('academic.administrasi.academic_advisor.modals.biodata.summary_section'))
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextEntry::make('student_nim')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.nim'))
                                    ->state(static fn (StudentSemesterStatus $record): string => (string) ($record->student?->nim ?? '-')),
                                TextEntry::make('student_email')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.email'))
                                    ->state(static fn (StudentSemesterStatus $record): string => (string) (
                                        $record->student?->email
                                        ?: $record->student?->campus_email
                                        ?: $record->student?->personal_email
                                        ?: '-'
                                    )),
                                TextEntry::make('student_name')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.student_name'))
                                    ->state(static fn (StudentSemesterStatus $record): string => (string) ($record->student?->full_name ?? '-')),
                                TextEntry::make('student_address')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.address'))
                                    ->state(static fn (StudentSemesterStatus $record): string => (string) (
                                        $record->student?->address
                                        ?: $record->student?->domicile_address
                                        ?: $record->student?->ktp_address
                                        ?: $record->student?->street_address
                                        ?: '-'
                                    )),
                                TextEntry::make('student_phone')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.phone'))
                                    ->state(static fn (StudentSemesterStatus $record): string => (string) (
                                        $record->student?->phone
                                        ?: $record->student?->mobile_phone
                                        ?: '-'
                                    )),
                            ]),
                    ]),

                Section::make(__('academic.administrasi.academic_advisor.modals.biodata.consultation_section'))
                    ->compact()
                    ->schema([
                        Repeater::make('consultations')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.administrasi.academic_advisor.modals.biodata.add_note'))
                            ->reorderable(false)
                            ->collapsible(false)
                            ->defaultItems(0)
                            ->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                Hidden::make('id'),
                                DatePicker::make('consultation_date')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.consultation_date'))
                                    ->displayFormat('d-m-Y')
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(1),
                                TextInput::make('notes')
                                    ->label(__('academic.administrasi.academic_advisor.modals.biodata.fields.advisor_notes'))
                                    ->required()
                                    ->maxLength(1000)
                                    ->columnSpan(2),
                            ]),
                    ]),
            ])
            ->action(static function (StudentSemesterStatus $record, array $data): void {
                app(AcademicAdvisorService::class)->syncConsultationNotes(
                    record: $record,
                    rows: is_array($data['consultations'] ?? null) ? $data['consultations'] : [],
                    userId: Auth::id(),
                );

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.academic_advisor.notifications.consultations_saved'))
                    ->send();
            });
    }

    /**
     * Row action 3 (Amber Edit): Edit Batas SKS, Pembimbing Akademik, No. SK, and Tgl. SK.
     */
    protected static function makeInlineEditRowAction(): Action
    {
        return Action::make('editAdvisorRow')
            ->label(__('academic.administrasi.academic_advisor.actions.edit'))
            ->tooltip(__('academic.administrasi.academic_advisor.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->button()
            ->hiddenLabel()
            ->size('sm')
            ->visible(static fn (): bool => self::canManage())
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.edit.heading'))
            ->modalWidth('xl')
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.actions.save'))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.actions.cancel'))
            ->fillForm(static fn (StudentSemesterStatus $record): array => [
                'max_credit_limit' => (int) $record->max_credit_limit,
                'advisor_employee_id' => $record->advisor_employee_id,
                'advisor_sk_number' => $record->advisor_sk_number,
                'advisor_sk_date' => $record->advisor_sk_date?->format('Y-m-d'),
            ])
            ->schema([
                TextInput::make('max_credit_limit')
                    ->label(__('academic.administrasi.academic_advisor.fields.max_credits'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(30)
                    ->required(),

                Select::make('advisor_employee_id')
                    ->label(__('academic.administrasi.academic_advisor.fields.advisor'))
                    ->options(static fn (): array => app(AcademicAdvisorService::class)->getActiveLecturerOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.placeholders.search_lecturer'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                TextInput::make('advisor_sk_number')
                    ->label(__('academic.administrasi.academic_advisor.fields.sk_number'))
                    ->placeholder(__('academic.administrasi.academic_advisor.placeholders.sk_number'))
                    ->maxLength(100)
                    ->nullable(),

                DatePicker::make('advisor_sk_date')
                    ->label(__('academic.administrasi.academic_advisor.fields.sk_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->placeholder(__('academic.administrasi.academic_advisor.placeholders.sk_date'))
                    ->nullable(),
            ])
            ->action(static function (StudentSemesterStatus $record, array $data): void {
                app(AcademicAdvisorService::class)->updateRowInline($record, $data);

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.academic_advisor.notifications.row_updated'))
                    ->send();
            });
    }

    /**
     * Bulk action 1: Ajukan KRS (zero-recursion scalar ID pattern).
     */
    protected static function makeSubmitKrsBulkAction(): BulkAction
    {
        return BulkAction::make('submitKrs')
            ->label(__('academic.administrasi.academic_advisor.bulk_actions.submit_krs'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('info')
            ->visible(static fn (): bool => self::canManage())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.confirm.heading'))
            ->modalDescription(__('academic.administrasi.academic_advisor.modals.confirm.submit_krs'))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.confirm_button'))
            ->action(static function (Collection $records): void {
                $ids = $records->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
                $result = app(AcademicAdvisorService::class)->bulkSubmitKrs($ids);

                $notification = Notification::make()
                    ->color($result['updated'] > 0 && $result['blocked_by_program'] === 0 ? 'success' : 'warning')
                    ->title(__('academic.administrasi.academic_advisor.notifications.submit_krs', [
                        'updated' => $result['updated'],
                        'skipped' => $result['skipped'],
                    ]));

                if ($result['blocked_by_program'] > 0) {
                    $notification->body(__('academic.administrasi.academic_advisor.bottom_notice'));
                }

                $notification->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Bulk action 2: Batalkan Pengajuan KRS (zero-recursion scalar ID pattern).
     */
    protected static function makeCancelSubmitKrsBulkAction(): BulkAction
    {
        return BulkAction::make('cancelSubmitKrs')
            ->label(__('academic.administrasi.academic_advisor.bulk_actions.cancel_submit_krs'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(static fn (): bool => self::canManage())
            ->requiresConfirmation()
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.confirm.heading'))
            ->modalDescription(__('academic.administrasi.academic_advisor.modals.confirm.cancel_submit_krs'))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.confirm_button'))
            ->action(static function (Collection $records): void {
                $ids = $records->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
                $result = app(AcademicAdvisorService::class)->bulkCancelSubmitKrs($ids);

                Notification::make()
                    ->color($result['updated'] > 0 ? 'success' : 'warning')
                    ->title(__('academic.administrasi.academic_advisor.notifications.cancel_submit_krs', [
                        'updated' => $result['updated'],
                        'skipped' => $result['skipped'],
                    ]))
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Bulk action 3: Setujui KRS (zero-recursion scalar ID pattern).
     */
    protected static function makeApproveKrsBulkAction(): BulkAction
    {
        return BulkAction::make('approveKrs')
            ->label(__('academic.administrasi.academic_advisor.bulk_actions.approve_krs'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(static fn (): bool => self::canManage())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.confirm.heading'))
            ->modalDescription(__('academic.administrasi.academic_advisor.modals.confirm.approve_krs'))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.confirm_button'))
            ->action(static function (Collection $records): void {
                $ids = $records->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
                $result = app(AcademicAdvisorService::class)->bulkApproveKrs($ids);

                $notification = Notification::make()
                    ->color($result['updated'] > 0 && $result['blocked_by_program'] === 0 ? 'success' : 'warning')
                    ->title(__('academic.administrasi.academic_advisor.notifications.approve_krs', [
                        'updated' => $result['updated'],
                        'skipped' => $result['skipped'],
                    ]));

                if ($result['blocked_by_program'] > 0) {
                    $notification->body(__('academic.administrasi.academic_advisor.bottom_notice'));
                }

                $notification->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Bulk action 4: Batalkan KRS (zero-recursion scalar ID pattern).
     */
    protected static function makeCancelApproveKrsBulkAction(): BulkAction
    {
        return BulkAction::make('cancelApproveKrs')
            ->label(__('academic.administrasi.academic_advisor.bulk_actions.cancel_approve_krs'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(static fn (): bool => self::canManage())
            ->requiresConfirmation()
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.confirm.heading'))
            ->modalDescription(__('academic.administrasi.academic_advisor.modals.confirm.cancel_approve_krs'))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.modals.confirm.confirm_button'))
            ->action(static function (Collection $records): void {
                $ids = $records->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
                $result = app(AcademicAdvisorService::class)->bulkCancelApproveKrs($ids);

                Notification::make()
                    ->color($result['updated'] > 0 ? 'success' : 'warning')
                    ->title(__('academic.administrasi.academic_advisor.notifications.cancel_approve_krs', [
                        'updated' => $result['updated'],
                        'skipped' => $result['skipped'],
                    ]))
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Bulk action 5: Set Pembimbing Akademik (Dosen*, Nomor SK, Tanggal SK)
     * using the zero-recursion scalar ID pattern.
     */
    protected static function makeSetAdvisorBulkAction(): BulkAction
    {
        return BulkAction::make('setAcademicAdvisor')
            ->label(__('academic.administrasi.academic_advisor.bulk_actions.set_advisor'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('primary')
            ->visible(static fn (): bool => self::canManage())
            ->modalHeading(__('academic.administrasi.academic_advisor.modals.set_advisor.heading'))
            ->modalWidth('xl')
            ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.bulk_actions.set_advisor'))
            ->modalSubmitAction(static fn (Action $action): Action => $action
                ->color('success')
                ->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.actions.cancel'))
            ->fillForm(static fn (Collection $records): array => [
                'selected_ids' => $records
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all(),
                'employee_id' => null,
                'advisor_sk_number' => null,
                'advisor_sk_date' => null,
            ])
            ->schema([
                Hidden::make('selected_ids'),

                Select::make('employee_id')
                    ->label(__('academic.administrasi.academic_advisor.fields.lecturer'))
                    ->options(static fn (): array => app(AcademicAdvisorService::class)->getActiveLecturerOptions())
                    ->placeholder(__('academic.administrasi.academic_advisor.placeholders.search_lecturer'))
                    ->searchable()
                    ->native(false)
                    ->required(),

                TextInput::make('advisor_sk_number')
                    ->label(__('academic.administrasi.academic_advisor.fields.sk_number_full'))
                    ->placeholder(__('academic.administrasi.academic_advisor.placeholders.sk_number'))
                    ->maxLength(100)
                    ->nullable(),

                DatePicker::make('advisor_sk_date')
                    ->label(__('academic.administrasi.academic_advisor.fields.sk_date_full'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->placeholder(__('academic.administrasi.academic_advisor.placeholders.sk_date'))
                    ->nullable(),
            ])
            ->action(static function (Collection $records, array $data): void {
                $ids = $records->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
                $updated = app(AcademicAdvisorService::class)->bulkAssignAdvisor(
                    ids: $ids,
                    employeeId: (int) $data['employee_id'],
                    skNumber: filled($data['advisor_sk_number'] ?? null) ? (string) $data['advisor_sk_number'] : null,
                    skDate: filled($data['advisor_sk_date'] ?? null) ? (string) $data['advisor_sk_date'] : null,
                );

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.academic_advisor.notifications.advisor_assigned', ['count' => $updated]))
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicAdvisors::route('/'),
        ];
    }
}
