<?php

namespace App\Filament\Academic\Resources\LectureSessions;

use App\Filament\Academic\Resources\LectureSessions\Pages\EditLectureSession;
use App\Filament\Academic\Resources\LectureSessions\Pages\ListLectureSessions;
use App\Filament\Academic\Resources\LectureSessions\Pages\ViewLectureSession;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Data Kelas > Jadwal & Presensi
 * (SEVIMA list-jadwal). Uses the locked $navigationParentItem nested sidebar pattern under
 * 'Data Kelas' (no Filament Cluster) with List, View, and Edit pages.
 */
class LectureSessionResource extends Resource
{
    protected static ?string $model = LectureClassSession::class;

    protected static ?string $slug = 'list-jadwal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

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
        return __('academic.class_data.lecture_sessions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.class_data.lecture_sessions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.class_data.lecture_sessions.plural_label');
    }

    /**
     * Scope sessions to lecture classes visible under the current user's study program unit scope.
     *
     * @return Builder<LectureClassSession>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('lectureClass');
    }

    /**
     * Build time slot options including common campus intervals and the record's existing times.
     *
     * @return array<string, string>
     */
    public static function timeSlotOptionsForRecord(?LectureClassSession $record = null): array
    {
        $options = LectureClassService::timeSlotOptions();

        foreach (['11:40', '13:40', '15:20', '17:20'] as $extra) {
            $options[$extra] = $extra;
        }

        if ($record instanceof LectureClassSession) {
            foreach ([$record->start_time, $record->end_time] as $time) {
                $slot = substr(trim((string) ($time ?? '')), 0, 5);
                if ($slot !== '') {
                    $options[$slot] = $slot;
                }
            }
        }

        ksort($options);

        return $options;
    }

    /**
     * Execute safe single-session deletion with notification feedback.
     */
    public static function handleSingleDelete(LectureClassSession $record): bool
    {
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.class_data.lecture_sessions.notifications.deleted'))
            ->send();

        return true;
    }

    /**
     * Synchronize the Edit form's lecturer_attendances repeater rows whenever session_lecturers changes.
     *
     * @param  array<int|string, mixed>  $sessionLecturers
     */
    public static function syncLecturerAttendanceFormRows(
        array $sessionLecturers,
        Get $get,
        Set $set,
    ): void {
        $existingRows = is_array($get('lecturer_attendances')) ? $get('lecturer_attendances') : [];
        $existingByEmployeeId = [];

        foreach ($existingRows as $row) {
            if (is_array($row) && is_numeric($row['employee_id'] ?? null)) {
                $existingByEmployeeId[(int) $row['employee_id']] = $row;
            }
        }

        $employeeIds = [];
        foreach ($sessionLecturers as $row) {
            if (is_array($row) && is_numeric($row['employee_id'] ?? null)) {
                $id = (int) $row['employee_id'];
                if ($id > 0 && ! in_array($id, $employeeIds, true)) {
                    $employeeIds[] = $id;
                }
            }
        }

        if ($employeeIds === []) {
            $set('lecturer_attendances', []);

            return;
        }

        $employees = Employee::query()
            ->withoutUnitScope()
            ->whereIn('id', $employeeIds)
            ->get()
            ->keyBy('id');

        $synced = [];
        $no = 1;

        foreach ($employeeIds as $empId) {
            /** @var Employee|null $employee */
            $employee = $employees->get($empId);
            $previous = $existingByEmployeeId[$empId] ?? null;

            $nip = $employee instanceof Employee
                ? (filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'))
                : (string) ($previous['nip'] ?? '-');

            $name = $employee instanceof Employee
                ? (string) ($employee->full_name_with_titles ?: $employee->full_name)
                : (string) ($previous['name'] ?? '-');

            $synced[] = [
                'no' => $no++,
                'employee_id' => $empId,
                'nip' => $nip,
                'name' => $name,
                'attendance_status' => $previous['attendance_status'] ?? null,
                'attendance_notes' => $previous['attendance_notes'] ?? '',
            ];
        }

        $set('lecturer_attendances', $synced);
    }

    /**
     * Native Filament 5 Edit form for Jadwal / Jadwal Perkuliahan (Ubah Data).
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Top Read-Only Light-Blue Summary Strip
                SchemaView::make('filament.academic.components.lecture-session-summary-strip')
                    ->viewData(static fn (?LectureClassSession $record): array => [
                        'summary' => $record instanceof LectureClassSession
                            ? app(LectureSessionService::class)->buildSummaryStripData($record)
                            : [
                                'study_program' => '-',
                                'course' => '-',
                                'curriculum' => '-',
                                'capacity' => '0 / 0',
                                'period' => '-',
                                'class_name' => '-',
                                'lecture_system' => '-',
                                'is_impactful_campus' => false,
                            ],
                    ]),

                // 2-Column Editable Session Detail Form
                Section::make(__('academic.class_data.lecture_sessions.sections.session_details'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextInput::make('session_number')
                                ->label(__('academic.class_data.lecture_sessions.fields.session_number'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(99)
                                ->required(),

                            DatePicker::make('session_date')
                                ->label(__('academic.class_data.lecture_sessions.fields.session_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->live()
                                ->required()
                                ->hintAction(self::makeFindAvailableRoomAction()),

                            Select::make('start_time')
                                ->label(__('academic.class_data.lecture_sessions.fields.start_time'))
                                ->options(static fn (?LectureClassSession $record): array => self::timeSlotOptionsForRecord($record))
                                ->native(true)
                                ->live()
                                ->required(),

                            Select::make('end_time')
                                ->label(__('academic.class_data.lecture_sessions.fields.end_time'))
                                ->options(static fn (?LectureClassSession $record): array => self::timeSlotOptionsForRecord($record))
                                ->native(true)
                                ->live()
                                ->required(),

                            Select::make('meeting_type_id')
                                ->label(__('academic.class_data.lecture_sessions.fields.meeting_type'))
                                ->options(static fn (): array => app(LectureClassService::class)->getMeetingTypeOptions())
                                ->placeholder(__('academic.class_data.lecture_sessions.placeholders.select_meeting_type'))
                                ->native(true)
                                ->nullable(),

                            TextInput::make('group_number')
                                ->label(__('academic.class_data.lecture_sessions.fields.group_number'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(99)
                                ->nullable(),

                            Select::make('learning_method')
                                ->label(__('academic.class_data.lecture_sessions.fields.learning_method'))
                                ->options(static fn (): array => LectureClassService::learningMethodOptions())
                                ->native(true)
                                ->live()
                                ->required(),

                            Select::make('room_id')
                                ->label(__('academic.class_data.lecture_sessions.fields.room'))
                                ->options(static fn (): array => app(LectureClassService::class)->getRoomOptions())
                                ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_room'))
                                ->searchable()
                                ->native(false)
                                ->required(static fn (Get $get): bool => (string) ($get('learning_method') ?? LectureClass::LEARNING_METHOD_OFFLINE) !== LectureClass::LEARNING_METHOD_ONLINE)
                                ->nullable(),
                        ])->columns(1),

                        Group::make([
                            Select::make('status')
                                ->label(__('academic.class_data.lecture_sessions.fields.status'))
                                ->options(static fn (): array => LectureSessionService::sessionStatusOptions())
                                ->native(false)
                                ->live()
                                ->required(),

                            TextInput::make('credits')
                                ->label(__('academic.class_data.lecture_sessions.fields.credits'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(20)
                                ->step('0.01')
                                ->nullable(),

                            TextInput::make('location')
                                ->label(__('academic.class_data.lecture_sessions.fields.location'))
                                ->maxLength(255)
                                ->nullable(),

                            Textarea::make('planned_topic')
                                ->label(__('academic.class_data.lecture_sessions.fields.planned_topic'))
                                ->helperText(__('academic.class_data.lecture_sessions.helpers.planned_topic_rps'))
                                ->rows(3)
                                ->nullable(),

                            Textarea::make('actual_topic')
                                ->label(__('academic.class_data.lecture_sessions.fields.actual_topic'))
                                ->rows(3)
                                ->nullable(),

                            Textarea::make('notes')
                                ->label(__('academic.class_data.lecture_sessions.fields.notes'))
                                ->rows(2)
                                ->nullable(),
                        ])->columns(1),
                    ]),

                // Section: Dosen Pengajar (Editable Repeater)
                Section::make(__('academic.class_data.lecture_sessions.sections.lecturers'))
                    ->schema([
                        Repeater::make('session_lecturers')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.class_data.lecture_sessions.actions.add_lecturer'))
                            ->reorderable(false)
                            ->live()
                            ->afterStateUpdated(static function (mixed $state, Get $get, Set $set): void {
                                self::syncLecturerAttendanceFormRows(
                                    is_array($state) ? $state : [],
                                    $get,
                                    $set,
                                );
                            })
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                Select::make('employee_id')
                                    ->label(__('academic.class_data.lecture_sessions.fields.lecturer'))
                                    ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_lecturer'))
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->live()
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 9]),

                                Checkbox::make('is_substitute')
                                    ->label(__('academic.class_data.lecture_sessions.fields.is_substitute'))
                                    ->default(false)
                                    ->inline(false)
                                    ->columnSpan(['default' => 1, 'md' => 3]),
                            ]),
                    ]),

                // Section: Presensi Dosen Pengajar (Gated by Dimulai / Selesai)
                Section::make(__('academic.class_data.lecture_sessions.sections.lecturer_attendance'))
                    ->schema([
                        Callout::make()
                            ->info()
                            ->description(new HtmlString(__('academic.class_data.lecture_sessions.attendance_locked_notice')))
                            ->visible(static fn (Get $get): bool => ! LectureSessionService::isAttendanceEditableStatus($get('status'))),

                        Repeater::make('lecturer_attendances')
                            ->hiddenLabel()
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->compact()
                            ->visible(static fn (Get $get): bool => filled($get('lecturer_attendances')))
                            ->table([
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.no'))->width('4rem'),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.nip'))->width('11rem'),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.lecturer_name')),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.status'))->width('10rem'),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.notes')),
                            ])
                            ->schema([
                                Group::make([
                                    TextEntry::make('no')->hiddenLabel()->placeholder('-'),
                                    Hidden::make('employee_id'),
                                ]),
                                TextEntry::make('nip')->hiddenLabel()->placeholder('-'),
                                TextEntry::make('name')->hiddenLabel()->placeholder('-'),
                                Select::make('attendance_status')
                                    ->hiddenLabel()
                                    ->options(static fn (): array => LectureSessionService::attendanceStatusOptions())
                                    ->placeholder(__('academic.class_data.lecture_sessions.placeholders.select_attendance'))
                                    ->native(true)
                                    ->nullable()
                                    ->disabled(static fn (Get $get): bool => ! LectureSessionService::isAttendanceEditableStatus($get('../../status'))),
                                TextInput::make('attendance_notes')
                                    ->hiddenLabel()
                                    ->maxLength(255)
                                    ->nullable()
                                    ->disabled(static fn (Get $get): bool => ! LectureSessionService::isAttendanceEditableStatus($get('../../status'))),
                            ]),

                        TextEntry::make('empty_lecturer_attendances')
                            ->hiddenLabel()
                            ->state(__('academic.class_data.lecture_sessions.empty.lecturers'))
                            ->visible(static fn (Get $get): bool => blank($get('lecturer_attendances'))),
                    ]),

                // Section: Presensi Mahasiswa (Gated by Dimulai / Selesai)
                Section::make(__('academic.class_data.lecture_sessions.sections.student_attendance'))
                    ->schema([
                        Callout::make()
                            ->info()
                            ->description(new HtmlString(__('academic.class_data.lecture_sessions.attendance_locked_notice')))
                            ->visible(static fn (Get $get): bool => ! LectureSessionService::isAttendanceEditableStatus($get('status'))),

                        Repeater::make('student_attendances')
                            ->hiddenLabel()
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->compact()
                            ->visible(static fn (Get $get): bool => filled($get('student_attendances')))
                            ->table([
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.no'))->width('4rem'),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.nim'))->width('11rem'),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.student_name')),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.status'))->width('10rem'),
                                TableColumn::make(__('academic.class_data.lecture_sessions.attendance_columns.notes')),
                            ])
                            ->schema([
                                Group::make([
                                    TextEntry::make('no')->hiddenLabel()->placeholder('-'),
                                    Hidden::make('id'),
                                ]),
                                TextEntry::make('student_nim')->hiddenLabel()->placeholder('-'),
                                TextEntry::make('student_name')->hiddenLabel()->placeholder('-'),
                                Select::make('status')
                                    ->hiddenLabel()
                                    ->options(static fn (): array => LectureSessionService::attendanceStatusOptions())
                                    ->placeholder(__('academic.class_data.lecture_sessions.placeholders.select_attendance'))
                                    ->native(true)
                                    ->nullable()
                                    ->disabled(static fn (Get $get): bool => ! LectureSessionService::isAttendanceEditableStatus($get('../../status'))),
                                TextInput::make('notes')
                                    ->hiddenLabel()
                                    ->maxLength(255)
                                    ->nullable()
                                    ->disabled(static fn (Get $get): bool => ! LectureSessionService::isAttendanceEditableStatus($get('../../status'))),
                            ]),

                        TextEntry::make('empty_student_attendances')
                            ->hiddenLabel()
                            ->state(__('academic.class_data.lecture_sessions.empty.students'))
                            ->visible(static fn (Get $get): bool => blank($get('student_attendances'))),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Detail View infolist (ViewLectureSession — Detail Data).
     */
    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Top Read-Only Light-Blue Summary Strip
                SchemaView::make('filament.academic.components.lecture-session-summary-strip')
                    ->viewData(static fn (LectureClassSession $record): array => [
                        'summary' => app(LectureSessionService::class)->buildSummaryStripData($record),
                    ]),

                // 2-Column Session Detail Grid
                Section::make(__('academic.class_data.lecture_sessions.sections.session_details'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextEntry::make('session_number')
                                ->label(__('academic.class_data.lecture_sessions.fields.session_number'))
                                ->weight(FontWeight::SemiBold)
                                ->placeholder('-'),

                            TextEntry::make('formatted_session_date')
                                ->label(__('academic.class_data.lecture_sessions.fields.session_date'))
                                ->weight(FontWeight::SemiBold)
                                ->placeholder('-'),

                            TextEntry::make('start_time')
                                ->label(__('academic.class_data.lecture_sessions.fields.start_time'))
                                ->state(static fn (LectureClassSession $record): string => substr((string) $record->start_time, 0, 5))
                                ->placeholder('-'),

                            TextEntry::make('end_time')
                                ->label(__('academic.class_data.lecture_sessions.fields.end_time'))
                                ->state(static fn (LectureClassSession $record): string => substr((string) $record->end_time, 0, 5))
                                ->placeholder('-'),

                            TextEntry::make('meetingType.name')
                                ->label(__('academic.class_data.lecture_sessions.fields.meeting_type'))
                                ->placeholder('-'),

                            TextEntry::make('group_number')
                                ->label(__('academic.class_data.lecture_sessions.fields.group_number'))
                                ->placeholder('-'),

                            TextEntry::make('learning_method')
                                ->label(__('academic.class_data.lecture_sessions.fields.learning_method'))
                                ->state(static fn (LectureClassSession $record): string => LectureClassService::learningMethodOptions()[$record->learning_method] ?? (string) $record->learning_method)
                                ->placeholder('-'),

                            TextEntry::make('room_display_label')
                                ->label(__('academic.class_data.lecture_sessions.fields.room'))
                                ->placeholder('-'),
                        ])->columns(1),

                        Group::make([
                            TextEntry::make('status')
                                ->label(__('academic.class_data.lecture_sessions.fields.status'))
                                ->state(static fn (LectureClassSession $record): string => LectureSessionService::sessionStatusOptions()[$record->status] ?? (string) $record->status)
                                ->badge()
                                ->color(static fn (LectureClassSession $record): string => LectureSessionService::statusBadgeColor((string) $record->status)),

                            TextEntry::make('effective_credits')
                                ->label(__('academic.class_data.lecture_sessions.fields.credits'))
                                ->state(static fn (LectureClassSession $record): string => LectureClassService::formatSksNumber($record->effective_credits))
                                ->placeholder('-'),

                            TextEntry::make('location')
                                ->label(__('academic.class_data.lecture_sessions.fields.location'))
                                ->placeholder('-'),

                            TextEntry::make('resolved_planned_topic')
                                ->label(__('academic.class_data.lecture_sessions.fields.planned_topic'))
                                ->state(static fn (LectureClassSession $record): ?string => app(LectureSessionService::class)->resolveDefaultPlannedTopic($record))
                                ->helperText(__('academic.class_data.lecture_sessions.helpers.planned_topic_rps'))
                                ->placeholder('-'),

                            TextEntry::make('actual_topic')
                                ->label(__('academic.class_data.lecture_sessions.fields.actual_topic'))
                                ->placeholder('-'),

                            TextEntry::make('notes')
                                ->label(__('academic.class_data.lecture_sessions.fields.notes'))
                                ->placeholder('-'),
                        ])->columns(1),
                    ]),

                // Section: Dosen Pengajar
                Section::make(__('academic.class_data.lecture_sessions.sections.lecturers'))
                    ->schema([
                        SchemaView::make('filament.academic.components.lecture-session-lecturers-readonly')
                            ->viewData(static fn (LectureClassSession $record): array => [
                                'lecturers' => app(LectureSessionService::class)->buildViewAttendanceRows($record)['lecturers'],
                            ]),
                    ]),

                // Section: Presensi Dosen Pengajar
                Section::make(__('academic.class_data.lecture_sessions.sections.lecturer_attendance'))
                    ->schema([
                        Callout::make()
                            ->info()
                            ->description(new HtmlString(__('academic.class_data.lecture_sessions.attendance_locked_notice')))
                            ->visible(static fn (LectureClassSession $record): bool => ! app(LectureSessionService::class)->canEditAttendance($record)),

                        SchemaView::make('filament.academic.components.lecture-session-attendance-table-readonly')
                            ->viewData(static fn (LectureClassSession $record): array => [
                                'rows' => app(LectureSessionService::class)->buildViewAttendanceRows($record)['lecturers'],
                                'identifierKey' => 'nip',
                                'identifierLabel' => __('academic.class_data.lecture_sessions.attendance_columns.nip'),
                                'nameLabel' => __('academic.class_data.lecture_sessions.attendance_columns.lecturer_name'),
                                'emptyMessage' => __('academic.class_data.lecture_sessions.empty.lecturers'),
                            ]),
                    ]),

                // Section: Presensi Mahasiswa
                Section::make(__('academic.class_data.lecture_sessions.sections.student_attendance'))
                    ->schema([
                        Callout::make()
                            ->info()
                            ->description(new HtmlString(__('academic.class_data.lecture_sessions.attendance_locked_notice')))
                            ->visible(static fn (LectureClassSession $record): bool => ! app(LectureSessionService::class)->canEditAttendance($record)),

                        SchemaView::make('filament.academic.components.lecture-session-attendance-table-readonly')
                            ->viewData(static fn (LectureClassSession $record): array => [
                                'rows' => app(LectureSessionService::class)->buildViewAttendanceRows($record)['students'],
                                'identifierKey' => 'nim',
                                'identifierLabel' => __('academic.class_data.lecture_sessions.attendance_columns.nim'),
                                'nameLabel' => __('academic.class_data.lecture_sessions.attendance_columns.student_name'),
                                'emptyMessage' => __('academic.class_data.lecture_sessions.empty.students'),
                            ]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 selectable list table for Jadwal & Presensi (list-jadwal).
     */
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with([
                    'lectureClass.course',
                    'lectureClass.studyProgram',
                    'meetingType',
                    'room',
                    'sessionLecturers.employee',
                    'studentAttendances',
                    'topicFilledByEmployee',
                    'topicFilledByUser',
                ]))
            ->defaultSort('start_time', 'asc')
            ->selectable()
            ->columns([
                TextColumn::make('start_time')
                    ->label(__('academic.class_data.lecture_sessions.columns.schedule'))
                    ->state(static fn (LectureClassSession $record): string => $record->time_range)
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('meetingType.name')
                    ->label(__('academic.class_data.lecture_sessions.columns.type'))
                    ->placeholder('-')
                    ->description(static function (LectureClassSession $record): ?string {
                        $room = $record->room;

                        if (! $room instanceof RefClassroom) {
                            return null;
                        }

                        return sprintf('(%s) %s', $room->code, $room->name);
                    })
                    ->wrap(),

                TextColumn::make('lecture_class_display')
                    ->label(__('academic.class_data.lecture_sessions.columns.lecture_class'))
                    ->state(static function (LectureClassSession $record): string {
                        $class = $record->lectureClass;
                        $course = $class?->course;

                        if ($course instanceof Course && $class instanceof LectureClass) {
                            return sprintf('%s - %s (%s)', $course->code, $course->name, $class->name);
                        }

                        return (string) ($class?->name ?? '-');
                    })
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('lectureClass', static function (Builder $classQuery) use ($like): void {
                                $classQuery->where('lecture_classes.name', 'like', $like)
                                    ->orWhereHas('course', static function (Builder $courseQuery) use ($like): void {
                                        $courseQuery->withoutUnitScope()
                                            ->where('academic_courses.code', 'like', $like)
                                            ->orWhere('academic_courses.name', 'like', $like);
                                    });
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('lectureClass.studyProgram.name')
                    ->label(__('academic.class_data.lecture_sessions.columns.study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('lecturers_display')
                    ->label(__('academic.class_data.lecture_sessions.columns.lecturers'))
                    ->state(static function (LectureClassSession $record): string {
                        $names = $record->sessionLecturers
                            ->map(static fn (LectureClassSessionLecturer $item): ?string => $item->employee?->full_name_with_titles ?: $item->employee?->full_name)
                            ->filter(static fn (?string $name): bool => filled($name))
                            ->values()
                            ->all();

                        return $names !== [] ? implode("\n", $names) : '-';
                    })
                    ->extraAttributes(['style' => 'white-space: pre-line;'])
                    ->wrap(),

                TextColumn::make('session_number')
                    ->label(__('academic.class_data.lecture_sessions.columns.session_short'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('group_number')
                    ->label(__('academic.class_data.lecture_sessions.columns.group_short'))
                    ->state(static fn (LectureClassSession $record): string => (int) ($record->group_number ?? 1) > 1 ? (string) $record->group_number : '')
                    ->alignCenter(),

                TextColumn::make('attendance_summary')
                    ->label(__('academic.class_data.lecture_sessions.columns.attendance'))
                    ->state(static function (LectureClassSession $record): string {
                        $mhsTotal = $record->studentAttendances->count();
                        $mhsPresent = $record->studentAttendances
                            ->where('status', LectureClassSessionStudentAttendance::STATUS_PRESENT)
                            ->count();

                        return __('academic.class_data.lecture_sessions.attendance_ratio.students', [
                            'present' => $mhsPresent,
                            'total' => $mhsTotal,
                        ]);
                    })
                    ->description(static function (LectureClassSession $record): string {
                        $dosenTotal = $record->sessionLecturers->count();
                        $dosenPresent = $record->sessionLecturers
                            ->where('attendance_status', LectureClassSessionLecturer::STATUS_PRESENT)
                            ->count();

                        return __('academic.class_data.lecture_sessions.attendance_ratio.lecturers', [
                            'present' => $dosenPresent,
                            'total' => $dosenTotal,
                        ]);
                    })
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('status')
                    ->label(__('academic.class_data.lecture_sessions.columns.status'))
                    ->formatStateUsing(static fn (string $state): string => LectureSessionService::sessionStatusOptions()[$state] ?? $state)
                    ->badge()
                    ->color(static fn (string $state): string => LectureSessionService::statusBadgeColor($state))
                    ->alignCenter(),

                TextColumn::make('topic_filler_display')
                    ->label(__('academic.class_data.lecture_sessions.columns.topic_filler'))
                    ->state(static fn (LectureClassSession $record): string => app(LectureSessionService::class)->buildTopicFillerName($record))
                    ->wrap(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('startSession')
                        ->label(__('academic.class_data.lecture_sessions.actions.start_session'))
                        ->icon(Heroicon::OutlinedPlay)
                        ->color('info')
                        ->visible(static fn (LectureClassSession $record): bool => ! in_array(
                            (string) $record->status,
                            [LectureClassSession::STATUS_STARTED, LectureClassSession::STATUS_COMPLETED],
                            true,
                        ) && self::canEdit($record))
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedInformationCircle)
                        ->modalIconColor('warning')
                        ->modalAlignment(Alignment::Center)
                        ->modalHeading(__('academic.class_data.lecture_sessions.start_modal.heading'))
                        ->modalDescription(__('academic.class_data.lecture_sessions.start_modal.description'))
                        ->modalCancelActionLabel(__('academic.class_data.lecture_sessions.start_modal.cancel'))
                        ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.start_modal.confirm'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
                        ->action(static function (LectureClassSession $record): void {
                            app(LectureSessionService::class)->startSession($record);

                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.lecture_sessions.notifications.started'))
                                ->send();
                        }),

                    Action::make('changeStatus')
                        ->label(__('academic.class_data.lecture_sessions.actions.change_status'))
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->color('warning')
                        ->visible(static fn (LectureClassSession $record): bool => self::canEdit($record))
                        ->modalHeading(__('academic.class_data.lecture_sessions.status_modal.heading'))
                        ->modalWidth('xl')
                        ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.actions.save'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('academic.class_data.lecture_sessions.actions.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
                        ->fillForm(static fn (LectureClassSession $record): array => [
                            'status' => (string) $record->status,
                        ])
                        ->schema([
                            SchemaView::make('filament.academic.components.lecture-session-status-summary')
                                ->viewData(static fn (LectureClassSession $record): array => [
                                    'summary' => app(LectureSessionService::class)->buildChangeStatusSummaryData($record),
                                ]),

                            Radio::make('status')
                                ->label(__('academic.class_data.lecture_sessions.fields.status'))
                                ->options(static fn (): array => LectureSessionService::sessionStatusOptions())
                                ->inline()
                                ->inlineLabel(false)
                                ->required(),
                        ])
                        ->action(static function (LectureClassSession $record, array $data): void {
                            app(LectureSessionService::class)->changeStatus($record, (string) $data['status']);

                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.lecture_sessions.notifications.status_updated'))
                                ->send();
                        }),
                ])
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->icon('heroicon-m-link')
                    ->color('info')
                    ->tooltip(__('academic.class_data.lecture_sessions.actions.session_actions'))
                    ->visible(static fn (LectureClassSession $record): bool => self::canEdit($record)),

                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->tooltip(__('academic.class_data.lecture_sessions.actions.view')),

                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->tooltip(__('academic.class_data.lecture_sessions.actions.delete'))
                    ->modalHeading(__('academic.class_data.lecture_sessions.modals.delete_heading'))
                    ->modalDescription(__('academic.class_data.lecture_sessions.modals.delete_description')),
            ])
            ->toolbarActions([
                self::makeBulkLecturerAttendanceAction(),
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(static fn (): bool => self::canDeleteAny()),
                ]),
            ])
            ->emptyStateHeading(__('academic.class_data.lecture_sessions.empty.table'));
    }

    /**
     * Build the native Filament 5 toolbar BulkAction for "Presensi Dosen", hidden until
     * at least one table row is selected, using a zero-recursion scalar form state pattern.
     */
    protected static function makeBulkLecturerAttendanceAction(): BulkAction
    {
        return BulkAction::make('lecturer_attendance')
            ->label(static fn (): string => __('academic.class_data.lecture_sessions.actions.lecturer_attendance'))
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('warning')
            ->deselectRecordsAfterCompletion()
            ->modalHeading(static fn (): string => __('academic.class_data.lecture_sessions.bulk_modal.heading'))
            ->modalWidth('3xl')
            ->modalSubmitActionLabel(static fn (): string => __('academic.class_data.lecture_sessions.actions.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action
                ->color('success')
                ->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(static fn (): string => __('academic.class_data.lecture_sessions.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action
                ->color('danger')
                ->icon(Heroicon::OutlinedXMark))
            ->fillForm(static function (Collection $records): array {
                $completedSessionIds = $records
                    ->where('status', LectureClassSession::STATUS_COMPLETED)
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all();

                $defaultOptions = app(LectureSessionService::class)->buildBulkLecturerCheckboxOptions(
                    $completedSessionIds,
                    LectureSessionService::BULK_ROLE_LECTURER,
                );

                return [
                    'completed_session_ids' => $completedSessionIds,
                    'attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                    'lecturer_role' => LectureSessionService::BULK_ROLE_LECTURER,
                    'session_lecturer_ids' => array_map('intval', array_keys($defaultOptions)),
                ];
            })
            ->schema([
                Hidden::make('completed_session_ids'),

                Select::make('attendance_status')
                    ->label(static fn (): string => __('academic.class_data.lecture_sessions.bulk_modal.attendance_status'))
                    ->options(static fn (): array => LectureSessionService::attendanceStatusOptions())
                    ->default(LectureClassSessionLecturer::STATUS_PRESENT)
                    ->native(false)
                    ->required(),

                Radio::make('lecturer_role')
                    ->label(static fn (): string => __('academic.class_data.lecture_sessions.bulk_modal.role_label'))
                    ->options(static fn (): array => [
                        LectureSessionService::BULK_ROLE_LECTURER => __('academic.class_data.lecture_sessions.bulk_modal.role_lecturer'),
                        LectureSessionService::BULK_ROLE_PIC => __('academic.class_data.lecture_sessions.bulk_modal.role_pic'),
                    ])
                    ->default(LectureSessionService::BULK_ROLE_LECTURER)
                    ->inline()
                    ->inlineLabel(false)
                    ->live()
                    ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                        $role = filled($state) ? $state : LectureSessionService::BULK_ROLE_LECTURER;
                        $completedIds = is_array($get('completed_session_ids')) ? $get('completed_session_ids') : [];
                        $options = app(LectureSessionService::class)->buildBulkLecturerCheckboxOptions($completedIds, $role);

                        $set('session_lecturer_ids', array_map('intval', array_keys($options)));
                    }),

                CheckboxList::make('session_lecturer_ids')
                    ->label(static fn (): string => __('academic.class_data.lecture_sessions.bulk_modal.lecturers_label'))
                    ->options(static function (Get $get): array {
                        $completedIds = is_array($get('completed_session_ids')) ? $get('completed_session_ids') : [];
                        $role = is_string($get('lecturer_role')) && $get('lecturer_role') !== ''
                            ? $get('lecturer_role')
                            : LectureSessionService::BULK_ROLE_LECTURER;

                        return app(LectureSessionService::class)->buildBulkLecturerCheckboxOptions($completedIds, $role);
                    })
                    ->bulkToggleable()
                    ->columns(1)
                    ->visible(static fn (Get $get): bool => filled($get('completed_session_ids'))),

                SchemaView::make('filament.academic.components.lecture-session-bulk-attendance-empty')
                    ->visible(static fn (Get $get): bool => blank($get('completed_session_ids'))),
            ])
            ->action(static function (array $data): void {
                $selectedIds = is_array($data['session_lecturer_ids'] ?? null)
                    ? array_values(array_filter(
                        array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $data['session_lecturer_ids']),
                        static fn (int $id): bool => $id > 0,
                    ))
                    : [];

                if ($selectedIds === []) {
                    Notification::make()
                        ->info()
                        ->title(__('academic.class_data.lecture_sessions.notifications.no_completed_lecturer_selected'))
                        ->send();

                    return;
                }

                $updated = app(LectureSessionService::class)->saveBulkLecturerAttendance(
                    $selectedIds,
                    (string) ($data['attendance_status'] ?? LectureClassSessionLecturer::STATUS_PRESENT),
                );

                Notification::make()
                    ->success()
                    ->title(__('academic.class_data.lecture_sessions.notifications.bulk_attendance_saved', [
                        'count' => $updated,
                    ]))
                    ->send();
            });
    }

    /**
     * Build the compact blue "Cari waktu & ruang" helper modal action on Tanggal Jadwal.
     */
    protected static function makeFindAvailableRoomAction(): Action
    {
        return Action::make('findAvailableRoom')
            ->label(__('academic.class_data.lecture_sessions.actions.find_room'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->button()
            ->size('xs')
            ->modalHeading(__('academic.class_data.lecture_sessions.room_modal.heading'))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.room_modal.apply'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.class_data.lecture_sessions.actions.close'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
            ->schema(static function (Get $get, ?LectureClassSession $record): array {
                $date = (string) ($get('session_date') ?? $record?->session_date?->format('Y-m-d') ?? now()->toDateString());
                $startTime = substr((string) ($get('start_time') ?? $record?->start_time ?? '07:00'), 0, 5);
                $endTime = substr((string) ($get('end_time') ?? $record?->end_time ?? '09:30'), 0, 5);

                $rooms = app(LectureSessionService::class)->findAvailableRooms(
                    date: $date,
                    startTime: $startTime,
                    endTime: $endTime,
                    excludeSessionId: $record instanceof LectureClassSession ? (int) $record->getKey() : null,
                );

                $options = $rooms
                    ->mapWithKeys(static fn (RefClassroom $room): array => [
                        (int) $room->getKey() => sprintf(
                            '%s - %s (%s: %d)',
                            $room->code,
                            $room->name,
                            __('academic.class_data.lecture_sessions.room_modal.capacity_short'),
                            (int) $room->capacity,
                        ),
                    ])
                    ->all();

                $components = [
                    Callout::make()
                        ->info()
                        ->description(__('academic.class_data.lecture_sessions.room_modal.slot_summary', [
                            'date' => $date,
                            'start' => $startTime,
                            'end' => $endTime,
                            'count' => count($options),
                        ])),
                ];

                if ($options === []) {
                    $components[] = TextEntry::make('no_rooms')
                        ->hiddenLabel()
                        ->state(__('academic.class_data.lecture_sessions.room_modal.empty'));
                } else {
                    $components[] = Radio::make('selected_room_id')
                        ->label(__('academic.class_data.lecture_sessions.room_modal.select_room'))
                        ->options($options)
                        ->required();
                }

                return $components;
            })
            ->action(static function (array $data, Set $set): void {
                if (filled($data['selected_room_id'] ?? null)) {
                    $set('room_id', (int) $data['selected_room_id']);

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.lecture_sessions.notifications.room_applied'))
                        ->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLectureSessions::route('/'),
            'view' => ViewLectureSession::route('/{record}'),
            'edit' => EditLectureSession::route('/{record}/edit'),
        ];
    }
}
