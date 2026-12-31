<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\AcademicAdvisorService;
use App\Services\Academic\StudyProgramSettingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group as SchemaGroup;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DbSchema;

/**
 * Read-only SIM Akademik (/academic) Pembimbing Akademik page (slug: set-dpa,
 * unregistered from sidebar to preserve locked navigation structure).
 * Displays advised students filtered by Periode, Program Studi, and Dosen,
 * with disabled placeholder buttons for Tambah Mahasiswa, Pindah DPA, Hapus Mahasiswa, and row Hapus.
 *
 * @property-read Schema $form
 */
class AcademicAdvisorPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $slug = 'set-dpa';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.academic-advisor';

    /**
     * Live top filter state (period_id, unit_key, lecturer_id).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function getTitle(): string|Htmlable
    {
        return __('class_projection.advisor_page.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('class_projection.advisor_page.subheading');
    }

    public static function canAccess(): bool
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

    /**
     * Initialize reactive top filters from query params or defaults.
     */
    public function mount(): void
    {
        $unitService = app(StudyProgramSettingService::class);
        $periodOptions = $unitService->buildPeriodOptions();
        $unitOptions = $unitService->buildUnitFilterOptions();
        $lecturerOptions = $this->buildLecturerOptions();

        $queryPeriod = request()->query('period_id') ?? request()->query('academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $unitService->resolveDefaultPeriodId();

        $firstUnitKey = array_key_first($unitOptions);
        $queryUnit = request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : (is_string($firstUnitKey) ? $firstUnitKey : '');

        $firstLecturerId = array_key_first($lecturerOptions);
        $queryLecturer = request()->query('lecturer_id');
        $lecturerId = is_numeric($queryLecturer) && array_key_exists((int) $queryLecturer, $lecturerOptions)
            ? (int) $queryLecturer
            : (is_int($firstLecturerId) ? $firstLecturerId : null);

        $this->form->fill([
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'lecturer_id' => $lecturerId,
        ]);
    }

    /**
     * Top 2-column native Filament 5 filter card (Left: Periode + Dosen; Right: Program Studi).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()
                    ->compact()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        SchemaGroup::make([
                            Select::make('period_id')
                                ->label(__('class_projection.advisor_page.filters.period'))
                                ->options(static fn (): array => app(StudyProgramSettingService::class)->buildPeriodOptions())
                                ->searchable()
                                ->native(false)
                                ->live()
                                ->afterStateUpdated(fn () => $this->resetTable()),

                            Select::make('lecturer_id')
                                ->label(__('class_projection.advisor_page.filters.lecturer'))
                                ->options(fn (): array => $this->buildLecturerOptions())
                                ->placeholder(__('class_projection.advisor_page.filters.all_lecturers'))
                                ->searchable()
                                ->native(false)
                                ->nullable()
                                ->live()
                                ->afterStateUpdated(fn () => $this->resetTable()),
                        ]),

                        Select::make('unit_key')
                            ->label(__('class_projection.advisor_page.filters.study_program'))
                            ->options(static fn (): array => app(StudyProgramSettingService::class)->buildUnitFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->resetTable()),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table listing advised students with active + Tambah Mahasiswa, Pindah DPA,
     * BulkActionGroup Hapus Mahasiswa (unassign-only), and compact row ActionGroup toolbox.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->buildAdvisedStudentsQuery())
            ->searchPlaceholder(__('class_projection.advisor_page.search_placeholder'))
            ->headerActions([
                Action::make('add_student')
                    ->label(__('class_projection.advisor_page.actions.add_student'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('primary')
                    ->disabled(fn (): bool => $this->resolvedLecturerId() === null)
                    ->modalHeading(__('class_projection.advisor_page.add_modal.heading'))
                    ->modalDescription(fn (): string => __('class_projection.advisor_page.add_modal.subtitle', [
                        'lecturer' => $this->resolvedLecturerName(),
                        'period' => $this->resolvedPeriodName(),
                    ]))
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel(__('class_projection.advisor_page.add_modal.submit'))
                    ->modalCancelActionLabel(__('class_projection.advisor_page.add_modal.cancel'))
                    ->schema([
                        Select::make('student_ids')
                            ->label(__('class_projection.advisor_page.add_modal.students_label'))
                            ->placeholder(__('class_projection.advisor_page.add_modal.students_placeholder'))
                            ->helperText(__('class_projection.advisor_page.add_modal.students_helper'))
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(fn (): array => app(AcademicAdvisorService::class)->buildAssignableStudentOptions(
                                academicPeriodId: $this->resolvedPeriodId(),
                                currentAdvisorId: $this->resolvedLecturerId(),
                                scopedProdiIds: $this->resolveScopedProdiIds($this->resolvedUnitKey()),
                            ))
                            ->getSearchResultsUsing(fn (string $search): array => app(AcademicAdvisorService::class)->buildAssignableStudentOptions(
                                academicPeriodId: $this->resolvedPeriodId(),
                                currentAdvisorId: $this->resolvedLecturerId(),
                                scopedProdiIds: $this->resolveScopedProdiIds($this->resolvedUnitKey()),
                                search: $search,
                            )),
                    ])
                    ->action(function (array $data): void {
                        $periodId = $this->resolvedPeriodId();
                        $lecturerId = $this->resolvedLecturerId();
                        $ids = (array) ($data['student_ids'] ?? []);

                        if ($periodId <= 0 || $lecturerId === null || $ids === []) {
                            Notification::make()
                                ->warning()
                                ->title(__('class_projection.advisor_page.add_modal.empty_warning'))
                                ->send();

                            return;
                        }

                        $count = app(AcademicAdvisorService::class)->assignStudents($periodId, $lecturerId, $ids);
                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('class_projection.advisor_page.add_modal.success', ['count' => $count]))
                            ->send();
                    }),

                Action::make('transfer_advisor')
                    ->label(__('class_projection.advisor_page.actions.transfer_advisor'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->disabled(fn (): bool => $this->resolvedLecturerId() === null)
                    ->modalHeading(__('class_projection.advisor_page.transfer_modal.heading'))
                    ->modalDescription(fn (): string => $this->buildTransferScopeDescription())
                    ->modalWidth('md')
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->label(__('class_projection.advisor_page.transfer_modal.submit'))
                        ->color('warning')
                        ->icon(Heroicon::OutlinedPencilSquare))
                    ->modalCancelAction(static fn (Action $action): Action => $action
                        ->label(__('class_projection.advisor_page.transfer_modal.cancel'))
                        ->color('gray')
                        ->icon(Heroicon::OutlinedXMark))
                    ->schema([
                        Select::make('target_advisor_id')
                            ->label(__('class_projection.advisor_page.transfer_modal.target_label'))
                            ->placeholder(__('class_projection.advisor_page.transfer_modal.target_placeholder'))
                            ->options(fn (): array => $this->buildTargetLecturerOptions())
                            ->searchable()
                            ->native(false)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $periodId = $this->resolvedPeriodId();
                        $sourceId = $this->resolvedLecturerId();
                        $targetId = is_numeric($data['target_advisor_id'] ?? null) ? (int) $data['target_advisor_id'] : 0;

                        if ($periodId <= 0 || $sourceId === null || $targetId <= 0) {
                            return;
                        }

                        if ($sourceId === $targetId) {
                            Notification::make()
                                ->danger()
                                ->title(__('class_projection.advisor_page.transfer_modal.same_advisor_error'))
                                ->send();

                            return;
                        }

                        $selectedIds = array_values(array_filter(
                            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, (array) $this->selectedTableRecords),
                            static fn (int $id): bool => $id > 0,
                        ));

                        $count = app(AcademicAdvisorService::class)->transferStudents(
                            academicPeriodId: $periodId,
                            sourceAdvisorId: $sourceId,
                            targetAdvisorId: $targetId,
                            recordIds: $selectedIds,
                            scopedProdiIds: $this->resolveScopedProdiIds($this->resolvedUnitKey()),
                        );

                        if ($count === 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('class_projection.advisor_page.transfer_modal.empty_warning'))
                                ->send();

                            return;
                        }

                        $targetLecturer = Lecturer::query()->withoutUnitScope()->find($targetId);
                        $targetName = $targetLecturer instanceof Lecturer
                            ? $targetLecturer->full_name_with_titles
                            : '#'.$targetId;

                        $this->deselectAllTableRecords();
                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('class_projection.advisor_page.transfer_modal.success', [
                                'count' => $count,
                                'target' => $targetName,
                            ]))
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('unassign_students')
                        ->label(__('class_projection.advisor_page.actions.delete_students'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                        ->modalIconColor('danger')
                        ->modalHeading(__('class_projection.advisor_page.unassign_modal.bulk_heading'))
                        ->modalDescription(__('class_projection.advisor_page.unassign_modal.bulk_description'))
                        ->modalSubmitActionLabel(__('class_projection.advisor_page.unassign_modal.submit'))
                        ->modalCancelActionLabel(__('class_projection.advisor_page.unassign_modal.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $ids = $records->modelKeys();
                            $count = app(AcademicAdvisorService::class)->unassignStudents($this->resolvedPeriodId(), $ids);
                            $this->resetTable();

                            Notification::make()
                                ->success()
                                ->title(__('class_projection.advisor_page.unassign_modal.success', ['count' => $count]))
                                ->send();
                        }),
                ]),
            ])
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('class_projection.advisor_page.cols.nim'))
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('student.full_name')
                    ->label(__('class_projection.advisor_page.cols.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('student.studyProgram.name')
                    ->label(__('class_projection.advisor_page.cols.prodi'))
                    ->formatStateUsing(static function (StudentSemesterStatus $record): string {
                        $prodi = $record->student?->studyProgram;
                        if (! $prodi instanceof StudyProgram) {
                            return '-';
                        }

                        return filled($prodi->degree_level)
                            ? sprintf('%s · %s', $prodi->degree_level, $prodi->name)
                            : (string) $prodi->name;
                    })
                    ->wrap(),

                TextColumn::make('student.cohort_year')
                    ->label(__('class_projection.advisor_page.cols.cohort'))
                    ->formatStateUsing(static function (StudentSemesterStatus $record): string {
                        $cohort = $record->student?->cohort_year;
                        if (filled($cohort)) {
                            return (string) $cohort;
                        }
                        $entryCode = (string) ($record->student?->entry_period_code ?? '');

                        return strlen($entryCode) >= 4 ? substr($entryCode, 0, 4) : '-';
                    })
                    ->alignCenter(),

                TextColumn::make('semester_number')
                    ->label(__('class_projection.advisor_page.cols.semester'))
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label(__('class_projection.advisor_page.cols.status'))
                    ->formatStateUsing(static function (mixed $state): string {
                        $val = $state instanceof BackedEnum ? (string) $state->value : (string) $state;

                        return match ($val) {
                            StudentSemesterStatus::STATUS_ACTIVE => __('krs_preparation.modal.mahasiswa.akm_active'),
                            StudentSemesterStatus::STATUS_LEAVE => __('krs_preparation.modal.mahasiswa.akm_leave'),
                            default => __('krs_preparation.modal.mahasiswa.akm_inactive'),
                        };
                    })
                    ->badge()
                    ->color(static function (mixed $state): string {
                        $val = $state instanceof BackedEnum ? (string) $state->value : (string) $state;

                        return match ($val) {
                            StudentSemesterStatus::STATUS_ACTIVE => 'success',
                            StudentSemesterStatus::STATUS_LEAVE => 'warning',
                            default => 'gray',
                        };
                    })
                    ->alignCenter(),

                TextColumn::make('advisor_display')
                    ->label(__('class_projection.advisor_page.cols.advisor'))
                    ->state(static function (StudentSemesterStatus $record): string {
                        $advisor = $record->advisorEmployee ?? $record->student?->advisorLecturer;
                        if ($advisor instanceof Lecturer) {
                            return $advisor->full_name_with_titles;
                        }

                        return filled($record->notes) ? (string) $record->notes : '-';
                    })
                    ->wrap(),
            ])
            ->recordActionsColumnLabel(__('class_projection.advisor_page.cols.actions'))
            ->recordActions([
                ActionGroup::make([
                    Action::make('unassign')
                        ->label(__('class_projection.advisor_page.actions.unassign_row'))
                        ->color('danger')
                        ->icon(Heroicon::OutlinedTrash)
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                        ->modalIconColor('danger')
                        ->modalHeading(__('class_projection.advisor_page.unassign_modal.row_heading'))
                        ->modalDescription(__('class_projection.advisor_page.unassign_modal.row_description'))
                        ->modalSubmitActionLabel(__('class_projection.advisor_page.unassign_modal.submit'))
                        ->modalCancelActionLabel(__('class_projection.advisor_page.unassign_modal.cancel'))
                        ->action(function (StudentSemesterStatus $record): void {
                            $count = app(AcademicAdvisorService::class)->unassignStudents(
                                $this->resolvedPeriodId(),
                                [(int) $record->getKey()],
                            );
                            $this->resetTable();

                            Notification::make()
                                ->success()
                                ->title(__('class_projection.advisor_page.unassign_modal.success', ['count' => $count]))
                                ->send();
                        }),
                ])
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('gray')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->tooltip(__('class_projection.advisor_page.cols.actions')),
            ])
            ->emptyStateHeading(__('class_projection.advisor_page.empty_heading'))
            ->emptyStateDescription(__('class_projection.advisor_page.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedUserGroup);
    }

    /**
     * Build target lecturer dropdown options excluding the currently selected source lecturer.
     *
     * @return array<int, string>
     */
    public function buildTargetLecturerOptions(): array
    {
        $options = $this->buildLecturerOptions();
        $sourceId = $this->resolvedLecturerId();

        if ($sourceId !== null) {
            unset($options[$sourceId]);
        }

        return $options;
    }

    /**
     * Build context description for Pemindahan DPA modal showing selected vs all advised students.
     */
    private function buildTransferScopeDescription(): string
    {
        $selectedCount = count(array_filter(
            (array) $this->selectedTableRecords,
            static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0,
        ));
        $lecturerName = $this->resolvedLecturerName();

        if ($selectedCount > 0) {
            return __('class_projection.advisor_page.transfer_modal.scope_selected', [
                'count' => $selectedCount,
                'lecturer' => $lecturerName,
            ]);
        }

        $totalMatching = $this->buildAdvisedStudentsQuery()->count();
        if ($totalMatching === 0) {
            return __('class_projection.advisor_page.transfer_modal.scope_empty');
        }

        return __('class_projection.advisor_page.transfer_modal.scope_all', [
            'count' => $totalMatching,
            'lecturer' => $lecturerName,
        ]);
    }

    private function resolvedPeriodId(): int
    {
        return is_numeric($this->data['period_id'] ?? null) ? (int) $this->data['period_id'] : 0;
    }

    private function resolvedLecturerId(): ?int
    {
        return is_numeric($this->data['lecturer_id'] ?? null) && (int) $this->data['lecturer_id'] > 0
            ? (int) $this->data['lecturer_id']
            : null;
    }

    private function resolvedUnitKey(): string
    {
        return filled($this->data['unit_key'] ?? null) ? (string) $this->data['unit_key'] : '';
    }

    private function resolvedLecturerName(): string
    {
        $id = $this->resolvedLecturerId();
        if ($id === null) {
            return '-';
        }

        $lecturer = Lecturer::query()->withoutUnitScope()->find($id);

        return $lecturer instanceof Lecturer ? $lecturer->full_name_with_titles : ('#'.$id);
    }

    private function resolvedPeriodName(): string
    {
        $id = $this->resolvedPeriodId();
        if ($id <= 0 || ! DbSchema::hasTable('ref_academic_periods')) {
            return '-';
        }

        $period = AcademicPeriod::query()->find($id);

        return $period instanceof AcademicPeriod ? (string) $period->name : ('#'.$id);
    }

    /**
     * Build searchable lecturer dropdown options formatted "{NIDN/NIP} - {Full Name}".
     *
     * @return array<int, string>
     */
    public function buildLecturerOptions(): array
    {
        if (! DbSchema::hasTable('academic_lecturers')) {
            return [];
        }

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'nidn', 'nip', 'full_name', 'front_title', 'back_title']);

        $options = [];
        foreach ($lecturers as $lecturer) {
            $identifier = filled($lecturer->nidn)
                ? (string) $lecturer->nidn
                : (filled($lecturer->nip) ? (string) $lecturer->nip : (string) $lecturer->getKey());

            $options[(int) $lecturer->getKey()] = sprintf('%s - %s', $identifier, $lecturer->full_name_with_titles);
        }

        return $options;
    }

    /**
     * Build SQLite + MySQL compatible Eloquent query for advised students under active filters.
     *
     * @return Builder<StudentSemesterStatus>
     */
    private function buildAdvisedStudentsQuery(): Builder
    {
        if (
            ! DbSchema::hasTable('student_semester_statuses')
            || ! DbSchema::hasTable('academic_students')
        ) {
            return StudentSemesterStatus::query()->whereRaw('1 = 0');
        }

        $periodId = is_numeric($this->data['period_id'] ?? null) ? (int) $this->data['period_id'] : 0;
        $lecturerId = is_numeric($this->data['lecturer_id'] ?? null) ? (int) $this->data['lecturer_id'] : null;
        $unitKey = filled($this->data['unit_key'] ?? null) ? (string) $this->data['unit_key'] : '';

        if ($periodId <= 0 || $lecturerId === null || $lecturerId <= 0) {
            return StudentSemesterStatus::query()->whereRaw('1 = 0');
        }

        $hasAdvisorEmployeeCol = DbSchema::hasColumn('student_semester_statuses', 'advisor_employee_id');
        $hasStudentAdvLecCol = DbSchema::hasColumn('academic_students', 'advisor_lecturer_id');
        $hasStudentAcadAdvCol = DbSchema::hasColumn('academic_students', 'academic_advisor_id');

        $scopedProdiIds = $this->resolveScopedProdiIds($unitKey);

        $query = StudentSemesterStatus::query()
            ->with(['student.studyProgram', 'student.advisorLecturer', 'advisorEmployee'])
            ->where('student_semester_statuses.ref_academic_period_id', $periodId)
            ->whereHas('student', static function (Builder $studentQuery) use ($scopedProdiIds): void {
                if ($scopedProdiIds !== null) {
                    if ($scopedProdiIds === []) {
                        $studentQuery->whereRaw('1 = 0');
                    } else {
                        $studentQuery->whereIn('study_program_id', $scopedProdiIds);
                    }
                }
            })
            ->where(static function (Builder $advisorFilter) use (
                $lecturerId,
                $hasAdvisorEmployeeCol,
                $hasStudentAdvLecCol,
                $hasStudentAcadAdvCol,
            ): void {
                $applied = false;
                if ($hasAdvisorEmployeeCol) {
                    $advisorFilter->where('student_semester_statuses.advisor_employee_id', $lecturerId);
                    $applied = true;
                }

                if ($hasStudentAdvLecCol || $hasStudentAcadAdvCol) {
                    $method = $applied ? 'orWhereHas' : 'whereHas';
                    $advisorFilter->{$method}('student', static function (Builder $sq) use ($lecturerId, $hasStudentAdvLecCol, $hasStudentAcadAdvCol): void {
                        $sq->where(static function (Builder $inner) use ($lecturerId, $hasStudentAdvLecCol, $hasStudentAcadAdvCol): void {
                            if ($hasStudentAdvLecCol) {
                                $inner->where('advisor_lecturer_id', $lecturerId);
                            }
                            if ($hasStudentAcadAdvCol) {
                                $hasStudentAdvLecCol
                                    ? $inner->orWhere('academic_advisor_id', $lecturerId)
                                    : $inner->where('academic_advisor_id', $lecturerId);
                            }
                        });
                    });
                    $applied = true;
                }

                if (! $applied) {
                    $advisorFilter->whereRaw('1 = 0');
                }
            });

        return $query->orderBy('student_semester_statuses.id');
    }

    /**
     * Resolve StudyProgram IDs matching a StudyProgramSettingService hierarchical unit_key.
     *
     * @return list<int>|null Null means all study programs (university scope).
     */
    private function resolveScopedProdiIds(string $unitKey): ?array
    {
        if ($unitKey === '' || ! str_contains($unitKey, ':')) {
            return null;
        }

        [$unitType, $rawId] = explode(':', $unitKey, 2);
        $unitId = (int) $rawId;

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId > 0) {
            return [$unitId];
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId > 0 && DbSchema::hasTable('ref_study_programs')) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return null;
    }
}
