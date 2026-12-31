<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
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
     * Read-only native Filament 5 Table listing advised students with disabled placeholder actions.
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
                    ->disabled()
                    ->tooltip(__('class_projection.disabled_tooltip')),

                Action::make('transfer_advisor')
                    ->label(__('class_projection.advisor_page.actions.transfer_advisor'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('warning')
                    ->disabled()
                    ->tooltip(__('class_projection.disabled_tooltip')),

                Action::make('delete_students')
                    ->label(__('class_projection.advisor_page.actions.delete_students'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->disabled()
                    ->tooltip(__('class_projection.disabled_tooltip')),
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
            ->recordActionsColumnLabel(__('class_projection.advisor_page.cols.delete'))
            ->recordActions([
                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->disabled()
                    ->tooltip(__('class_projection.disabled_tooltip')),
            ])
            ->emptyStateHeading(__('class_projection.advisor_page.empty_heading'))
            ->emptyStateDescription(__('class_projection.advisor_page.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedUserGroup);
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
