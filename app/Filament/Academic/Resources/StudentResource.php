<?php

namespace App\Filament\Academic\Resources;

use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\StudentStatusCode;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudentKrsEdit;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudentKrsEdit;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\ListStudents;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentCourseFinalization;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentFinanceHistory;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentKrsEdits;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentSemesters;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentStudyLeaves;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentAdmissionHistory;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentCurriculum;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentGradeConversions;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentGraduation;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKhs;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKrs;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKrsEdit;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentLectureGrades;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentQuestionnaires;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentRepeatedCourses;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentStudyProgress;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentTranscript;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\RefResidenceType;
use App\Models\Reference\RefSchool;
use App\Models\Reference\RefSpecialNeed;
use App\Models\Reference\RefStudentStatus;
use App\Models\Reference\RefTransportation;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\StudentManagementService;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Full SEVIMA-aligned SIM Akademik (/academic) Portal > Mahasiswa resource built with 100% native Filament 5 components.
 */
class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $slug = 'students';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.students.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.students.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.students.plural_label');
    }

    /**
     * Eager-load core relationships to keep list and detail views N+1 free.
     *
     * @return Builder<Student>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'studyProgram',
            'curriculum',
            'entryPeriod',
            'registrationType',
            'admissionTrack',
            'admissionWave',
            'advisorLecturer',
            'religion',
            'almamaterSize',
            'occupation',
            'incomeBracket',
            'ktpProvince',
            'ktpRegency',
            'ktpDistrict',
            'domicileProvince',
            'domicileRegency',
            'domicileDistrict',
            'fatherOccupation',
            'fatherIncomeBracket',
            'motherOccupation',
            'motherIncomeBracket',
            'guardianOccupation',
            'guardianIncomeBracket',
            'schoolProvince',
            'schoolRegency',
            'school',
            'semesterStatuses.academicPeriod',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            self::buildHeaderFormSection(),
            self::buildBiodataFormTabs(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            self::buildHeaderInfolistSection(),
            self::buildBiodataInfolistTabs(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nim')
                    ->label(__('academic.students.fields.nim'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('full_name')
                    ->label(__('academic.students.fields.full_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.degree_level')
                    ->label(__('academic.students.fields.degree_level'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('studyProgram.name')
                    ->label(__('academic.students.fields.study_program'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('entry_period_code')
                    ->label(__('academic.students.fields.entry_short'))
                    ->state(static fn (Student $record): string => (string) ($record->entry_period_code ?: $record->entryPeriod?->code ?: '-'))
                    ->sortable(),
                TextColumn::make('status_code')
                    ->label(__('academic.students.fields.status_short'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('current_semester')
                    ->label(__('academic.students.fields.current_semester'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_credits')
                    ->label(__('academic.students.fields.total_credits'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('gpa')
                    ->label(__('academic.students.fields.gpa'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('study_program_id')
                    ->label(__('academic.students.fields.unit_study_program'))
                    ->relationship('studyProgram', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('cohort_year')
                    ->label(__('academic.students.fields.cohort_year'))
                    ->options(static fn (): array => self::cohortYearOptions()),
                SelectFilter::make('status_code')
                    ->label(__('academic.students.fields.status_code'))
                    ->options(static fn (): array => self::studentStatusOptions())
                    ->searchable(),
                SelectFilter::make('learning_system')
                    ->label(__('academic.students.fields.learning_system'))
                    ->options(static fn (): array => self::learningSystemOptions()),
                SelectFilter::make('ref_registration_type_id')
                    ->label(__('academic.students.fields.registration_type'))
                    ->options(static fn (): array => RegistrationType::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(static function (Builder $query, array $data): Builder {
                        if (! filled($data['value'] ?? null)) {
                            return $query;
                        }

                        $id = (int) $data['value'];

                        return $query->where(static function (Builder $sub) use ($id): void {
                            $sub->where('ref_registration_type_id', $id)
                                ->orWhere('registration_type_id', $id);
                        });
                    }),
                SelectFilter::make('admission_track_id')
                    ->label(__('academic.students.fields.admission_track'))
                    ->relationship('admissionTrack', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('admission_wave_id')
                    ->label(__('academic.students.fields.admission_wave'))
                    ->relationship('admissionWave', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.students.fields.curriculum'))
                    ->options(static fn (): array => self::curriculumYearOptions()),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.students.actions.delete'))
                    ->label(__('academic.students.actions.delete')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_transfer_study_program')
                        ->label(__('academic.students.actions.transfer_study_program'))
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->color('warning')
                        ->modalHeading(__('academic.students.modals.transfer_heading'))
                        ->modalDescription(__('academic.students.modals.transfer_description'))
                        ->schema([
                            Select::make('target_study_program_id')
                                ->label(__('academic.students.fields.target_study_program'))
                                ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->required()
                                ->live(),
                            Select::make('target_curriculum_id')
                                ->label(__('academic.students.fields.target_curriculum'))
                                ->options(static fn (Get $get): array => filled($get('target_study_program_id'))
                                    ? Curriculum::query()->withoutUnitScope()->where('study_program_id', (int) $get('target_study_program_id'))->orderByDesc('id')->pluck('name', 'id')->all()
                                    : [])
                                ->searchable()
                                ->nullable(),
                            Textarea::make('reason')
                                ->label(__('academic.students.fields.transfer_reason'))
                                ->rows(2),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (EloquentCollection $records, array $data): void {
                            $targetProgram = StudyProgram::query()->withoutUnitScope()->findOrFail((int) $data['target_study_program_id']);
                            $targetCurriculum = filled($data['target_curriculum_id'] ?? null)
                                ? Curriculum::query()->withoutUnitScope()->find((int) $data['target_curriculum_id'])
                                : null;

                            $count = app(StudentManagementService::class)->transferStudyProgram(
                                students: $records,
                                targetProgram: $targetProgram,
                                targetCurriculum: $targetCurriculum,
                                reason: $data['reason'] ?? null,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.students.notifications.transferred', [
                                    'count' => $count,
                                    'program' => $targetProgram->name,
                                ]))
                                ->send();
                        }),
                    BulkAction::make('bulk_update_selected_students')
                        ->label(__('academic.students.actions.bulk_update'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->color('info')
                        ->modalHeading(__('academic.students.modals.bulk_update_heading'))
                        ->modalDescription(__('academic.students.fields.bulk_update_helper'))
                        ->schema(self::bulkUpdateModalSchema())
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (EloquentCollection $records, array $data): void {
                            $count = app(StudentManagementService::class)->bulkUpdateStudents($records, $data);

                            if ($count === 0) {
                                Notification::make()
                                    ->warning()
                                    ->title(__('academic.students.notifications.bulk_update_empty'))
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title(__('academic.students.notifications.bulk_updated', ['count' => $count]))
                                ->send();
                        }),
                    BulkAction::make('bulk_copy_student')
                        ->label(__('academic.students.actions.copy_student'))
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->color('gray')
                        ->modalHeading(__('academic.students.modals.copy_heading'))
                        ->modalDescription(__('academic.students.modals.copy_description'))
                        ->schema([
                            TextInput::make('new_nim')
                                ->label(__('academic.students.fields.new_nim'))
                                ->required()
                                ->maxLength(30)
                                ->unique(table: 'academic_students', column: 'nim'),
                            Select::make('target_study_program_id')
                                ->label(__('academic.students.fields.target_study_program'))
                                ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->required(),
                            TextInput::make('new_full_name')
                                ->label(__('academic.students.fields.new_full_name'))
                                ->maxLength(150),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (EloquentCollection $records, array $data): void {
                            /** @var Student|null $source */
                            $source = $records->first();

                            if (! $source instanceof Student) {
                                return;
                            }

                            $cloned = app(StudentManagementService::class)->duplicateStudent(
                                source: $source,
                                newNim: (string) $data['new_nim'],
                                targetStudyProgramId: (int) $data['target_study_program_id'],
                                newFullName: $data['new_full_name'] ?? null,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.students.notifications.copied', ['nim' => $cloned->nim]))
                                ->send();
                        }),
                    DeleteBulkAction::make()
                        ->label(__('academic.students.actions.delete')),
                ]),
            ]);
    }

    /**
     * Render complete 17-item left vertical record sub-navigation on student detail pages ordered cleanly as:
     * Biodata -> Status Semester -> Kemajuan Belajar -> Kartu Rencana Studi ->
     * Kartu Hasil Studi -> Transkrip -> Finalisasi MK -> Nilai Kuliah ->
     * Kuesioner -> Riwayat Keuangan -> Berhenti Studi -> MK Mengulang ->
     * Nilai Konversi -> Kurikulum Mahasiswa -> Sunting KRS -> Riwayat Pendaftaran -> Wisuda.
     *
     * @return array<int, \Filament\Navigation\NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewStudent::class,
            ManageStudentSemesters::class,
            ViewStudentStudyProgress::class,
            ViewStudentKrs::class,
            ViewStudentKhs::class,
            ViewStudentTranscript::class,
            ManageStudentCourseFinalization::class,
            ViewStudentLectureGrades::class,
            ViewStudentQuestionnaires::class,
            ManageStudentFinanceHistory::class,
            ManageStudentStudyLeaves::class,
            ViewStudentRepeatedCourses::class,
            ViewStudentGradeConversions::class,
            ViewStudentCurriculum::class,
            ManageStudentKrsEdits::class,
            ViewStudentAdmissionHistory::class,
            ViewStudentGraduation::class,
        ]);

        if ($page instanceof EditStudent && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        if (
            ($page instanceof ViewStudentSemesterStatus
                || $page instanceof EditStudentSemesterStatus
                || $page instanceof CreateStudentSemesterStatus)
            && isset($items[1])
        ) {
            $items[1]->isActiveWhen(static fn (): bool => true);
        }

        if (
            ($page instanceof CreateStudentKrsEdit
                || $page instanceof ViewStudentKrsEdit
                || $page instanceof EditStudentKrsEdit)
            && isset($items[14])
        ) {
            $items[14]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'view' => ViewStudent::route('/{record}'),
            'edit' => EditStudent::route('/{record}/edit'),
            'semesters' => ManageStudentSemesters::route('/{record}/semesters'),
            'create-semester-status' => CreateStudentSemesterStatus::route('/{record}/status-semester/tambah'),
            'view-semester-status' => ViewStudentSemesterStatus::route('/{record}/status-semester/{semesterStatus}'),
            'edit-semester-status' => EditStudentSemesterStatus::route('/{record}/status-semester/{semesterStatus}/edit'),
            'progress' => ViewStudentStudyProgress::route('/{record}/kemajuan-belajar'),
            'krs' => ViewStudentKrs::route('/{record}/kartu-rencana-studi'),
            'khs' => ViewStudentKhs::route('/{record}/kartu-hasil-studi'),
            'transcript' => ViewStudentTranscript::route('/{record}/transkrip'),
            'finalization' => ManageStudentCourseFinalization::route('/{record}/finalisasi-mk'),
            'lecture-grades' => ViewStudentLectureGrades::route('/{record}/nilai-kuliah'),
            'questionnaires' => ViewStudentQuestionnaires::route('/{record}/kuesioner'),
            'finance-history' => ManageStudentFinanceHistory::route('/{record}/riwayat-keuangan'),
            'study-leaves' => ManageStudentStudyLeaves::route('/{record}/berhenti-studi'),
            'repeated-courses' => ViewStudentRepeatedCourses::route('/{record}/mk-mengulang'),
            'grade-conversions' => ViewStudentGradeConversions::route('/{record}/nilai-konversi'),
            'curriculum' => ViewStudentCurriculum::route('/{record}/kurikulum-mahasiswa'),
            'krs-edits' => ManageStudentKrsEdits::route('/{record}/sunting-krs'),
            'create-krs-edit' => CreateStudentKrsEdit::route('/{record}/sunting-krs/tambah'),
            'view-krs-edit' => ViewStudentKrsEdit::route('/{record}/sunting-krs/{enrollment}'),
            'edit-krs-edit' => EditStudentKrsEdit::route('/{record}/sunting-krs/{enrollment}/edit'),
            'admission-history' => ViewStudentAdmissionHistory::route('/{record}/riwayat-pendaftaran'),
            'graduation' => ViewStudentGraduation::route('/{record}/wisuda'),
        ];
    }

    /**
     * Shared modal schema for bulk student update (used by both header ActionGroup and table BulkAction).
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    public static function bulkUpdateModalSchema(): array
    {
        return [
            Select::make('status_code')
                ->label(__('academic.students.fields.status_code'))
                ->options(static fn (): array => self::studentStatusOptions())
                ->searchable()
                ->nullable(),
            Select::make('learning_system')
                ->label(__('academic.students.fields.learning_system'))
                ->options(static fn (): array => self::learningSystemOptions())
                ->searchable()
                ->nullable(),
            TextInput::make('curriculum_year')
                ->label(__('academic.students.fields.curriculum_year'))
                ->maxLength(20)
                ->nullable(),
            TextInput::make('class_group')
                ->label(__('academic.students.fields.class_group'))
                ->maxLength(100)
                ->nullable(),
            Select::make('admission_wave_id')
                ->label(__('academic.students.fields.admission_wave'))
                ->options(static fn (): array => AdmissionWave::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
        ];
    }

    /**
     * Build the top 3-column summary header card for Create/Edit forms.
     */
    private static function buildHeaderFormSection(): Section
    {
        return Section::make(__('academic.students.summary_section'))
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        // Left column: Photo upload (max 1 MB) + Academic snapshot metrics
                        Group::make([
                            FileUpload::make('photo_path')
                                ->label(__('academic.students.fields.change_photo'))
                                ->helperText(__('academic.students.fields.photo_helper'))
                                ->disk('public')
                                ->directory('students/photos')
                                ->visibility('public')
                                ->image()
                                ->imageEditor()
                                ->maxSize(1024),
                            Grid::make(3)
                                ->schema([
                                    TextInput::make('current_semester')
                                        ->label(__('academic.students.fields.current_semester'))
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(20)
                                        ->default(1),
                                    TextInput::make('total_credits')
                                        ->label(__('academic.students.fields.total_credits'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(300)
                                        ->default(0),
                                    TextInput::make('gpa')
                                        ->label(__('academic.students.fields.gpa'))
                                        ->numeric()
                                        ->step('0.01')
                                        ->minValue(0)
                                        ->maxValue(4)
                                        ->default(0.00),
                                ]),
                            Select::make('advisor_lecturer_id')
                                ->label(__('academic.students.fields.advisor_lecturer'))
                                ->options(static fn (): array => Lecturer::query()
                                    ->withoutUnitScope()
                                    ->where('is_active', true)
                                    ->orderBy('full_name')
                                    ->get()
                                    ->mapWithKeys(static fn (Lecturer $lecturer): array => [
                                        $lecturer->getKey() => $lecturer->display_name,
                                    ])
                                    ->all())
                                ->searchable()
                                ->nullable(),
                            Grid::make(2)
                                ->visible(static fn (?Student $record): bool => $record !== null)
                                ->schema([
                                    TextEntry::make('passed_credits_ipk_summary')
                                        ->label(__('academic.students.fields.passed_credits_ipk'))
                                        ->state(static fn (?Student $record): string => $record !== null ? self::formatPassedCreditsIpk($record) : '0 / 0.00')
                                        ->badge()
                                        ->color('success'),
                                    TextEntry::make('total_credits_ipk_summary')
                                        ->label(__('academic.students.fields.total_credits_ipk'))
                                        ->state(static fn (?Student $record): string => $record !== null ? self::formatTotalCreditsIpk($record) : '0 / 0.00')
                                        ->badge()
                                        ->color('info'),
                                ]),
                        ])->columnSpan(1),

                        // Middle column: NIM, Name, Program, Concentration, Entry Period, Curriculum, Learning System, Class Group, Reg Type
                        Group::make([
                            TextInput::make('nim')
                                ->label(__('academic.students.fields.nim'))
                                ->required()
                                ->maxLength(30)
                                ->unique(ignoreRecord: true),
                            TextInput::make('full_name')
                                ->label(__('academic.students.fields.full_name'))
                                ->required()
                                ->maxLength(150),
                            Select::make('study_program_id')
                                ->label(__('academic.students.fields.study_program'))
                                ->relationship('studyProgram', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(static function (?string $state, Set $set): void {
                                    $set('ref_study_program_id', $state ? (int) $state : null);
                                }),
                            TextInput::make('concentration')
                                ->label(__('academic.students.fields.concentration'))
                                ->maxLength(150),
                            Select::make('entry_period_id')
                                ->label(__('academic.students.fields.entry_period'))
                                ->relationship('entryPeriod', 'name')
                                ->getOptionLabelFromRecordUsing(static fn (AcademicPeriod $record): string => sprintf('%s - %s', $record->code, $record->name))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(static function (?string $state, Set $set): void {
                                    if (! filled($state)) {
                                        return;
                                    }

                                    $period = AcademicPeriod::query()->find((int) $state);
                                    if ($period !== null) {
                                        $set('entry_period_code', $period->code);
                                        if (preg_match('/^(\d{4})/', (string) $period->code, $matches) === 1) {
                                            $set('cohort_year', (int) $matches[1]);
                                        }
                                    }
                                }),
                            TextInput::make('curriculum_year')
                                ->label(__('academic.students.fields.curriculum_year'))
                                ->maxLength(20),
                            Select::make('learning_system')
                                ->label(__('academic.students.fields.learning_system'))
                                ->options(static fn (): array => self::learningSystemOptions())
                                ->searchable()
                                ->nullable(),
                            TextInput::make('class_group')
                                ->label(__('academic.students.fields.class_group'))
                                ->maxLength(100),
                            Select::make('ref_registration_type_id')
                                ->label(__('academic.students.fields.registration_type'))
                                ->options(static fn (): array => RegistrationType::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->nullable(),
                        ])->columnSpan(1),

                        // Right column: Admission Track, Wave, Entry Date, Re-reg Date, Special Needs, Status, Biodata Valid, Campus
                        Group::make([
                            Select::make('admission_track_id')
                                ->label(__('academic.students.fields.admission_track'))
                                ->relationship('admissionTrack', 'name')
                                ->searchable()
                                ->preload()
                                ->nullable(),
                            Select::make('admission_wave_id')
                                ->label(__('academic.students.fields.admission_wave'))
                                ->relationship('admissionWave', 'name')
                                ->searchable()
                                ->preload()
                                ->nullable(),
                            DatePicker::make('entry_date')
                                ->label(__('academic.students.fields.entry_date')),
                            DatePicker::make('reregistration_date')
                                ->label(__('academic.students.fields.reregistration_date')),
                            Select::make('special_needs')
                                ->label(__('academic.students.fields.special_needs'))
                                ->options(static fn (): array => self::specialNeedOptions())
                                ->searchable()
                                ->nullable(),
                            Select::make('status_code')
                                ->label(__('academic.students.fields.status_code'))
                                ->options(static fn (): array => self::studentStatusOptions())
                                ->default(StudentStatusCode::Active->value)
                                ->searchable()
                                ->required(),
                            Checkbox::make('is_biodata_valid')
                                ->label(__('academic.students.fields.is_biodata_valid'))
                                ->default(false),
                            TextInput::make('campus_name')
                                ->label(__('academic.students.fields.campus_name'))
                                ->maxLength(150),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    /**
     * Build the 5 native Filament 5 Tabs for Create/Edit forms.
     */
    private static function buildBiodataFormTabs(): Tabs
    {
        return Tabs::make('student_biodata_tabs')
            ->columnSpanFull()
            ->tabs([
                Tab::make(__('academic.students.tabs.general_info'))
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        Section::make(__('academic.students.sections.general'))
                            ->columns(2)
                            ->schema([
                                Select::make('gender')
                                    ->label(__('academic.students.fields.gender'))
                                    ->options(Gender::class)
                                    ->nullable(),
                                TextInput::make('birth_place')
                                    ->label(__('academic.students.fields.birth_place'))
                                    ->maxLength(100),
                                DatePicker::make('birth_date')
                                    ->label(__('academic.students.fields.birth_date')),
                                Select::make('ref_religion_id')
                                    ->label(__('academic.students.fields.religion'))
                                    ->options(static fn (): array => Religion::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->nullable(),
                                TextInput::make('ethnicity')
                                    ->label(__('academic.students.fields.ethnicity'))
                                    ->maxLength(100),
                                TextInput::make('weight_kg')
                                    ->label(__('academic.students.fields.weight_kg'))
                                    ->numeric()
                                    ->step('0.01'),
                                TextInput::make('height_cm')
                                    ->label(__('academic.students.fields.height_cm'))
                                    ->numeric()
                                    ->step('0.01'),
                                Select::make('blood_type')
                                    ->label(__('academic.students.fields.blood_type'))
                                    ->options(__('academic.students.options.blood_type'))
                                    ->nullable(),
                                Select::make('transportation')
                                    ->label(__('academic.students.fields.transportation'))
                                    ->options(static fn (): array => self::transportationOptions())
                                    ->searchable()
                                    ->nullable(),
                            ]),
                        Section::make(__('academic.students.sections.contact'))
                            ->columns(2)
                            ->schema([
                                TextInput::make('phone')
                                    ->label(__('academic.students.fields.phone'))
                                    ->tel()
                                    ->maxLength(30),
                                TextInput::make('mobile_phone')
                                    ->label(__('academic.students.fields.mobile_phone'))
                                    ->tel()
                                    ->maxLength(30),
                                Select::make('phone_ownership')
                                    ->label(__('academic.students.fields.phone_ownership'))
                                    ->options(__('academic.students.options.phone_ownership'))
                                    ->nullable(),
                                TextInput::make('campus_email')
                                    ->label(__('academic.students.fields.campus_email'))
                                    ->email()
                                    ->maxLength(150),
                                TextInput::make('personal_email')
                                    ->label(__('academic.students.fields.personal_email'))
                                    ->email()
                                    ->maxLength(150),
                            ]),
                        Section::make(__('academic.students.sections.administration'))
                            ->columns(2)
                            ->schema([
                                TextInput::make('citizenship')
                                    ->label(__('academic.students.fields.citizenship'))
                                    ->default('Indonesia')
                                    ->maxLength(100),
                                TextInput::make('nik')
                                    ->label(__('academic.students.fields.nik'))
                                    ->maxLength(25),
                                TextInput::make('passport_number')
                                    ->label(__('academic.students.fields.passport_number'))
                                    ->maxLength(50),
                                TextInput::make('family_card_number')
                                    ->label(__('academic.students.fields.family_card_number'))
                                    ->maxLength(30),
                                TextInput::make('npwp')
                                    ->label(__('academic.students.fields.npwp'))
                                    ->maxLength(30),
                                TextInput::make('kps_number')
                                    ->label(__('academic.students.fields.kps_number'))
                                    ->maxLength(50),
                                Select::make('marital_status')
                                    ->label(__('academic.students.fields.marital_status'))
                                    ->options(__('academic.students.options.marital_status'))
                                    ->nullable(),
                                Select::make('ref_almamater_size_id')
                                    ->label(__('academic.students.fields.almamater_size'))
                                    ->options(static fn (): array => RefAlmamaterSize::query()->orderBy('id')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->nullable(),
                                FileUpload::make('birth_certificate_path')
                                    ->label(__('academic.students.fields.birth_certificate_path'))
                                    ->disk('public')
                                    ->directory('students/documents')
                                    ->maxSize(2048)
                                    ->columnSpanFull(),
                            ]),
                        Section::make(__('academic.students.sections.occupation'))
                            ->columns(2)
                            ->schema([
                                Select::make('ref_occupation_id')
                                    ->label(__('academic.students.fields.occupation'))
                                    ->options(static fn (): array => RefOccupation::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->nullable(),
                                TextInput::make('employer_name')
                                    ->label(__('academic.students.fields.employer_name'))
                                    ->maxLength(150),
                                Select::make('ref_income_bracket_id')
                                    ->label(__('academic.students.fields.income_bracket'))
                                    ->options(static fn (): array => RefIncomeBracket::query()->orderBy('id')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->nullable(),
                            ]),
                        Section::make(__('academic.students.sections.bank'))
                            ->columns(3)
                            ->schema([
                                TextInput::make('bank_account_number')
                                    ->label(__('academic.students.fields.bank_account_number'))
                                    ->maxLength(50),
                                TextInput::make('bank_account_name')
                                    ->label(__('academic.students.fields.bank_account_name'))
                                    ->maxLength(150),
                                TextInput::make('bank_name')
                                    ->label(__('academic.students.fields.bank_name'))
                                    ->maxLength(100),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.domicile'))
                    ->icon(Heroicon::OutlinedMapPin)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Section::make(__('academic.students.sections.ktp_address'))
                                    ->schema([
                                        Textarea::make('ktp_address')
                                            ->label(__('academic.students.fields.address'))
                                            ->rows(2),
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('ktp_rt')
                                                    ->label(__('academic.students.fields.rt'))
                                                    ->maxLength(10),
                                                TextInput::make('ktp_rw')
                                                    ->label(__('academic.students.fields.rw'))
                                                    ->maxLength(10),
                                            ]),
                                        TextInput::make('ktp_hamlet')
                                            ->label(__('academic.students.fields.hamlet'))
                                            ->maxLength(100),
                                        TextInput::make('ktp_village')
                                            ->label(__('academic.students.fields.village'))
                                            ->maxLength(100),
                                        Select::make('ktp_province_id')
                                            ->label(__('academic.students.fields.province'))
                                            ->options(static fn (): array => self::provinceOptions())
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(static function (Set $set): void {
                                                $set('ktp_regency_id', null);
                                                $set('ktp_district_id', null);
                                            }),
                                        Select::make('ktp_regency_id')
                                            ->label(__('academic.students.fields.regency'))
                                            ->options(static fn (Get $get): array => self::childRegionOptions($get('ktp_province_id'), RegionLevel::Regency))
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(static function (Set $set): void {
                                                $set('ktp_district_id', null);
                                            }),
                                        Select::make('ktp_district_id')
                                            ->label(__('academic.students.fields.district'))
                                            ->options(static fn (Get $get): array => self::childRegionOptions($get('ktp_regency_id'), RegionLevel::District))
                                            ->searchable(),
                                        TextInput::make('ktp_postal_code')
                                            ->label(__('academic.students.fields.postal_code'))
                                            ->maxLength(10),
                                    ]),

                                Section::make(__('academic.students.sections.domicile_address'))
                                    ->schema([
                                        Checkbox::make('domicile_same_as_ktp')
                                            ->label(__('academic.students.fields.domicile_same_as_ktp'))
                                            ->default(true)
                                            ->live(),
                                        Textarea::make('domicile_address')
                                            ->label(__('academic.students.fields.address'))
                                            ->rows(2)
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('domicile_rt')
                                                    ->label(__('academic.students.fields.rt'))
                                                    ->maxLength(10)
                                                    ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                                TextInput::make('domicile_rw')
                                                    ->label(__('academic.students.fields.rw'))
                                                    ->maxLength(10)
                                                    ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                            ]),
                                        TextInput::make('domicile_hamlet')
                                            ->label(__('academic.students.fields.hamlet'))
                                            ->maxLength(100)
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                        TextInput::make('domicile_village')
                                            ->label(__('academic.students.fields.village'))
                                            ->maxLength(100)
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                        Select::make('domicile_province_id')
                                            ->label(__('academic.students.fields.province'))
                                            ->options(static fn (): array => self::provinceOptions())
                                            ->searchable()
                                            ->live()
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp'))
                                            ->afterStateUpdated(static function (Set $set): void {
                                                $set('domicile_regency_id', null);
                                                $set('domicile_district_id', null);
                                            }),
                                        Select::make('domicile_regency_id')
                                            ->label(__('academic.students.fields.regency'))
                                            ->options(static fn (Get $get): array => self::childRegionOptions($get('domicile_province_id'), RegionLevel::Regency))
                                            ->searchable()
                                            ->live()
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp'))
                                            ->afterStateUpdated(static function (Set $set): void {
                                                $set('domicile_district_id', null);
                                            }),
                                        Select::make('domicile_district_id')
                                            ->label(__('academic.students.fields.district'))
                                            ->options(static fn (Get $get): array => self::childRegionOptions($get('domicile_regency_id'), RegionLevel::District))
                                            ->searchable()
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                        TextInput::make('domicile_postal_code')
                                            ->label(__('academic.students.fields.postal_code'))
                                            ->maxLength(10)
                                            ->disabled(static fn (Get $get): bool => (bool) $get('domicile_same_as_ktp')),
                                        Select::make('residence_status')
                                            ->label(__('academic.students.fields.residence_status'))
                                            ->options(static fn (): array => self::residenceTypeOptions())
                                            ->searchable()
                                            ->nullable(),
                                    ]),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.parents'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Section::make(__('academic.students.sections.father'))
                                    ->schema(self::parentFormFields('father')),
                                Section::make(__('academic.students.sections.mother'))
                                    ->schema(self::parentFormFields('mother')),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.guardian'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        Section::make(__('academic.students.sections.guardian'))
                            ->columns(2)
                            ->schema([
                                TextInput::make('guardian_name')
                                    ->label(__('academic.students.fields.parent_name'))
                                    ->maxLength(150),
                                TextInput::make('guardian_nik')
                                    ->label(__('academic.students.fields.nik'))
                                    ->maxLength(25),
                                DatePicker::make('guardian_birth_date')
                                    ->label(__('academic.students.fields.birth_date')),
                                Select::make('guardian_life_status')
                                    ->label(__('academic.students.fields.life_status'))
                                    ->options(__('academic.students.options.life_status'))
                                    ->nullable(),
                                Select::make('guardian_kinship_status')
                                    ->label(__('academic.students.fields.kinship_status'))
                                    ->options(__('academic.students.options.kinship_status'))
                                    ->nullable(),
                                Select::make('guardian_education_level')
                                    ->label(__('academic.students.fields.education_level'))
                                    ->options(static fn (): array => self::educationLevelOptions())
                                    ->searchable()
                                    ->nullable(),
                                Select::make('guardian_occupation_id')
                                    ->label(__('academic.students.fields.occupation'))
                                    ->options(static fn (): array => RefOccupation::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->nullable(),
                                Select::make('guardian_income_bracket_id')
                                    ->label(__('academic.students.fields.income_bracket'))
                                    ->options(static fn (): array => RefIncomeBracket::query()->orderBy('id')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->nullable(),
                                Textarea::make('guardian_address')
                                    ->label(__('academic.students.fields.address'))
                                    ->rows(2)
                                    ->columnSpanFull(),
                                TextInput::make('guardian_phone')
                                    ->label(__('academic.students.fields.phone'))
                                    ->tel()
                                    ->maxLength(30),
                                TextInput::make('guardian_email')
                                    ->label(__('academic.students.fields.email'))
                                    ->email()
                                    ->maxLength(150),
                                Checkbox::make('guardian_can_login')
                                    ->label(__('academic.students.fields.can_login'))
                                    ->default(false),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.school'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        Section::make(__('academic.students.sections.school'))
                            ->columns(2)
                            ->schema([
                                Select::make('origin_education_level')
                                    ->label(__('academic.students.fields.origin_education_level'))
                                    ->options(static fn (): array => self::originEducationLevelOptions())
                                    ->searchable()
                                    ->nullable(),
                                Select::make('school_province_id')
                                    ->label(__('academic.students.fields.school_province'))
                                    ->options(static fn (): array => self::provinceOptions())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(static function (Set $set): void {
                                        $set('school_regency_id', null);
                                        $set('ref_school_id', null);
                                    }),
                                Select::make('school_regency_id')
                                    ->label(__('academic.students.fields.school_regency'))
                                    ->options(static fn (Get $get): array => self::childRegionOptions($get('school_province_id'), RegionLevel::Regency))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(static function (Set $set): void {
                                        $set('ref_school_id', null);
                                    }),
                                Select::make('ref_school_id')
                                    ->label(__('academic.students.fields.school'))
                                    ->options(static fn (Get $get): array => self::schoolOptions($get('school_province_id'), $get('school_regency_id')))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(static function (?string $state, Set $set): void {
                                        if (! filled($state)) {
                                            return;
                                        }

                                        $school = RefSchool::query()->find((int) $state);
                                        if ($school !== null) {
                                            $set('school_address', $school->address);
                                            $set('school_phone', $school->phone);
                                        }
                                    }),
                                Textarea::make('school_address')
                                    ->label(__('academic.students.fields.school_address'))
                                    ->rows(2)
                                    ->columnSpanFull(),
                                TextInput::make('school_phone')
                                    ->label(__('academic.students.fields.school_phone'))
                                    ->tel()
                                    ->maxLength(30),
                                TextInput::make('diploma_number')
                                    ->label(__('academic.students.fields.diploma_number'))
                                    ->maxLength(100),
                                TextInput::make('nisn')
                                    ->label(__('academic.students.fields.nisn'))
                                    ->maxLength(25),
                                FileUpload::make('diploma_file_path')
                                    ->label(__('academic.students.fields.diploma_file_path'))
                                    ->disk('public')
                                    ->directory('students/diplomas')
                                    ->maxSize(2048)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Build the top 3-column summary header card shared by ViewStudent and ManageStudentSemesters.
     */
    public static function buildHeaderInfolistSection(): Section
    {
        return Section::make(__('academic.students.summary_section'))
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        // Left column: Photo + academic summary badges
                        Group::make([
                            ImageEntry::make('photo_path')
                                ->label(__('academic.students.fields.photo'))
                                ->disk('public')
                                ->visibility('public')
                                ->circular()
                                ->imageSize(128)
                                ->defaultImageUrl(static fn (): string => self::defaultAvatarDataUri()),
                            Grid::make(3)
                                ->schema([
                                    TextEntry::make('current_semester')
                                        ->label(__('academic.students.fields.current_semester'))
                                        ->badge()
                                        ->color('info'),
                                    TextEntry::make('total_credits')
                                        ->label(__('academic.students.fields.total_credits'))
                                        ->badge()
                                        ->color('gray'),
                                    TextEntry::make('gpa')
                                        ->label(__('academic.students.fields.gpa'))
                                        ->numeric(decimalPlaces: 2)
                                        ->badge()
                                        ->color('success'),
                                ]),
                            TextEntry::make('advisorLecturer.display_name')
                                ->label(__('academic.students.fields.advisor_lecturer'))
                                ->placeholder('-'),
                            Grid::make(2)
                                ->schema([
                                    TextEntry::make('passed_credits_ipk_summary')
                                        ->label(__('academic.students.fields.passed_credits_ipk'))
                                        ->state(static fn (Student $record): string => self::formatPassedCreditsIpk($record))
                                        ->badge()
                                        ->color('success'),
                                    TextEntry::make('total_credits_ipk_summary')
                                        ->label(__('academic.students.fields.total_credits_ipk'))
                                        ->state(static fn (Student $record): string => self::formatTotalCreditsIpk($record))
                                        ->badge()
                                        ->color('info'),
                                ]),
                        ])->columnSpan(1),

                        // Middle column
                        Group::make([
                            TextEntry::make('nim')
                                ->label(__('academic.students.fields.nim'))
                                ->copyable(),
                            TextEntry::make('full_name')
                                ->label(__('academic.students.fields.full_name')),
                            TextEntry::make('studyProgram.name')
                                ->label(__('academic.students.fields.study_program'))
                                ->placeholder('-'),
                            TextEntry::make('concentration')
                                ->label(__('academic.students.fields.concentration'))
                                ->placeholder('-'),
                            TextEntry::make('entry_period_code')
                                ->label(__('academic.students.fields.entry_period'))
                                ->state(static fn (Student $record): string => $record->entryPeriod !== null
                                    ? sprintf('%s - %s', $record->entryPeriod->code, $record->entryPeriod->name)
                                    : (string) ($record->entry_period_code ?: '-')),
                            TextEntry::make('curriculum_year')
                                ->label(__('academic.students.fields.curriculum_year'))
                                ->placeholder('-'),
                            TextEntry::make('learning_system')
                                ->label(__('academic.students.fields.learning_system'))
                                ->placeholder('-'),
                            TextEntry::make('class_group')
                                ->label(__('academic.students.fields.class_group'))
                                ->placeholder('-'),
                            TextEntry::make('registrationType.name')
                                ->label(__('academic.students.fields.registration_type'))
                                ->placeholder('-'),
                        ])->columnSpan(1),

                        // Right column
                        Group::make([
                            TextEntry::make('admissionTrack.name')
                                ->label(__('academic.students.fields.admission_track'))
                                ->placeholder('-'),
                            TextEntry::make('admissionWave.name')
                                ->label(__('academic.students.fields.admission_wave'))
                                ->placeholder('-'),
                            TextEntry::make('entry_date')
                                ->label(__('academic.students.fields.entry_date'))
                                ->date('d M Y')
                                ->placeholder('-'),
                            TextEntry::make('reregistration_date')
                                ->label(__('academic.students.fields.reregistration_date'))
                                ->date('d M Y')
                                ->placeholder('-'),
                            TextEntry::make('special_needs')
                                ->label(__('academic.students.fields.special_needs'))
                                ->placeholder('-'),
                            TextEntry::make('status_code')
                                ->label(__('academic.students.fields.status_code'))
                                ->badge(),
                            IconEntry::make('is_biodata_valid')
                                ->label(__('academic.students.fields.is_biodata_valid'))
                                ->boolean(),
                            TextEntry::make('campus_name')
                                ->label(__('academic.students.fields.campus_name'))
                                ->placeholder('-'),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    /**
     * Build the 5 native Filament 5 Tabs for ViewStudent infolist.
     */
    private static function buildBiodataInfolistTabs(): Tabs
    {
        return Tabs::make('student_view_biodata_tabs')
            ->columnSpanFull()
            ->tabs([
                Tab::make(__('academic.students.tabs.general_info'))
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        Section::make(__('academic.students.sections.general'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('gender')
                                    ->label(__('academic.students.fields.gender'))
                                    ->placeholder('-'),
                                TextEntry::make('birth_place')
                                    ->label(__('academic.students.fields.birth_place'))
                                    ->placeholder('-'),
                                TextEntry::make('birth_date')
                                    ->label(__('academic.students.fields.birth_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('religion.name')
                                    ->label(__('academic.students.fields.religion'))
                                    ->placeholder('-'),
                                TextEntry::make('ethnicity')
                                    ->label(__('academic.students.fields.ethnicity'))
                                    ->placeholder('-'),
                                TextEntry::make('weight_kg')
                                    ->label(__('academic.students.fields.weight_kg'))
                                    ->placeholder('-'),
                                TextEntry::make('height_cm')
                                    ->label(__('academic.students.fields.height_cm'))
                                    ->placeholder('-'),
                                TextEntry::make('blood_type')
                                    ->label(__('academic.students.fields.blood_type'))
                                    ->placeholder('-'),
                                TextEntry::make('transportation')
                                    ->label(__('academic.students.fields.transportation'))
                                    ->placeholder('-'),
                            ]),
                        Section::make(__('academic.students.sections.contact'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('phone')
                                    ->label(__('academic.students.fields.phone'))
                                    ->placeholder('-'),
                                TextEntry::make('mobile_phone')
                                    ->label(__('academic.students.fields.mobile_phone'))
                                    ->placeholder('-'),
                                TextEntry::make('phone_ownership')
                                    ->label(__('academic.students.fields.phone_ownership'))
                                    ->placeholder('-'),
                                TextEntry::make('campus_email')
                                    ->label(__('academic.students.fields.campus_email'))
                                    ->placeholder('-'),
                                TextEntry::make('personal_email')
                                    ->label(__('academic.students.fields.personal_email'))
                                    ->placeholder('-'),
                            ]),
                        Section::make(__('academic.students.sections.administration'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('citizenship')
                                    ->label(__('academic.students.fields.citizenship'))
                                    ->placeholder('-'),
                                TextEntry::make('nik')
                                    ->label(__('academic.students.fields.nik'))
                                    ->placeholder('-'),
                                TextEntry::make('passport_number')
                                    ->label(__('academic.students.fields.passport_number'))
                                    ->placeholder('-'),
                                TextEntry::make('family_card_number')
                                    ->label(__('academic.students.fields.family_card_number'))
                                    ->placeholder('-'),
                                TextEntry::make('npwp')
                                    ->label(__('academic.students.fields.npwp'))
                                    ->placeholder('-'),
                                TextEntry::make('kps_number')
                                    ->label(__('academic.students.fields.kps_number'))
                                    ->placeholder('-'),
                                TextEntry::make('marital_status')
                                    ->label(__('academic.students.fields.marital_status'))
                                    ->placeholder('-'),
                                TextEntry::make('almamaterSize.name')
                                    ->label(__('academic.students.fields.almamater_size'))
                                    ->placeholder('-'),
                                TextEntry::make('birth_certificate_path')
                                    ->label(__('academic.students.fields.birth_certificate_path'))
                                    ->placeholder('-'),
                            ]),
                        Section::make(__('academic.students.sections.occupation'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('occupation.name')
                                    ->label(__('academic.students.fields.occupation'))
                                    ->placeholder('-'),
                                TextEntry::make('employer_name')
                                    ->label(__('academic.students.fields.employer_name'))
                                    ->placeholder('-'),
                                TextEntry::make('incomeBracket.name')
                                    ->label(__('academic.students.fields.income_bracket'))
                                    ->placeholder('-'),
                            ]),
                        Section::make(__('academic.students.sections.bank'))
                            ->columns(3)
                            ->schema([
                                TextEntry::make('bank_account_number')
                                    ->label(__('academic.students.fields.bank_account_number'))
                                    ->placeholder('-'),
                                TextEntry::make('bank_account_name')
                                    ->label(__('academic.students.fields.bank_account_name'))
                                    ->placeholder('-'),
                                TextEntry::make('bank_name')
                                    ->label(__('academic.students.fields.bank_name'))
                                    ->placeholder('-'),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.domicile'))
                    ->icon(Heroicon::OutlinedMapPin)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Section::make(__('academic.students.sections.ktp_address'))
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('ktp_address')
                                            ->label(__('academic.students.fields.address'))
                                            ->columnSpanFull()
                                            ->placeholder('-'),
                                        TextEntry::make('ktp_rt')
                                            ->label(__('academic.students.fields.rt'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktp_rw')
                                            ->label(__('academic.students.fields.rw'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktp_hamlet')
                                            ->label(__('academic.students.fields.hamlet'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktp_village')
                                            ->label(__('academic.students.fields.village'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktpProvince.name')
                                            ->label(__('academic.students.fields.province'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktpRegency.name')
                                            ->label(__('academic.students.fields.regency'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktpDistrict.name')
                                            ->label(__('academic.students.fields.district'))
                                            ->placeholder('-'),
                                        TextEntry::make('ktp_postal_code')
                                            ->label(__('academic.students.fields.postal_code'))
                                            ->placeholder('-'),
                                    ]),

                                Section::make(__('academic.students.sections.domicile_address'))
                                    ->columns(2)
                                    ->schema([
                                        IconEntry::make('domicile_same_as_ktp')
                                            ->label(__('academic.students.fields.domicile_same_as_ktp'))
                                            ->boolean(),
                                        TextEntry::make('residence_status')
                                            ->label(__('academic.students.fields.residence_status'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicile_address')
                                            ->label(__('academic.students.fields.address'))
                                            ->columnSpanFull()
                                            ->placeholder('-'),
                                        TextEntry::make('domicile_rt')
                                            ->label(__('academic.students.fields.rt'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicile_rw')
                                            ->label(__('academic.students.fields.rw'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicile_hamlet')
                                            ->label(__('academic.students.fields.hamlet'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicile_village')
                                            ->label(__('academic.students.fields.village'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicileProvince.name')
                                            ->label(__('academic.students.fields.province'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicileRegency.name')
                                            ->label(__('academic.students.fields.regency'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicileDistrict.name')
                                            ->label(__('academic.students.fields.district'))
                                            ->placeholder('-'),
                                        TextEntry::make('domicile_postal_code')
                                            ->label(__('academic.students.fields.postal_code'))
                                            ->placeholder('-'),
                                    ]),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.parents'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Section::make(__('academic.students.sections.father'))
                                    ->columns(2)
                                    ->schema(self::parentInfolistEntries('father')),
                                Section::make(__('academic.students.sections.mother'))
                                    ->columns(2)
                                    ->schema(self::parentInfolistEntries('mother')),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.guardian'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        Section::make(__('academic.students.sections.guardian'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('guardian_name')
                                    ->label(__('academic.students.fields.parent_name'))
                                    ->placeholder('-'),
                                TextEntry::make('guardian_nik')
                                    ->label(__('academic.students.fields.nik'))
                                    ->placeholder('-'),
                                TextEntry::make('guardian_birth_date')
                                    ->label(__('academic.students.fields.birth_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('guardian_life_status')
                                    ->label(__('academic.students.fields.life_status'))
                                    ->placeholder('-'),
                                TextEntry::make('guardian_kinship_status')
                                    ->label(__('academic.students.fields.kinship_status'))
                                    ->placeholder('-'),
                                TextEntry::make('guardian_education_level')
                                    ->label(__('academic.students.fields.education_level'))
                                    ->placeholder('-'),
                                TextEntry::make('guardianOccupation.name')
                                    ->label(__('academic.students.fields.occupation'))
                                    ->placeholder('-'),
                                TextEntry::make('guardianIncomeBracket.name')
                                    ->label(__('academic.students.fields.income_bracket'))
                                    ->placeholder('-'),
                                TextEntry::make('guardian_address')
                                    ->label(__('academic.students.fields.address'))
                                    ->columnSpanFull()
                                    ->placeholder('-'),
                                TextEntry::make('guardian_phone')
                                    ->label(__('academic.students.fields.phone'))
                                    ->placeholder('-'),
                                TextEntry::make('guardian_email')
                                    ->label(__('academic.students.fields.email'))
                                    ->placeholder('-'),
                                IconEntry::make('guardian_can_login')
                                    ->label(__('academic.students.fields.can_login'))
                                    ->boolean(),
                            ]),
                    ]),

                Tab::make(__('academic.students.tabs.school'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        Section::make(__('academic.students.sections.school'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('origin_education_level')
                                    ->label(__('academic.students.fields.origin_education_level'))
                                    ->placeholder('-'),
                                TextEntry::make('schoolProvince.name')
                                    ->label(__('academic.students.fields.school_province'))
                                    ->placeholder('-'),
                                TextEntry::make('schoolRegency.name')
                                    ->label(__('academic.students.fields.school_regency'))
                                    ->placeholder('-'),
                                TextEntry::make('school.name')
                                    ->label(__('academic.students.fields.school'))
                                    ->placeholder('-'),
                                TextEntry::make('school_address')
                                    ->label(__('academic.students.fields.school_address'))
                                    ->columnSpanFull()
                                    ->placeholder('-'),
                                TextEntry::make('school_phone')
                                    ->label(__('academic.students.fields.school_phone'))
                                    ->placeholder('-'),
                                TextEntry::make('diploma_number')
                                    ->label(__('academic.students.fields.diploma_number'))
                                    ->placeholder('-'),
                                TextEntry::make('nisn')
                                    ->label(__('academic.students.fields.nisn'))
                                    ->placeholder('-'),
                                TextEntry::make('diploma_file_path')
                                    ->label(__('academic.students.fields.diploma_file_path'))
                                    ->placeholder('-'),
                            ]),
                    ]),
            ]);
    }

    /**
     * Generate a clean offline-safe SVG default avatar data URI when a student has no uploaded photo.
     */
    public static function defaultAvatarDataUri(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128">'
            .'<rect width="128" height="128" rx="64" fill="#e2e8f0"/>'
            .'<circle cx="64" cy="48" r="22" fill="#94a3b8"/>'
            .'<path d="M24 114c4-22 20-34 40-34s36 12 40 34" fill="#94a3b8"/>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Format the latest semester's Passed SKS / Passed IPK summary for the student header.
     */
    private static function formatPassedCreditsIpk(Student $student): string
    {
        $latest = $student->resolveLatestSemesterStatus();

        if ($latest !== null) {
            return sprintf('%d / %s', (int) $latest->passed_credits, number_format((float) $latest->passed_ipk, 2));
        }

        return sprintf('%d / %s', (int) ($student->total_credits ?? 0), number_format((float) ($student->gpa ?? 0), 2));
    }

    /**
     * Format the latest semester's Total SKS / Total IPK summary for the student header.
     */
    private static function formatTotalCreditsIpk(Student $student): string
    {
        $latest = $student->resolveLatestSemesterStatus();

        if ($latest !== null) {
            return sprintf('%d / %s', (int) $latest->total_credits, number_format((float) $latest->total_ipk, 2));
        }

        return sprintf('%d / %s', (int) ($student->total_credits ?? 0), number_format((float) ($student->gpa ?? 0), 2));
    }

    /**
     * Build reusable parent form field schema for Father or Mother.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private static function parentFormFields(string $prefix): array
    {
        return [
            TextInput::make($prefix.'_name')
                ->label(__('academic.students.fields.parent_name'))
                ->maxLength(150),
            TextInput::make($prefix.'_nik')
                ->label(__('academic.students.fields.nik'))
                ->maxLength(25),
            DatePicker::make($prefix.'_birth_date')
                ->label(__('academic.students.fields.birth_date')),
            Select::make($prefix.'_life_status')
                ->label(__('academic.students.fields.life_status'))
                ->options(__('academic.students.options.life_status'))
                ->nullable(),
            Select::make($prefix.'_kinship_status')
                ->label(__('academic.students.fields.kinship_status'))
                ->options(__('academic.students.options.kinship_status'))
                ->nullable(),
            Select::make($prefix.'_education_level')
                ->label(__('academic.students.fields.education_level'))
                ->options(static fn (): array => self::educationLevelOptions())
                ->searchable()
                ->nullable(),
            Select::make($prefix.'_ref_occupation_id')
                ->label(__('academic.students.fields.occupation'))
                ->options(static fn (): array => RefOccupation::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
            Select::make($prefix.'_ref_income_bracket_id')
                ->label(__('academic.students.fields.income_bracket'))
                ->options(static fn (): array => RefIncomeBracket::query()->orderBy('id')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
            Textarea::make($prefix.'_address')
                ->label(__('academic.students.fields.address'))
                ->rows(2),
            TextInput::make($prefix.'_phone')
                ->label(__('academic.students.fields.phone'))
                ->tel()
                ->maxLength(30),
            TextInput::make($prefix.'_email')
                ->label(__('academic.students.fields.email'))
                ->email()
                ->maxLength(150),
            Checkbox::make($prefix.'_can_login')
                ->label(__('academic.students.fields.can_login'))
                ->default(false),
        ];
    }

    /**
     * Build reusable parent infolist entries for Father or Mother.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private static function parentInfolistEntries(string $prefix): array
    {
        return [
            TextEntry::make($prefix.'_name')
                ->label(__('academic.students.fields.parent_name'))
                ->placeholder('-'),
            TextEntry::make($prefix.'_nik')
                ->label(__('academic.students.fields.nik'))
                ->placeholder('-'),
            TextEntry::make($prefix.'_birth_date')
                ->label(__('academic.students.fields.birth_date'))
                ->date('d M Y')
                ->placeholder('-'),
            TextEntry::make($prefix.'_life_status')
                ->label(__('academic.students.fields.life_status'))
                ->placeholder('-'),
            TextEntry::make($prefix.'_kinship_status')
                ->label(__('academic.students.fields.kinship_status'))
                ->placeholder('-'),
            TextEntry::make($prefix.'_education_level')
                ->label(__('academic.students.fields.education_level'))
                ->placeholder('-'),
            TextEntry::make($prefix.'Occupation.name')
                ->label(__('academic.students.fields.occupation'))
                ->placeholder('-'),
            TextEntry::make($prefix.'IncomeBracket.name')
                ->label(__('academic.students.fields.income_bracket'))
                ->placeholder('-'),
            TextEntry::make($prefix.'_address')
                ->label(__('academic.students.fields.address'))
                ->columnSpanFull()
                ->placeholder('-'),
            TextEntry::make($prefix.'_phone')
                ->label(__('academic.students.fields.phone'))
                ->placeholder('-'),
            TextEntry::make($prefix.'_email')
                ->label(__('academic.students.fields.email'))
                ->placeholder('-'),
            IconEntry::make($prefix.'_can_login')
                ->label(__('academic.students.fields.can_login'))
                ->boolean(),
        ];
    }

    /**
     * Resolve province select options from ref_regions.
     *
     * @return array<int, string>
     */
    private static function provinceOptions(): array
    {
        return Region::query()
            ->ofLevel(RegionLevel::Province)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Resolve cascading child region options (Regency or District).
     *
     * @return array<int, string>
     */
    private static function childRegionOptions(mixed $parentId, RegionLevel $level): array
    {
        if (! filled($parentId)) {
            return Region::query()
                ->ofLevel($level)
                ->orderBy('name')
                ->limit(100)
                ->pluck('name', 'id')
                ->all();
        }

        return Region::query()
            ->ofLevel($level)
            ->where('parent_id', (int) $parentId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Resolve origin school select options filtered by optional province/regency region IDs.
     *
     * @return array<int, string>
     */
    private static function schoolOptions(mixed $provinceRegionId, mixed $regencyRegionId): array
    {
        $query = RefSchool::query()->orderBy('name');

        if (filled($regencyRegionId)) {
            $regency = Region::query()->find((int) $regencyRegionId);
            if ($regency !== null && filled($regency->feeder_region_id)) {
                $query->where('regency_id', $regency->feeder_region_id);
            }
        } elseif (filled($provinceRegionId)) {
            $province = Region::query()->find((int) $provinceRegionId);
            if ($province !== null && filled($province->feeder_region_id)) {
                $query->where('province_id', $province->feeder_region_id);
            }
        }

        $results = $query->limit(200)->pluck('name', 'id')->all();

        if ($results === []) {
            return RefSchool::query()->orderBy('name')->limit(200)->pluck('name', 'id')->all();
        }

        return $results;
    }

    /**
     * Resolve origin education level options dynamically from RefEducationLevel while preserving legacy values.
     *
     * @return array<string, string>
     */
    private static function originEducationLevelOptions(): array
    {
        $fromRef = RefEducationLevel::query()
            ->orderBy('sort_order')
            ->pluck('name', 'code')
            ->all();

        $fromStudents = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('origin_education_level')
            ->where('origin_education_level', '!=', '')
            ->distinct()
            ->orderBy('origin_education_level')
            ->pluck('origin_education_level', 'origin_education_level')
            ->all();

        $legacy = __('academic.students.options.origin_education_level');
        $legacyOptions = is_array($legacy) ? $legacy : [];

        return $fromRef + $legacyOptions + $fromStudents;
    }

    /**
     * Resolve education level select options.
     *
     * @return array<string, string>
     */
    private static function educationLevelOptions(): array
    {
        $levels = RefEducationLevel::query()
            ->orderBy('sort_order')
            ->pluck('name', 'code')
            ->all();

        if ($levels !== []) {
            return $levels;
        }

        return [
            'SD' => 'SD',
            'SMP' => 'SMP',
            'SMA' => 'SMA/SMK/MA',
            'D3' => 'D3',
            'S1' => 'S1',
            'S2' => 'S2',
            'S3' => 'S3',
        ];
    }

    /**
     * Resolve learning system select options combining master RefLearningSystem and existing student values.
     *
     * @return array<string, string>
     */
    public static function learningSystemOptions(): array
    {
        $fromRef = RefLearningSystem::query()
            ->orderBy('code')
            ->pluck('name', 'name')
            ->all();

        $fromStudents = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('learning_system')
            ->where('learning_system', '!=', '')
            ->distinct()
            ->orderBy('learning_system')
            ->pluck('learning_system', 'learning_system')
            ->all();

        return array_merge($fromRef, $fromStudents);
    }

    /**
     * Resolve student status options dynamically from RefStudentStatus with enum fallback.
     *
     * @return array<string, string>
     */
    public static function studentStatusOptions(): array
    {
        $fromRef = RefStudentStatus::query()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefStudentStatus $status): array => [
                $status->code => sprintf('%s - %s', $status->code, $status->name),
            ])
            ->all();

        if ($fromRef !== []) {
            return $fromRef;
        }

        return StudentStatusCode::options();
    }

    /**
     * Resolve residence type options dynamically from RefResidenceType while preserving existing values.
     *
     * @return array<string, string>
     */
    public static function residenceTypeOptions(): array
    {
        $fromRef = RefResidenceType::query()
            ->orderBy('code')
            ->pluck('name', 'name')
            ->all();

        $fromStudents = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('residence_status')
            ->where('residence_status', '!=', '')
            ->distinct()
            ->orderBy('residence_status')
            ->pluck('residence_status', 'residence_status')
            ->all();

        $legacy = __('academic.students.options.residence_status');
        $legacyOptions = is_array($legacy) ? $legacy : [];

        return $fromRef + $fromStudents + $legacyOptions;
    }

    /**
     * Resolve transportation options dynamically from RefTransportation while preserving existing values.
     *
     * @return array<string, string>
     */
    public static function transportationOptions(): array
    {
        $fromRef = RefTransportation::query()
            ->orderBy('code')
            ->pluck('name', 'name')
            ->all();

        $fromStudents = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('transportation')
            ->where('transportation', '!=', '')
            ->distinct()
            ->orderBy('transportation')
            ->pluck('transportation', 'transportation')
            ->all();

        return $fromRef + $fromStudents + [
            'Sepeda Motor' => 'Sepeda Motor',
        ];
    }

    /**
     * Resolve special needs options dynamically from RefSpecialNeed while preserving existing values.
     *
     * @return array<string, string>
     */
    public static function specialNeedOptions(): array
    {
        $fromRef = RefSpecialNeed::query()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefSpecialNeed $item): array => [
                $item->name => sprintf('%s - %s', $item->code, $item->name),
            ])
            ->all();

        $fromStudents = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('special_needs')
            ->where('special_needs', '!=', '')
            ->distinct()
            ->orderBy('special_needs')
            ->pluck('special_needs', 'special_needs')
            ->all();

        return [
            'Tidak Ada' => __('academic.students.options.no_special_needs'),
        ] + $fromRef + $fromStudents;
    }

    /**
     * Resolve distinct cohort year options for table filtering.
     *
     * @return array<int, string>
     */
    public static function cohortYearOptions(): array
    {
        $years = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('cohort_year')
            ->distinct()
            ->orderByDesc('cohort_year')
            ->pluck('cohort_year')
            ->mapWithKeys(static fn (mixed $year): array => [(int) $year => (string) $year])
            ->all();

        if ($years === []) {
            $current = (int) now()->format('Y');

            return [$current => (string) $current];
        }

        return $years;
    }

    /**
     * Resolve distinct curriculum year options for table filtering.
     *
     * @return array<string, string>
     */
    public static function curriculumYearOptions(): array
    {
        return Student::query()
            ->withoutUnitScope()
            ->whereNotNull('curriculum_year')
            ->where('curriculum_year', '!=', '')
            ->distinct()
            ->orderByDesc('curriculum_year')
            ->pluck('curriculum_year', 'curriculum_year')
            ->all();
    }
}
