<?php

namespace App\Filament\Academic\Resources\LectureClasses;

use App\Filament\Academic\Resources\LectureClasses\Pages\AddMultipleLectureClassParticipants;
use App\Filament\Academic\Resources\LectureClasses\Pages\CreateLectureClass;
use App\Filament\Academic\Resources\LectureClasses\Pages\CreateLectureClassExam;
use App\Filament\Academic\Resources\LectureClasses\Pages\EditLectureClass;
use App\Filament\Academic\Resources\LectureClasses\Pages\EditLectureClassExam;
use App\Filament\Academic\Resources\LectureClasses\Pages\EditLectureClassSchedule;
use App\Filament\Academic\Resources\LectureClasses\Pages\ListLectureClasses;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassAttendance;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassAssignments;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassContract;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassExams;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassGrades;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassImpressions;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassLecturers;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassParticipants;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassSchedules;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClass;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassCompositionHistory;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassGradeComposition;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassGradeHistory;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassQuestionnaireRecap;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassRps;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassSchedule;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Services\Academic\LectureClassBatchService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah
 * (SEVIMA list_kelas). Uses the locked $navigationParentItem nested sidebar pattern
 * under 'Data Kelas' (no Filament Cluster).
 *
 * Record sub-navigation (SubNavigationPosition::Start) currently exposes:
 * 1. Detail Kelas (ViewLectureClass / EditLectureClass)
 * 2. Dosen Pengajar (ManageLectureClassLecturers)
 * 3. Peserta Kelas (ManageLectureClassParticipants / AddMultipleLectureClassParticipants)
 * 4. Kontrak Kuliah (ManageLectureClassContract)
 * 5. Jadwal Perkuliahan (ManageLectureClassSchedules / ViewLectureClassSchedule / EditLectureClassSchedule)
 * 6. Presensi Kelas (ManageLectureClassAttendance)
 * 7. Kesan Perkuliahan (ManageLectureClassImpressions)
 * 8. Jadwal Ujian (ManageLectureClassExams / CreateLectureClassExam / EditLectureClassExam)
 * 9. Nilai Perkuliahan (ManageLectureClassGrades / ViewLectureClassGradeHistory / ViewLectureClassGradeComposition / ViewLectureClassCompositionHistory)
 * 10. Rekap Kuesioner (ViewLectureClassQuestionnaireRecap)
 * 11. RPS (ViewLectureClassRps)
 *
 * 12. Tugas Kuliah (ManageLectureClassAssignments)
 */
class LectureClassResource extends Resource
{
    protected static ?string $model = LectureClass::class;

