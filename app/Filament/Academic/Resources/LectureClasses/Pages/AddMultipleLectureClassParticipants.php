<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\LectureClass;
use App\Models\Academic\Student;
use App\Models\Reference\RefLearningSystem;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\StudyProgramSettingService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Dedicated multi-add page under LectureClassResource:
 * Tambah Peserta Kelas ({record}/peserta-kelas/tambah-banyak).
 *
 * Keeps left record sub-navigation with Peserta Kelas active, renders a collapsible
 * 6-field Filter section (Periode Masuk, Unit, Sistem Kuliah, Kurikulum, Kelas/Kelompok,
 * Mahasiswa) with Simpan Filter button, and a selectable student table with a bulk
 * Tambah Peserta action that adds chosen students and returns to Peserta Kelas.
 */
class AddMultipleLectureClassParticipants extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.add-multiple-lecture-class-participants';

    /**
     * Live filter form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [];

    /**
     * Applied filter values used to scope the selectable student table.
     *
     * @var array<string, mixed>
     */
    public array $appliedFilters = [];

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string
    {
        return __('academic.class_data.class_participants.multi_add_title');
    }

    public function getSubheading(): ?string
    {
        return __('academic.class_data.class_participants.multi_add_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_participants.multi_add_title');
    }

    /**
     * Authorize access using the parent LectureClassResource edit policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var LectureClass $class */
        $class = $this->record;

        $defaults = [
            'entry_year' => (string) ($class->curriculum_year ?: '2026'),
            'unit_key' => $class->study_program_id !== null
                ? StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    (int) $class->study_program_id,
                )
                : app(LectureClassService::class)->resolveDefaultProdiFilterKey(),
            'lecture_system_id' => $class->lecture_system_id !== null ? (int) $class->lecture_system_id : null,
            'curriculum_year' => (string) ($class->curriculum_year ?: '2026'),
            'student_class_id' => null,
            'search_student' => '',
        ];

        $this->appliedFilters = $defaults;
        $this->form->fill($defaults);
        $this->refreshSummary();
    }

    /**
     * Apply the 6-field filter form values to the student table.
     */
    public function applyFilters(): void
    {
        $state = $this->form->getState();

        $this->appliedFilters = [
            'entry_year' => is_string($state['entry_year'] ?? null) && $state['entry_year'] !== ''
                ? $state['entry_year']
                : null,
            'unit_key' => is_string($state['unit_key'] ?? null) && $state['unit_key'] !== ''
                ? $state['unit_key']
                : null,
            'lecture_system_id' => is_numeric($state['lecture_system_id'] ?? null)
                ? (int) $state['lecture_system_id']
                : null,
            'curriculum_year' => is_string($state['curriculum_year'] ?? null) && $state['curriculum_year'] !== ''
                ? $state['curriculum_year']
                : null,
            'student_class_id' => is_numeric($state['student_class_id'] ?? null)
                ? (int) $state['student_class_id']
                : null,
            'search_student' => trim((string) ($state['search_student'] ?? '')),
        ];

        $this->resetTable();
    }

    /**
     * Register header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToParticipants')
                ->label(__('academic.class_data.class_participants.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => LectureClassResource::getUrl('participants', ['record' => $this->record])),
        ];
    }

    /**
     * Collapsible 6-field Filter section (2 columns x 3 rows) with amber Simpan Filter button.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->components([
                Section::make(__('academic.class_data.class_participants.filters.section_title'))
                    ->icon(Heroicon::OutlinedFunnel)
                    ->iconColor('warning')
                    ->collapsible()
                    ->compact()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('entry_year')
                            ->label(__('academic.class_data.class_participants.filters.entry_year'))
                            ->placeholder(__('academic.class_data.class_participants.filters.all_option'))
                            ->options(static fn (): array => app(LectureClassRosterService::class)->getEntryYearOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        Select::make('unit_key')
                            ->label(__('academic.class_data.class_participants.filters.unit'))
                            ->placeholder(__('academic.class_data.class_participants.filters.all_option'))
                            ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        Select::make('lecture_system_id')
                            ->label(__('academic.class_data.class_participants.filters.lecture_system'))
                            ->placeholder(__('academic.class_data.class_participants.filters.all_option'))
                            ->options(static fn (): array => app(LectureClassService::class)->getLectureSystemOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        Select::make('curriculum_year')
                            ->label(__('academic.class_data.class_participants.filters.curriculum_year'))
                            ->placeholder(__('academic.class_data.class_participants.filters.all_option'))
                            ->options(static fn (): array => app(LectureClassService::class)->getCurriculumYearOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        Select::make('student_class_id')
                            ->label(__('academic.class_data.class_participants.filters.student_class'))
                            ->placeholder(__('academic.class_data.class_participants.filters.all_option'))
                            ->options(static fn (): array => app(LectureClassService::class)->getStudentClassOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        TextInput::make('search_student')
                            ->label(__('academic.class_data.class_participants.filters.student'))
                            ->placeholder(__('academic.class_data.class_participants.filters.student_placeholder'))
                            ->maxLength(100),

                        Actions::make([
                            Action::make('saveFilter')
                                ->label(__('academic.class_data.class_participants.actions.save_filter'))
                                ->icon(Heroicon::OutlinedFunnel)
                                ->color('warning')
                                ->action(fn () => $this->applyFilters()),
                        ])->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Selectable student table excluding students already enrolled in this LectureClass.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->buildFilteredStudentsQuery())
            ->defaultSort('nim', 'asc')
            ->columns([
                TextColumn::make('nim')
                    ->label(__('academic.class_data.class_participants.columns.nim'))
                    ->sortable()
                    ->searchable()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-family: monospace; font-weight: 600;']),

                TextColumn::make('full_name')
                    ->label(__('academic.class_data.class_participants.columns.name'))
                    ->sortable()
                    ->searchable()
                    ->wrap(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.class_data.class_participants.columns.study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('class_group_display')
                    ->label(__('academic.class_data.class_participants.columns.group'))
                    ->alignCenter()
                    ->state(static fn (Student $record): string => (string) (
                        $record->studentClass?->name
                        ?? $record->class_group
                        ?? '-'
                    ))
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('semester_credits')
                    ->label(__('academic.class_data.class_participants.columns.semester_credits'))
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('total_credits')
                    ->label(__('academic.class_data.class_participants.columns.total_credits'))
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('current_semester')
                    ->label(__('academic.class_data.class_participants.columns.semester'))
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
            ])
            ->toolbarActions([
                BulkAction::make('addSelectedParticipants')
                    ->label(__('academic.class_data.class_participants.actions.add_selected_participants'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('success')
                    ->action(function (Collection $records): void {
                        /** @var LectureClass $class */
                        $class = $this->record;

                        $studentIds = $records
                            ->pluck('id')
                            ->map(static fn (mixed $id): int => (int) $id)
                            ->filter(static fn (int $id): bool => $id > 0)
                            ->values()
                            ->all();

                        $result = app(LectureClassRosterService::class)->addStudentsToClass($class, $studentIds);

                        $hasSkipped = $result['skipped_existing'] > 0 || $result['skipped_capacity'] > 0;

                        Notification::make()
                            ->color($result['added'] > 0 ? ($hasSkipped ? 'warning' : 'success') : 'danger')
                            ->title($result['added'] > 0
                                ? ($hasSkipped
                                    ? __('academic.class_data.class_participants.notifications.added', $result)
                                    : __('academic.class_data.class_participants.notifications.added_clean', $result))
                                : __('academic.class_data.class_participants.notifications.none_added', $result))
                            ->send();

                        $this->redirect(LectureClassResource::getUrl('participants', ['record' => $class]));
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading(__('academic.class_data.class_participants.empty.available_students'));
    }

    /**
     * Build the filtered query of active students not yet enrolled in the current class.
     *
     * @return Builder<Student>
     */
    private function buildFilteredStudentsQuery(): Builder
    {
        /** @var LectureClass $class */
        $class = $this->record;

        $enrolledStudentIds = $class->enrollments()
            ->whereNotNull('student_id')
            ->pluck('student_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $enrolledNims = $class->enrollments()
            ->pluck('student_nim')
            ->map(static fn (mixed $nim): string => trim((string) $nim))
            ->all();

        $query = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'studentClass', 'lectureSystem'])
            ->where('status', 'active');

        if ($enrolledStudentIds !== []) {
            $query->whereNotIn('id', $enrolledStudentIds);
        }

        if ($enrolledNims !== []) {
            $query->whereNotIn('nim', $enrolledNims);
        }

        $entryYear = $this->appliedFilters['entry_year'] ?? null;

        if (is_string($entryYear) && $entryYear !== '') {
            $query->where(static function (Builder $sub) use ($entryYear): void {
                if (ctype_digit($entryYear)) {
                    $sub->where('cohort_year', (int) $entryYear)
                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                } else {
                    $sub->where('entry_period_code', 'like', $entryYear.'%');
                }
            });
        }

        $unitKey = $this->appliedFilters['unit_key'] ?? null;

        if (is_string($unitKey) && $unitKey !== '') {
            $programIds = app(LectureClassService::class)->resolveStudyProgramIdsForUnitFilter($unitKey);

            if ($programIds !== null) {
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }
        }

        $lectureSystemId = $this->appliedFilters['lecture_system_id'] ?? null;

        if (is_numeric($lectureSystemId) && (int) $lectureSystemId > 0) {
            $sysId = (int) $lectureSystemId;
            $sysName = RefLearningSystem::query()->whereKey($sysId)->value('name');

            $query->where(static function (Builder $sub) use ($sysId, $sysName): void {
                $sub->where('lecture_system_id', $sysId);

                if (is_string($sysName) && $sysName !== '') {
                    $sub->orWhere(static function (Builder $fallback) use ($sysName): void {
                        $fallback->whereNull('lecture_system_id')
                            ->where('learning_system', $sysName);
                    });
                }
            });
        }

        $curriculumYear = $this->appliedFilters['curriculum_year'] ?? null;

        if (is_string($curriculumYear) && $curriculumYear !== '') {
            $query->where('curriculum_year', $curriculumYear);
        }

        $studentClassId = $this->appliedFilters['student_class_id'] ?? null;

        if (is_numeric($studentClassId) && (int) $studentClassId > 0) {
            $query->where('student_class_id', (int) $studentClassId);
        }

        $searchStudent = trim((string) ($this->appliedFilters['search_student'] ?? ''));

        if ($searchStudent !== '') {
            $like = '%'.$searchStudent.'%';
            $query->where(static function (Builder $sub) use ($like): void {
                $sub->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query;
    }

    /**
     * Reload summary strip statistics from the database.
     */
    private function refreshSummary(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
    }
}