    protected static ?string $slug = 'list-kelas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.class_data.parent_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.lecture_classes.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.class_data.lecture_classes.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.class_data.lecture_classes.plural_label');
    }

    /**
     * Register left record sub-navigation exposing Detail Kelas, Dosen Pengajar,
     * Peserta Kelas, Kontrak Kuliah, Jadwal Perkuliahan, Presensi Kelas,
     * Kesan Perkuliahan, Jadwal Ujian, Nilai Perkuliahan, Rekap Kuesioner, and RPS.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewLectureClass::class,
            ManageLectureClassLecturers::class,
            ManageLectureClassParticipants::class,
            ManageLectureClassContract::class,
            ManageLectureClassAssignments::class,
            ManageLectureClassSchedules::class,
            ManageLectureClassAttendance::class,
            ManageLectureClassImpressions::class,
            ManageLectureClassExams::class,
            ManageLectureClassGrades::class,
            ViewLectureClassQuestionnaireRecap::class,
            ViewLectureClassRps::class,
        ]);

        if ($page instanceof EditLectureClass && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        if ($page instanceof AddMultipleLectureClassParticipants && isset($items[2])) {
            $items[2]->isActiveWhen(static fn (): bool => true);
        }

        if (($page instanceof ViewLectureClassSchedule || $page instanceof EditLectureClassSchedule) && isset($items[4])) {
            $items[4]->isActiveWhen(static fn (): bool => true);
        }

        if (($page instanceof CreateLectureClassExam || $page instanceof EditLectureClassExam) && isset($items[7])) {
            $items[7]->isActiveWhen(static fn (): bool => true);
        }

        if (
            ($page instanceof ViewLectureClassGradeHistory
                || $page instanceof ViewLectureClassGradeComposition
                || $page instanceof ViewLectureClassCompositionHistory)
            && isset($items[8])
        ) {
            $items[8]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    /**
     * Execute safe single-record deletion with confirmation feedback.
     */
    public static function handleSingleDelete(LectureClass $record): bool
    {
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.class_data.lecture_classes.notifications.deleted'))
            ->send();

        return true;
    }

    /**
     * Native Filament 5 Create & Edit form with Periode dan Mata Kuliah,
     * Informasi Kelas, and 4 native tabs including live SKS banner and Lihat Pengajaran modal.
     */
    public static function form(Schema $schema): Schema
    {
        $service = app(LectureClassService::class);
        $defaultPeriodId = $service->resolveDefaultAcademicPeriodId();
        $defaultDates = $service->resolveDefaultPeriodDates($defaultPeriodId);
        $defaultCurriculumYear = $service->resolveDefaultCurriculumYear();
        $defaultLectureSystemId = $service->resolveDefaultLectureSystemId();
        $defaultMeetingTypeId = $service->resolveDefaultMeetingTypeId();
        $hierarchy = $service->getFacultyStudyProgramGroups();
        $lectureSystemOptions = $service->getLectureSystemOptions();
        $studentClassOptions = $service->getStudentClassOptions();

        return $schema
            ->columns(1)
            ->components([
                // Section 1: Periode dan Mata Kuliah (Editable on Create, Read-Only on Edit)
                Section::make(__('academic.class_data.lecture_classes.sections.period_and_course'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('ref_academic_period_id')
                            ->label(__('academic.class_data.lecture_classes.fields.academic_period'))
                            ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                            ->default($defaultPeriodId)
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->visibleOn('create')
                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                $periodId = is_numeric($state) ? (int) $state : null;
                                $dates = app(LectureClassService::class)->resolveDefaultPeriodDates($periodId);
                                $set('start_date', $dates['start_date']);
                                $set('end_date', $dates['end_date']);
                                $set('meeting_count', $dates['meeting_count']);
                            }),

                        Select::make('curriculum_year')
                            ->label(__('academic.class_data.lecture_classes.fields.curriculum_year'))
                            ->options(static fn (): array => app(LectureClassService::class)->getCurriculumYearOptions())
                            ->default($defaultCurriculumYear)
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->visibleOn('create')
                            ->afterStateUpdated(static function (Set $set): void {
                                $set('course_id', null);
                            }),

                        Select::make('study_program_id')
                            ->label(__('academic.class_data.lecture_classes.fields.study_program'))
                            ->options(static fn (): array => app(LectureClassService::class)->getStudyProgramOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->visibleOn('create')
                            ->afterStateUpdated(static function (Set $set): void {
                                $set('course_id', null);
                            }),

                        Select::make('course_id')
                            ->label(__('academic.class_data.lecture_classes.fields.course'))
                            ->options(static fn (Get $get): array => app(LectureClassService::class)->getCourseOptions(
                                is_string($get('curriculum_year')) ? $get('curriculum_year') : null,
                                is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null,
                            ))
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->visibleOn('create'),

                        TextEntry::make('readonly_academic_period')
                            ->label(__('academic.class_data.lecture_classes.fields.academic_period'))
                            ->state(static fn (?LectureClass $record): string => (string) ($record?->academicPeriod?->name ?? '-'))
                            ->weight(FontWeight::SemiBold)
                            ->visibleOn('edit'),

                        TextEntry::make('readonly_curriculum_year')
                            ->label(__('academic.class_data.lecture_classes.fields.curriculum_year'))
                            ->state(static fn (?LectureClass $record): string => (string) ($record?->curriculum_year ?? '-'))
                            ->weight(FontWeight::SemiBold)
                            ->visibleOn('edit'),

                        TextEntry::make('readonly_study_program')
                            ->label(__('academic.class_data.lecture_classes.fields.study_program'))
                            ->state(static fn (?LectureClass $record): string => (string) ($record?->studyProgram?->formatted_name ?? '-'))
                            ->weight(FontWeight::SemiBold)
                            ->visibleOn('edit'),

                        TextEntry::make('readonly_course')
                            ->label(__('academic.class_data.lecture_classes.fields.course'))
                            ->state(static fn (?LectureClass $record): string => $record instanceof LectureClass ? $record->course_display_label : '-')
                            ->weight(FontWeight::SemiBold)
                            ->visibleOn('edit'),
                    ]),

                // Section 2: Informasi Kelas
                Section::make(__('academic.class_data.lecture_classes.sections.class_info'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextInput::make('name')
                                ->label(__('academic.class_data.lecture_classes.fields.name'))
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: LectureClass::class,
                                    column: 'name',
                                    ignoreRecord: true,
                                    modifyRuleUsing: static function (Unique $rule, Get $get, ?LectureClass $record): Unique {
                                        $periodId = is_numeric($get('ref_academic_period_id'))
                                            ? (int) $get('ref_academic_period_id')
                                            : (int) ($record?->ref_academic_period_id ?? 0);
                                        $programId = is_numeric($get('study_program_id'))
                                            ? (int) $get('study_program_id')
                                            : (int) ($record?->study_program_id ?? 0);
                                        $year = is_string($get('curriculum_year')) && $get('curriculum_year') !== ''
                                            ? $get('curriculum_year')
                                            : (string) ($record?->curriculum_year ?? '2026');
                                        $courseId = is_numeric($get('course_id'))
                                            ? (int) $get('course_id')
                                            : (int) ($record?->course_id ?? 0);

                                        return $rule
                                            ->where('ref_academic_period_id', $periodId)
                                            ->where('study_program_id', $programId)
                                            ->where('curriculum_year', $year)
                                            ->where('course_id', $courseId);
                                    },
                                ),

                            Select::make('lecture_system_id')
                                ->label(__('academic.class_data.lecture_classes.fields.lecture_system'))
                                ->options(static fn (): array => app(LectureClassService::class)->getLectureSystemOptions())
                                ->default($defaultLectureSystemId)
                                ->searchable()
                                ->native(false)
                                ->required(),

                            Select::make('student_class_id')
                                ->label(__('academic.class_data.lecture_classes.fields.student_class'))
                                ->options(static fn (): array => app(LectureClassService::class)->getStudentClassOptions())
                                ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_student_class'))
                                ->searchable()
                                ->native(false)
                                ->nullable(),

                            TextInput::make('capacity')
                                ->label(__('academic.class_data.lecture_classes.fields.capacity'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(1000)
                                ->default(50)
                                ->required(),

                            Select::make('class_type')
                                ->label(__('academic.class_data.lecture_classes.fields.class_type'))
                                ->options(static fn (): array => LectureClassService::classTypeOptions())
                                ->default(LectureClass::CLASS_TYPE_CASE_METHOD)
                                ->native(false)
                                ->required(),
                        ])->columns(1),

                        Group::make([
                            DatePicker::make('start_date')
                                ->label(__('academic.class_data.lecture_classes.fields.start_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->default($defaultDates['start_date'])
                                ->native(false)
                                ->nullable(),

                            DatePicker::make('end_date')
                                ->label(__('academic.class_data.lecture_classes.fields.end_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->default($defaultDates['end_date'])
                                ->native(false)
                                ->afterOrEqual('start_date')
                                ->nullable(),

                            TextInput::make('meeting_count')
                                ->label(__('academic.class_data.lecture_classes.fields.meeting_count'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(64)
                                ->default($defaultDates['meeting_count'])
                                ->required(),

                            Checkbox::make('is_impactful_campus')
                                ->label(__('academic.class_data.lecture_classes.fields.is_impactful_campus'))
                                ->default(false),
                        ])->columns(1),
                    ]),

                // 4 Native Filament 5 Tabs
                Tabs::make('lecture_class_form_tabs')
                    ->tabs([
                        // Tab 1: Jadwal dan Dosen Pengajar
                        Tab::make(__('academic.class_data.lecture_classes.tabs.schedule_and_lecturers'))
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->schema([
                                Section::make(__('academic.class_data.lecture_classes.sections.lecturers'))
                                    ->compact()
                                    ->schema([
                                        Radio::make('teaching_method')
                                            ->label(__('academic.class_data.lecture_classes.fields.teaching_method'))
                                            ->options(static fn (): array => LectureClassService::teachingMethodOptions())
                                            ->default(LectureClass::TEACHING_METHOD_SINGLE)
                                            ->inline()
                                            ->inlineLabel(false)
                                            ->live()
                                            ->required(),

                                        Grid::make(['default' => 1, 'lg' => 12])
                                            ->visible(static fn (Get $get): bool => (string) ($get('teaching_method') ?? LectureClass::TEACHING_METHOD_SINGLE) === LectureClass::TEACHING_METHOD_SINGLE)
                                            ->schema([
                                                Select::make('primary_employee_id')
                                                    ->label(__('academic.class_data.lecture_classes.fields.lecturer'))
                                                    ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                                                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_lecturer'))
                                                    ->searchable()
                                                    ->native(false)
                                                    ->live()
                                                    ->nullable()
                                                    ->columnSpan(['default' => 1, 'lg' => 8]),

                                                Actions::make([
                                                    self::makeSingleFormLecturerTeachingAction(),
                                                ])
                                                    ->verticallyAlignEnd()
                                                    ->columnSpan(['default' => 1, 'lg' => 4]),
                                            ]),

                                        Repeater::make('team_lecturers')
                                            ->label(__('academic.class_data.lecture_classes.fields.lecturer'))
                                            ->addActionLabel(__('academic.class_data.lecture_classes.actions.add_lecturer'))
                                            ->defaultItems(1)
                                            ->reorderable(false)
                                            ->visible(static fn (Get $get): bool => (string) ($get('teaching_method') ?? LectureClass::TEACHING_METHOD_SINGLE) === LectureClass::TEACHING_METHOD_TEAM)
                                            ->schema([
                                                Grid::make(['default' => 1, 'lg' => 12])
                                                    ->schema([
                                                        Select::make('employee_id')
                                                            ->label(__('academic.class_data.lecture_classes.fields.lecturer'))
                                                            ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                                                            ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_lecturer'))
                                                            ->searchable()
                                                            ->native(false)
                                                            ->distinct()
                                                            ->live()
                                                            ->required()
                                                            ->columnSpan(['default' => 1, 'lg' => 8]),

                                                        Actions::make([
                                                            self::makeTeamFormLecturerTeachingAction(),
                                                        ])
                                                            ->verticallyAlignEnd()
                                                            ->columnSpan(['default' => 1, 'lg' => 4]),
                                                    ]),
                                            ]),

                                        SchemaView::make('filament.academic.components.lecture-class-sks-banner')
                                            ->visible(static function (Get $get, ?LectureClass $record): bool {
                                                $periodId = self::resolvePeriodIdFromForm($get, $record);

                                                if ($periodId === null) {
                                                    return false;
                                                }

                                                return self::resolveSelectedEmployeeIdsFromForm($get) !== [];
                                            })
                                            ->viewData(static function (Get $get, ?LectureClass $record): array {
                                                $service = app(LectureClassService::class);
                                                $periodId = self::resolvePeriodIdFromForm($get, $record);
                                                $courseId = self::resolveCourseIdFromForm($get, $record);
                                                $employeeIds = self::resolveSelectedEmployeeIdsFromForm($get);

                                                if ($periodId === null || $employeeIds === []) {
                                                    return [
                                                        'summaries' => [],
                                                        'show_lecturer_name' => false,
                                                    ];
                                                }

                                                $currentCredits = $courseId !== null
                                                    ? $service->resolveCourseCredits($courseId)
                                                    : ($record instanceof LectureClass ? $record->effective_credits : 0.0);

                                                $summaries = [];

                                                foreach ($employeeIds as $empId) {
                                                    $summaries[] = $service->getLecturerTeachingSummary(
                                                        employeeId: $empId,
                                                        academicPeriodId: $periodId,
                                                        excludeClassId: $record instanceof LectureClass ? (int) $record->getKey() : null,
                                                        currentClassCredits: $currentCredits,
                                                    );
                                                }

                                                return [
                                                    'summaries' => $summaries,
                                                    'show_lecturer_name' => count($summaries) > 1
                                                        || (string) ($get('teaching_method') ?? LectureClass::TEACHING_METHOD_SINGLE) === LectureClass::TEACHING_METHOD_TEAM,
                                                ];
                                            }),
                                    ]),

                                Section::make(__('academic.class_data.lecture_classes.sections.weekly_schedules'))
                                    ->compact()
                                    ->schema([
                                        Checkbox::make('is_biweekly_schedule')
                                            ->label(__('academic.class_data.lecture_classes.fields.is_biweekly_schedule'))
                                            ->default(false),

                                        Repeater::make('weekly_schedules')
                                            ->hiddenLabel()
                                            ->addActionLabel(__('academic.class_data.lecture_classes.actions.add_schedule'))
                                            ->defaultItems(1)
                                            ->reorderable(false)
                                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                Select::make('day_of_week')
                                                    ->label(__('academic.class_data.lecture_classes.schedule_columns.day'))
                                                    ->options(static fn (): array => LectureClassService::dayOptions())
                                                    ->native(true)
                                                    ->required(),

                                                Select::make('start_time')
                                                    ->label(__('academic.class_data.lecture_classes.schedule_columns.start_time'))
                                                    ->options(static fn (): array => LectureClassService::timeSlotOptions())
                                                    ->native(true)
                                                    ->required(),

                                                Select::make('end_time')
                                                    ->label(__('academic.class_data.lecture_classes.schedule_columns.end_time'))
                                                    ->options(static fn (): array => LectureClassService::timeSlotOptions())
                                                    ->native(true)
                                                    ->required(),

                                                Select::make('meeting_type_id')
                                                    ->label(__('academic.class_data.lecture_classes.schedule_columns.meeting_type'))
                                                    ->options(static fn (): array => app(LectureClassService::class)->getMeetingTypeOptions())
                                                    ->default($defaultMeetingTypeId)
                                                    ->native(true)
                                                    ->nullable(),

                                                Select::make('learning_method')
                                                    ->label(__('academic.class_data.lecture_classes.schedule_columns.learning_method'))
                                                    ->options(static fn (): array => LectureClassService::learningMethodOptions())
                                                    ->default(LectureClass::LEARNING_METHOD_OFFLINE)
                                                    ->native(true)
                                                    ->required(),

                                                Select::make('room_id')
                                                    ->label(__('academic.class_data.lecture_classes.schedule_columns.room'))
                                                    ->options(static fn (): array => app(LectureClassService::class)->getRoomOptions())
                                                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_room'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->native(false)
                                                    ->nullable(),
                                            ]),
                                    ]),
                            ]),

                        // Tab 2: Sebaran Program Studi (University -> Faculty -> Study Program checkboxes)
                        Tab::make(__('academic.class_data.lecture_classes.tabs.distributed_study_programs'))
                            ->icon(Heroicon::OutlinedBuildingLibrary)
                            ->schema(self::buildStudyProgramDistributionSchema($hierarchy)),

                        // Tab 3: Sebaran Sistem Kuliah
                        Tab::make(__('academic.class_data.lecture_classes.tabs.distributed_lecture_systems'))
                            ->icon(Heroicon::OutlinedCog6Tooth)
                            ->schema([
                                Checkbox::make('sebaran_sistem_all')
                                    ->label(__('academic.class_data.lecture_classes.fields.all_lecture_systems'))
                                    ->live()
                                    ->afterStateUpdated(static function (bool $state, Set $set) use ($lectureSystemOptions): void {
                                        $set(
                                            'distributed_lecture_system_ids',
                                            $state ? array_map('strval', array_keys($lectureSystemOptions)) : [],
                                        );
                                    }),

                                CheckboxList::make('distributed_lecture_system_ids')
                                    ->hiddenLabel()
                                    ->options($lectureSystemOptions)
                                    ->columns(['default' => 1, 'md' => 2])
                                    ->live()
                                    ->afterStateUpdated(static function (mixed $state, Set $set) use ($lectureSystemOptions): void {
                                        $selected = is_array($state) ? $state : [];
                                        $allCount = count($lectureSystemOptions);
                                        $set('sebaran_sistem_all', $allCount > 0 && count(array_unique($selected)) === $allCount);
                                    }),
                            ]),

                        // Tab 4: Sebaran Kelas Mahasiswa
                        Tab::make(__('academic.class_data.lecture_classes.tabs.distributed_student_classes'))
                            ->icon(Heroicon::OutlinedUserGroup)
                            ->schema([
                                Checkbox::make('sebaran_kelas_all')
                                    ->label(__('academic.class_data.lecture_classes.fields.all_student_classes'))
                                    ->live()
                                    ->afterStateUpdated(static function (bool $state, Set $set) use ($studentClassOptions): void {
                                        $set(
                                            'distributed_student_class_ids',
                                            $state ? array_map('strval', array_keys($studentClassOptions)) : [],
                                        );
                                    }),

                                CheckboxList::make('distributed_student_class_ids')
                                    ->hiddenLabel()
                                    ->options($studentClassOptions)
                                    ->columns(['default' => 1, 'md' => 2])
                                    ->live()
                                    ->afterStateUpdated(static function (mixed $state, Set $set) use ($studentClassOptions): void {
                                        $selected = is_array($state) ? $state : [];
                                        $allCount = count($studentClassOptions);
                                        $set('sebaran_kelas_all', $allCount > 0 && count(array_unique($selected)) === $allCount);
                                    }),
                            ]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Detail View Infolist (ViewLectureClass).
     */
    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Section 1: Periode dan Mata Kuliah
                Section::make(__('academic.class_data.lecture_classes.sections.period_and_course'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('academicPeriod.name')
                            ->label(__('academic.class_data.lecture_classes.fields.academic_period'))
                            ->weight(FontWeight::SemiBold)
                            ->placeholder('-'),

                        TextEntry::make('curriculum_year')
                            ->label(__('academic.class_data.lecture_classes.fields.curriculum_year'))
                            ->weight(FontWeight::SemiBold)
                            ->placeholder('-'),

                        TextEntry::make('studyProgram.formatted_name')
                            ->label(__('academic.class_data.lecture_classes.fields.study_program'))
                            ->weight(FontWeight::SemiBold)
                            ->placeholder('-'),

                        TextEntry::make('course_display_label')
                            ->label(__('academic.class_data.lecture_classes.fields.course'))
                            ->weight(FontWeight::SemiBold)
                            ->placeholder('-'),
                    ]),

                // Section 2: Informasi Kelas
                Section::make(__('academic.class_data.lecture_classes.sections.class_info'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextEntry::make('name')
                                ->label(__('academic.class_data.lecture_classes.fields.name'))
                                ->weight(FontWeight::SemiBold)
                                ->placeholder('-'),

                            TextEntry::make('lectureSystem.name')
                                ->label(__('academic.class_data.lecture_classes.fields.lecture_system'))
                                ->placeholder('-'),

                            TextEntry::make('studentClass.name')
                                ->label(__('academic.class_data.lecture_classes.fields.student_class'))
                                ->placeholder('-'),

                            TextEntry::make('capacity')
                                ->label(__('academic.class_data.lecture_classes.fields.capacity'))
                                ->placeholder('-'),

                            TextEntry::make('class_type_label')
                                ->label(__('academic.class_data.lecture_classes.fields.class_type'))
                                ->badge()
                                ->color('info'),
                        ])->columns(1),

                        Group::make([
                            TextEntry::make('formatted_start_date')
                                ->label(__('academic.class_data.lecture_classes.fields.start_date'))
                                ->placeholder('-'),

                            TextEntry::make('formatted_end_date')
                                ->label(__('academic.class_data.lecture_classes.fields.end_date'))
                                ->placeholder('-'),

                            TextEntry::make('meeting_count')
                                ->label(__('academic.class_data.lecture_classes.fields.meeting_count'))
                                ->placeholder('-'),

                            IconEntry::make('is_impactful_campus')
                                ->label(__('academic.class_data.lecture_classes.fields.is_impactful_campus'))
                                ->boolean(),
                        ])->columns(1),
                    ]),

                // 4 Native Filament 5 Tabs
                Tabs::make('lecture_class_view_tabs')
                    ->tabs([
                        // Tab 1: Jadwal dan Dosen Pengajar
                        Tab::make(__('academic.class_data.lecture_classes.tabs.schedule_and_lecturers'))
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->schema([
                                Section::make(__('academic.class_data.lecture_classes.sections.lecturers'))
                                    ->compact()
                                    ->schema([
                                        TextEntry::make('teaching_method_label')
                                            ->label(__('academic.class_data.lecture_classes.fields.teaching_method'))
                                            ->weight(FontWeight::SemiBold),

                                        RepeatableEntry::make('lecturers')
                                            ->label(__('academic.class_data.lecture_classes.fields.lecturer'))
                                            ->contained(false)
                                            ->placeholder(__('academic.class_data.lecture_classes.empty.lecturers'))
                                            ->schema([
                                                Grid::make(['default' => 1, 'md' => 12])
                                                    ->schema([
                                                        TextEntry::make('employee_display_label')
                                                            ->hiddenLabel()
                                                            ->weight(FontWeight::Medium)
                                                            ->columnSpan(['default' => 1, 'md' => 8]),

                                                        Actions::make([
                                                            self::makeInfolistLecturerTeachingAction(),
                                                        ])->columnSpan(['default' => 1, 'md' => 4]),
                                                    ]),
                                            ]),
                                    ]),

                                Section::make(__('academic.class_data.lecture_classes.sections.weekly_schedules'))
                                    ->compact()
                                    ->schema([
                                        SchemaView::make('filament.academic.components.lecture-class-weekly-schedules-readonly')
                                            ->viewData(static function (LectureClass $record): array {
                                                $detail = app(LectureClassService::class)->buildReadOnlyDetailViewData($record);

                                                return [
                                                    'is_biweekly_schedule' => $detail['is_biweekly_schedule'],
                                                    'schedules' => $detail['schedules'],
                                                ];
                                            }),
                                    ]),
                            ]),

                        // Tab 2: Sebaran Program Studi
                        Tab::make(__('academic.class_data.lecture_classes.tabs.distributed_study_programs'))
                            ->icon(Heroicon::OutlinedBuildingLibrary)
                            ->schema([
                                SchemaView::make('filament.academic.components.lecture-class-distribution-readonly')
                                    ->viewData(static function (LectureClass $record): array {
                                        $distribution = app(LectureClassService::class)->buildDistributionViewData($record);

                                        return [
                                            'mode' => 'study_programs',
                                            'data' => $distribution['study_programs'],
                                        ];
                                    }),
                            ]),

                        // Tab 3: Sebaran Sistem Kuliah
                        Tab::make(__('academic.class_data.lecture_classes.tabs.distributed_lecture_systems'))
                            ->icon(Heroicon::OutlinedCog6Tooth)
                            ->schema([
                                SchemaView::make('filament.academic.components.lecture-class-distribution-readonly')
                                    ->viewData(static function (LectureClass $record): array {
                                        $distribution = app(LectureClassService::class)->buildDistributionViewData($record);

                                        return [
                                            'mode' => 'lecture_systems',
                                            'data' => $distribution['lecture_systems'],
                                        ];
                                    }),
                            ]),

                        // Tab 4: Sebaran Kelas Mahasiswa
                        Tab::make(__('academic.class_data.lecture_classes.tabs.distributed_student_classes'))
                            ->icon(Heroicon::OutlinedUserGroup)
                            ->schema([
                                SchemaView::make('filament.academic.components.lecture-class-distribution-readonly')
                                    ->viewData(static function (LectureClass $record): array {
                                        $distribution = app(LectureClassService::class)->buildDistributionViewData($record);

                                        return [
                                            'mode' => 'student_classes',
                                            'data' => $distribution['student_classes'],
                                        ];
                                    }),
                            ]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 list table with 7 top filters, 9 columns, View + Delete row actions,
     * and bulk Hapus action.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with([
                    'course',
                    'studyProgram',
                    'lecturers.employee',
                    'weeklySchedules',
                ]))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.class_data.lecture_classes.columns.curriculum'))
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('course_display')
                    ->label(__('academic.class_data.lecture_classes.columns.course'))
                    ->state(static fn (LectureClass $record): string => $record->course_display_label)
                    ->description(static fn (LectureClass $record): HtmlString => new HtmlString(
                        view('filament.academic.components.lecture-class-type-badge', [
                            'label' => $record->class_type_label,
                        ])->render(),
                    ))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->where(static function (Builder $subQuery) use ($like): void {
                                $subQuery->where('lecture_classes.name', 'like', $like)
                                    ->orWhereHas('course', static function (Builder $courseQuery) use ($like): void {
                                        $courseQuery->withoutUnitScope()
                                            ->where('code', 'like', $like)
                                            ->orWhere('name', 'like', $like);
                                    });
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.class_data.lecture_classes.columns.study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('name')
                    ->label(__('academic.class_data.lecture_classes.columns.class_name'))
                    ->weight(FontWeight::SemiBold)
                    ->alignCenter()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('lecturers_display')
                    ->label(__('academic.class_data.lecture_classes.columns.lecturers'))
                    ->state(static function (LectureClass $record): array {
                        $names = $record->lecturers
                            ->map(static fn (LectureClassLecturer $item): ?string => $item->employee?->full_name_with_titles)
                            ->filter(static fn (?string $name): bool => filled($name))
                            ->values()
                            ->all();

                        return $names;
                    })
                    ->listWithLineBreaks()
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('schedules_display')
                    ->label(__('academic.class_data.lecture_classes.columns.weekly_schedules'))
                    ->state(static function (LectureClass $record): array {
                        $formatted = app(LectureClassService::class)->formatWeeklySchedules($record);

                        return $formatted === '-' ? [] : explode("\n", $formatted);
                    })
                    ->listWithLineBreaks()
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('capacity')
                    ->label(__('academic.class_data.lecture_classes.columns.capacity'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('enrolled_count')
                    ->label(__('academic.class_data.lecture_classes.columns.enrolled'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('is_grade_locked')
                    ->label(__('academic.class_data.lecture_classes.columns.grade_locked'))
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('academic.class_data.lecture_classes.grade_lock_status.locked')
                        : __('academic.class_data.lecture_classes.grade_lock_status.unlocked'))
                    ->color(static fn (bool $state): string => $state ? 'success' : 'danger')
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('is_grade_published')
                    ->label(__('academic.class_data.lecture_classes.columns.grade_published'))
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('academic.class_data.lecture_classes.grade_publish_status.published')
                        : __('academic.class_data.lecture_classes.grade_publish_status.hidden'))
                    ->color(static fn (bool $state): string => $state ? 'success' : 'gray')
                    ->extraAttributes(['style' => 'white-space: nowrap;'])
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.class_data.lecture_classes.filters.academic_period'))
                    ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(LectureClassService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('prodi_pengampu')
                    ->label(__('academic.class_data.lecture_classes.filters.study_program'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(LectureClassService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(LectureClassService::class)->applyProdiPengampuFilter($query, $unitKey);
                    }),

                SelectFilter::make('prodi_sebaran')
                    ->label(__('academic.class_data.lecture_classes.filters.distributed_study_program'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(LectureClassService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(LectureClassService::class)->applyProdiSebaranFilter($query, $unitKey);
                    }),

                SelectFilter::make('curriculum_year')
                    ->label(__('academic.class_data.lecture_classes.filters.curriculum_year'))
                    ->options(static fn (): array => app(LectureClassService::class)->getCurriculumYearOptions())
                    ->default(static fn (): string => app(LectureClassService::class)->resolveDefaultCurriculumYear())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('lecture_system_id')
                    ->label(__('academic.class_data.lecture_classes.filters.lecture_system'))
                    ->options(static fn (): array => app(LectureClassService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.all_lecture_systems'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('student_class_id')
                    ->label(__('academic.class_data.lecture_classes.filters.student_class'))
                    ->options(static fn (): array => app(LectureClassService::class)->getStudentClassOptions())
                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.all_student_classes'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('status_type')
                    ->label(__('academic.class_data.lecture_classes.filters.status_type'))
                    ->options(static fn (): array => LectureClassService::statusFilterOptions())
                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.all_statuses'))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(LectureClassService::class)->applyStatusFilter($query, $status);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                Action::make('prerequisites')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->label(__('academic.class_data.assignments.prerequisites'))
                    ->icon(Heroicon::OutlinedLink)
                    ->tooltip(__('academic.class_data.assignments.prerequisites'))
                    ->authorize(fn (LectureClass $record): bool => static::canView($record))
                    ->modalDescription(function (LectureClass $record): string {
                        $rps = app(\App\Services\Academic\LectureClassRpsService::class);
                        $items = $rps->resolvePrerequisites($rps->resolveCurriculumCourse($record), $record->course);

                        return $items ? implode(' • ', $items) : __('academic.class_data.assignments.none');
                    })
                    ->modalSubmitAction(false),
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.lecture_classes.actions.view'))
                    ->tooltip(__('academic.class_data.lecture_classes.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info'),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.lecture_classes.actions.delete'))
                    ->tooltip(__('academic.class_data.lecture_classes.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.class_data.lecture_classes.modals.delete_heading'))
                    ->modalDescription(__('academic.class_data.lecture_classes.modals.delete_description'))
                    ->modalSubmitActionLabel(__('academic.class_data.lecture_classes.actions.delete'))
                    ->successNotification(null)
                    ->action(static function (LectureClass $record): void {
                        self::handleSingleDelete($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('setSelectedStudentClass')
                        ->label(__('class_batch.set_group'))
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->visible(static fn (): bool => self::canCreate())
                        ->modalWidth('lg')
                        ->modalHeading(__('class_batch.group_title'))
                        ->modalSubmitActionLabel(__('class_batch.apply_group'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('class_batch.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            Select::make('student_class_id')
                                ->label(__('academic.class_data.lecture_classes.filters.student_class'))
                                ->options(static fn (): array => app(LectureClassService::class)->getStudentClassOptions())
                                ->placeholder(__('academic.class_data.lecture_classes.placeholders.all_student_classes'))
                                ->nullable(),
                        ])
                        ->action(static function (Collection $records, array $data): void {
                            $count = app(LectureClassBatchService::class)->bulkSetStudentClass(
                                $records,
                                filled($data['student_class_id'] ?? null) ? (int) $data['student_class_id'] : null,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('class_batch.updated', ['count' => $count]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('setSelectedCapacity')
                        ->label(__('class_batch.set_capacity'))
                        ->icon(Heroicon::OutlinedUsers)
                        ->visible(static fn (): bool => self::canCreate())
                        ->modalWidth('lg')
                        ->modalHeading(__('class_batch.set_capacity'))
                        ->modalSubmitActionLabel(__('class_batch.set_capacity'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('class_batch.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            TextInput::make('capacity')
                                ->label(__('class_batch.capacity_label'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(1000)
                                ->default(40)
                                ->required(),
                        ])
                        ->action(static function (Collection $records, array $data): void {
                            $count = app(LectureClassBatchService::class)->bulkSetCapacity(
                                $records,
                                (int) $data['capacity'],
                            );

                            Notification::make()
                                ->success()
                                ->title(__('class_batch.capacity_updated', ['count' => $count, 'capacity' => (int) $data['capacity']]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    self::makeBulkConfirmAction('recalculateSelectedGrades', 'recalculate_grades', 'confirm_recalculate')
                        ->icon(Heroicon::OutlinedCalculator)
                        ->schema([
                            Callout::make(new HtmlString(__('class_batch.recalculate_callout')))
                                ->warning(),
                        ])
                        ->action(static function (Collection $records): void {
                            $result = app(LectureClassBatchService::class)->recalculateGrades($records);

                            Notification::make()
                                ->color(($result['skipped_block'] > 0 || $result['skipped_locked'] > 0) ? 'warning' : 'success')
                                ->title(__('class_batch.recalculate_result', $result))
                                ->send();
                        }),

                    self::makeBulkConfirmAction('resetSelectedGradeComposition', 'reset_composition', 'confirm_reset_composition')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->action(static function (Collection $records): void {
                            $result = app(LectureClassBatchService::class)->resetGradeComposition($records);

                            Notification::make()
                                ->color(($result['skipped_locked'] > 0 || $result['skipped_no_template'] > 0) ? 'warning' : 'success')
                                ->title(__('class_batch.reset_composition_result', $result))
                                ->send();
                        }),

                    self::makeBulkConfirmAction('unlockSelectedGrades', 'unlock_grades', 'confirm_unlock_grades')
                        ->icon(Heroicon::OutlinedLockOpen)
                        ->action(static function (Collection $records): void {
                            $count = app(LectureClassBatchService::class)->lockGrades($records, false);

                            Notification::make()
                                ->success()
                                ->title(__('class_batch.unlock_grades_result', ['count' => $count]))
                                ->send();
                        }),

                    self::makeBulkConfirmAction('lockSelectedGrades', 'lock_grades', 'confirm_lock_grades')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->action(static function (Collection $records): void {
                            $count = app(LectureClassBatchService::class)->lockGrades($records, true);

                            Notification::make()
                                ->success()
                                ->title(__('class_batch.lock_grades_result', ['count' => $count]))
                                ->send();
                        }),

                    self::makeBulkConfirmAction('publishSelectedGrades', 'publish_grades', 'confirm_publish_grades')
                        ->icon(Heroicon::OutlinedEye)
                        ->action(static function (Collection $records): void {
                            $count = app(LectureClassBatchService::class)->publishGrades($records, true);

                            Notification::make()
                                ->success()
                                ->title(__('class_batch.publish_grades_result', ['count' => $count]))
                                ->send();
                        }),

                    self::makeBulkConfirmAction('hideSelectedGrades', 'hide_grades', 'confirm_hide_grades')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->action(static function (Collection $records): void {
                            $count = app(LectureClassBatchService::class)->publishGrades($records, false);

                            Notification::make()
                                ->success()
                                ->title(__('class_batch.hide_grades_result', ['count' => $count]))
                                ->send();
                        }),

                    DeleteBulkAction::make()
                        ->label(__('academic.class_data.lecture_classes.actions.delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('academic.class_data.lecture_classes.modals.bulk_delete_heading'))
                        ->modalDescription(__('academic.class_data.lecture_classes.modals.bulk_delete_description'))
                        ->modalSubmitActionLabel(__('academic.class_data.lecture_classes.actions.delete')),
                ])->label(__('class_batch.selected_actions')),
            ])
            ->emptyStateHeading(__('academic.class_data.lecture_classes.empty.table'));
    }

    /**
     * Build a standardized confirmation BulkAction for class grade management operations.
     */
    private static function makeBulkConfirmAction(string $name, string $labelKey, string $descriptionKey): BulkAction
    {
        return BulkAction::make($name)
            ->label(__('class_batch.'.$labelKey))
            ->visible(static fn (): bool => self::canCreate())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedInformationCircle)
            ->modalIconColor('warning')
            ->modalHeading(__('class_batch.confirm_heading'))
            ->modalDescription(__('class_batch.'.$descriptionKey))
            ->modalCancelActionLabel(__('class_batch.confirm_cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('gray')->outlined())
            ->modalSubmitActionLabel(__('class_batch.confirm_yes'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
            ->deselectRecordsAfterCompletion();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLectureClasses::route('/'),
            'create' => CreateLectureClass::route('/create'),
            'view' => ViewLectureClass::route('/{record}'),
            'edit' => EditLectureClass::route('/{record}/edit'),
            'lecturers' => ManageLectureClassLecturers::route('/{record}/dosen-pengajar'),
            'participants' => ManageLectureClassParticipants::route('/{record}/peserta-kelas'),
            'add-participants' => AddMultipleLectureClassParticipants::route('/{record}/peserta-kelas/tambah-banyak'),
            'assignments' => ManageLectureClassAssignments::route('/{record}/tugas-kuliah'),
            'contract' => ManageLectureClassContract::route('/{record}/kontrak-kuliah'),
            'schedules' => ManageLectureClassSchedules::route('/{record}/jadwal-perkuliahan'),
            'view-schedule' => ViewLectureClassSchedule::route('/{record}/jadwal-perkuliahan/{session}'),
            'edit-schedule' => EditLectureClassSchedule::route('/{record}/jadwal-perkuliahan/{session}/edit'),
            'attendance' => ManageLectureClassAttendance::route('/{record}/presensi-kelas'),
            'impressions' => ManageLectureClassImpressions::route('/{record}/kesan-perkuliahan'),
            'exams' => ManageLectureClassExams::route('/{record}/jadwal-ujian'),
            'create-exam' => CreateLectureClassExam::route('/{record}/jadwal-ujian/tambah'),
            'edit-exam' => EditLectureClassExam::route('/{record}/jadwal-ujian/{exam}/edit'),
            'grades' => ManageLectureClassGrades::route('/{record}/nilai-perkuliahan'),
            'grade-history' => ViewLectureClassGradeHistory::route('/{record}/nilai-perkuliahan/riwayat'),
            'grade-composition' => ViewLectureClassGradeComposition::route('/{record}/nilai-perkuliahan/komposisi'),
            'composition-history' => ViewLectureClassCompositionHistory::route('/{record}/nilai-perkuliahan/komposisi/histori'),
            'questionnaire-recap' => ViewLectureClassQuestionnaireRecap::route('/{record}/rekap-kuesioner'),
            'rps' => ViewLectureClassRps::route('/{record}/rps'),
        ];
    }

    /**
     * Build the hierarchical University -> Faculty -> Study Program checkbox tree
     * for Tab 2 (Sebaran Program Studi).
     *
     * @param  array{
     *     university_name: string,
     *     all_program_ids: list<int>,
     *     faculties: list<array{
     *         faculty_id: int,
     *         faculty_name: string,
     *         program_ids: list<int>,
     *         programs: array<int, string>
     *     }>
     * }  $hierarchy
     * @return list<mixed>
     */
    private static function buildStudyProgramDistributionSchema(array $hierarchy): array
    {
        $faculties = $hierarchy['faculties'];
        $components = [
            Checkbox::make('sebaran_prodi_all')
                ->label($hierarchy['university_name'])
                ->live()
                ->afterStateUpdated(static function (bool $state, Set $set) use ($faculties): void {
                    foreach ($faculties as $faculty) {
                        $fid = $faculty['faculty_id'];
                        $set('sebaran_prodi_faculty_all_'.$fid, $state);
                        $set(
                            'sebaran_prodi_faculty_'.$fid,
                            $state ? array_map('strval', $faculty['program_ids']) : [],
                        );
                    }
                }),
        ];

        foreach ($faculties as $faculty) {
            $fid = $faculty['faculty_id'];
            $programIds = $faculty['program_ids'];
            $programs = $faculty['programs'];

            $components[] = Section::make()
                ->compact()
                ->schema([
                    Checkbox::make('sebaran_prodi_faculty_all_'.$fid)
                        ->label($faculty['faculty_name'])
                        ->live()
                        ->afterStateUpdated(static function (bool $state, Get $get, Set $set) use ($fid, $programIds, $faculties): void {
                            $set(
                                'sebaran_prodi_faculty_'.$fid,
                                $state ? array_map('strval', $programIds) : [],
                            );
                            self::recomputeUniversityProdiCheckbox($get, $set, $faculties);
                        }),

                    CheckboxList::make('sebaran_prodi_faculty_'.$fid)
                        ->hiddenLabel()
                        ->options($programs)
                        ->columns(['default' => 1, 'md' => 2])
                        ->live()
                        ->afterStateUpdated(static function (mixed $state, Get $get, Set $set) use ($fid, $programIds, $faculties): void {
                            $selected = is_array($state) ? array_map('intval', $state) : [];
                            $isFacultyFull = $programIds !== []
                                && count(array_intersect($programIds, $selected)) === count($programIds);
                            $set('sebaran_prodi_faculty_all_'.$fid, $isFacultyFull);
                            self::recomputeUniversityProdiCheckbox($get, $set, $faculties);
                        }),
                ]);
        }

        return $components;
    }

    /**
     * Synchronize the root University checkbox when any faculty or study program checkbox changes.
     *
     * @param  list<array{faculty_id: int, faculty_name: string, program_ids: list<int>, programs: array<int, string>}>  $faculties
     */
    private static function recomputeUniversityProdiCheckbox(Get $get, Set $set, array $faculties): void
    {
        $allChecked = $faculties !== [];

        foreach ($faculties as $faculty) {
            $fid = $faculty['faculty_id'];
            $selected = $get('sebaran_prodi_faculty_'.$fid);
            $selectedInt = is_array($selected) ? array_map('intval', $selected) : [];

            if (count(array_intersect($faculty['program_ids'], $selectedInt)) !== count($faculty['program_ids'])) {
                $allChecked = false;
                break;
            }
        }

        $set('sebaran_prodi_all', $allChecked);
    }

    /**
     * Build the "Lihat Pengajaran" modal action for single-lecturer mode on Create & Edit.
     */
    private static function makeSingleFormLecturerTeachingAction(): Action
    {
        return Action::make('viewSingleLecturerTeaching')
            ->label(__('academic.class_data.lecture_classes.actions.view_teaching'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->disabled(static fn (Get $get, ?LectureClass $record): bool => ! is_numeric($get('primary_employee_id'))
                || self::resolvePeriodIdFromForm($get, $record) === null)
            ->modalHeading(static function (Get $get, ?LectureClass $record): string {
                $summary = self::resolveLecturerSummaryForSingleForm($get, $record);

                return __('academic.class_data.lecture_classes.teaching_modal.heading', [
                    'lecturer' => $summary['employee_label'],
                ]);
            })
            ->modalDescription(static function (Get $get, ?LectureClass $record): string {
                $summary = self::resolveLecturerSummaryForSingleForm($get, $record);

                return __('academic.class_data.lecture_classes.teaching_modal.subheading', [
                    'period' => $summary['period_name'],
                ]);
            })
            ->modalContent(static fn (Get $get, ?LectureClass $record): View => view(
                'filament.academic.components.lecture-class-teaching-modal',
                ['summary' => self::resolveLecturerSummaryForSingleForm($get, $record)],
            ))
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.class_data.lecture_classes.actions.close'));
    }

    /**
     * Build the per-row "Lihat Pengajaran" modal action for team-teaching mode on Create & Edit.
     */
    private static function makeTeamFormLecturerTeachingAction(): Action
    {
        return Action::make('viewTeamLecturerTeaching')
            ->label(__('academic.class_data.lecture_classes.actions.view_teaching'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->disabled(static fn (Get $get, ?LectureClass $record): bool => ! is_numeric($get('employee_id'))
                || self::resolvePeriodIdFromTeamRow($get, $record) === null)
            ->modalHeading(static function (Get $get, ?LectureClass $record): string {
                $summary = self::resolveLecturerSummaryForTeamRow($get, $record);

                return __('academic.class_data.lecture_classes.teaching_modal.heading', [
                    'lecturer' => $summary['employee_label'],
                ]);
            })
            ->modalDescription(static function (Get $get, ?LectureClass $record): string {
                $summary = self::resolveLecturerSummaryForTeamRow($get, $record);

                return __('academic.class_data.lecture_classes.teaching_modal.subheading', [
                    'period' => $summary['period_name'],
                ]);
            })
            ->modalContent(static fn (Get $get, ?LectureClass $record): View => view(
                'filament.academic.components.lecture-class-teaching-modal',
                ['summary' => self::resolveLecturerSummaryForTeamRow($get, $record)],
            ))
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.class_data.lecture_classes.actions.close'));
    }

    /**
     * Build the "Lihat Pengajaran" modal action for each lecturer row on ViewLectureClass.
     */
    private static function makeInfolistLecturerTeachingAction(): Action
    {
        return Action::make('viewInfolistLecturerTeaching')
            ->label(__('academic.class_data.lecture_classes.actions.view_teaching'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->size('sm')
            ->modalHeading(static function (mixed $record): string {
                $summary = self::resolveLecturerSummaryForInfolistRow($record);

                return __('academic.class_data.lecture_classes.teaching_modal.heading', [
                    'lecturer' => $summary['employee_label'],
                ]);
            })
            ->modalDescription(static function (mixed $record): string {
                $summary = self::resolveLecturerSummaryForInfolistRow($record);

                return __('academic.class_data.lecture_classes.teaching_modal.subheading', [
                    'period' => $summary['period_name'],
                ]);
            })
            ->modalContent(static fn (mixed $record): View => view(
                'filament.academic.components.lecture-class-teaching-modal',
                ['summary' => self::resolveLecturerSummaryForInfolistRow($record)],
            ))
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.class_data.lecture_classes.actions.close'));
    }

    /**
     * Resolve period ID from form state or existing LectureClass record.
     */
    private static function resolvePeriodIdFromForm(Get $get, ?LectureClass $record): ?int
    {
        $state = $get('ref_academic_period_id');

        if (is_numeric($state) && (int) $state > 0) {
            return (int) $state;
        }

        return $record instanceof LectureClass ? (int) $record->ref_academic_period_id : null;
    }

    /**
     * Resolve course ID from form state or existing LectureClass record.
     */
    private static function resolveCourseIdFromForm(Get $get, ?LectureClass $record): ?int
    {
        $state = $get('course_id');

        if (is_numeric($state) && (int) $state > 0) {
            return (int) $state;
        }

        return $record instanceof LectureClass ? (int) $record->course_id : null;
    }

    /**
     * Resolve period ID from inside a team_lecturers repeater item.
     */
    private static function resolvePeriodIdFromTeamRow(Get $get, ?LectureClass $record): ?int
    {
        $state = $get('../../ref_academic_period_id');

        if (is_numeric($state) && (int) $state > 0) {
            return (int) $state;
        }

        return $record instanceof LectureClass ? (int) $record->ref_academic_period_id : null;
    }

    /**
     * Resolve course ID from inside a team_lecturers repeater item.
     */
    private static function resolveCourseIdFromTeamRow(Get $get, ?LectureClass $record): ?int
    {
        $state = $get('../../course_id');

        if (is_numeric($state) && (int) $state > 0) {
            return (int) $state;
        }

        return $record instanceof LectureClass ? (int) $record->course_id : null;
    }

    /**
     * Collect selected lecturer IDs from current form state based on teaching_method.
     *
     * @return list<int>
     */
    private static function resolveSelectedEmployeeIdsFromForm(Get $get): array
    {
        $method = (string) ($get('teaching_method') ?? LectureClass::TEACHING_METHOD_SINGLE);

        if ($method === LectureClass::TEACHING_METHOD_TEAM) {
            $rows = $get('team_lecturers');

            if (! is_array($rows)) {
                return [];
            }

            $ids = [];

            foreach ($rows as $row) {
                if (is_array($row) && is_numeric($row['employee_id'] ?? null) && (int) $row['employee_id'] > 0) {
                    $ids[] = (int) $row['employee_id'];
                }
            }

            return array_values(array_unique($ids));
        }

        $primaryId = $get('primary_employee_id');

        return is_numeric($primaryId) && (int) $primaryId > 0 ? [(int) $primaryId] : [];
    }

    /**
     * Compute modal summary data for single-lecturer form mode.
     *
     * @return array<string, mixed>
     */
    private static function resolveLecturerSummaryForSingleForm(Get $get, ?LectureClass $record): array
    {
        $service = app(LectureClassService::class);
        $employeeId = is_numeric($get('primary_employee_id')) ? (int) $get('primary_employee_id') : 0;
        $periodId = self::resolvePeriodIdFromForm($get, $record) ?? 0;
        $courseId = self::resolveCourseIdFromForm($get, $record);
        $credits = $courseId !== null
            ? $service->resolveCourseCredits($courseId)
            : ($record instanceof LectureClass ? $record->effective_credits : 0.0);

        return $service->getLecturerTeachingSummary(
            employeeId: $employeeId,
            academicPeriodId: $periodId,
            excludeClassId: $record instanceof LectureClass ? (int) $record->getKey() : null,
            currentClassCredits: $credits,
        );
    }

    /**
     * Compute modal summary data for a team-teaching repeater row.
     *
     * @return array<string, mixed>
     */
    private static function resolveLecturerSummaryForTeamRow(Get $get, ?LectureClass $record): array
    {
        $service = app(LectureClassService::class);
        $employeeId = is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0;
        $periodId = self::resolvePeriodIdFromTeamRow($get, $record) ?? 0;
        $courseId = self::resolveCourseIdFromTeamRow($get, $record);
        $credits = $courseId !== null
            ? $service->resolveCourseCredits($courseId)
            : ($record instanceof LectureClass ? $record->effective_credits : 0.0);

        return $service->getLecturerTeachingSummary(
            employeeId: $employeeId,
            academicPeriodId: $periodId,
            excludeClassId: $record instanceof LectureClass ? (int) $record->getKey() : null,
            currentClassCredits: $credits,
        );
    }

    /**
     * Compute modal summary data for a lecturer row inside ViewLectureClass.
     *
     * @return array<string, mixed>
     */
    private static function resolveLecturerSummaryForInfolistRow(mixed $record): array
    {
        $service = app(LectureClassService::class);

        if ($record instanceof LectureClassLecturer) {
            $class = $record->lectureClass;

            if ($class instanceof LectureClass) {
                $credits = $record->sks_load !== null
                    ? (float) $record->sks_load
                    : $class->effective_credits;

                return $service->getLecturerTeachingSummary(
                    employeeId: (int) $record->employee_id,
                    academicPeriodId: (int) $class->ref_academic_period_id,
                    excludeClassId: (int) $class->getKey(),
                    currentClassCredits: $credits,
                );
            }
        }

        return [
            'employee_id' => 0,
            'employee_label' => '-',
            'period_name' => '-',
            'taught_sks' => 0.0,
            'after_this_class_sks' => 0.0,
            'max_sks' => 16.0,
            'taught_sks_display' => '0',
            'after_this_class_sks_display' => '0',
            'max_sks_display' => '16',
            'is_over_limit' => false,
            'classes' => [],
        ];
    }
}
