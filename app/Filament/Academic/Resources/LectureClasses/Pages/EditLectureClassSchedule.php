<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Dedicated in-class Jadwal Perkuliahan Edit page ({record}/jadwal-perkuliahan/{session}/edit)
 * inside LectureClassResource, preserving the left Kelas Kuliah sub-navigation with
 * Jadwal Perkuliahan highlighted.
 */
class EditLectureClassSchedule extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.edit-lecture-class-schedule';

    public int $sessionId = 0;

    /**
     * Form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_schedules.detail.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_schedules.detail.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_schedules.detail.edit_breadcrumb');
    }

    /**
     * Authorize edit access using the parent LectureClassResource edit policy.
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

    public function mount(int|string $record, int|string $session): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $sessionModel = $this->resolveSessionRecord($session);
        $this->sessionId = (int) $sessionModel->getKey();

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $lecturers = [];
        foreach ($sessionModel->sessionLecturers as $row) {
            $lecturers[] = [
                'employee_id' => (int) $row->employee_id,
                'is_substitute' => $row->is_substitute ? '1' : '0',
            ];
        }

        $plannedTopic = filled($sessionModel->planned_topic)
            ? (string) $sessionModel->planned_topic
            : app(LectureSessionService::class)->resolveDefaultPlannedTopic($sessionModel);

        $this->form->fill([
            'session_number' => (int) $sessionModel->session_number,
            'session_date' => $sessionModel->session_date?->format('Y-m-d'),
            'start_time' => substr((string) $sessionModel->start_time, 0, 5),
            'end_time' => substr((string) $sessionModel->end_time, 0, 5),
            'meeting_type_id' => $sessionModel->meeting_type_id,
            'status' => (string) $sessionModel->status,
            'learning_method' => (string) ($sessionModel->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
            'room_id' => $sessionModel->room_id,
            'room_notes' => $sessionModel->room_notes,
            'session_lecturers' => $lecturers,
            'material_attachments' => is_array($sessionModel->material_attachments) ? $sessionModel->material_attachments : [],
            'material_url' => $sessionModel->material_url,
            'attendance_document_path' => $sessionModel->attendance_document_path,
            'journal_document_path' => $sessionModel->journal_document_path,
            'planned_topic' => $plannedTopic,
            'actual_topic' => $sessionModel->actual_topic,
        ]);
    }

    /**
     * Save edits atomically, tracking Pengisi Materi on first non-empty Realisasi Materi,
     * syncing lecturers and timestamps, then redirecting to ViewLectureClassSchedule.
     */
    public function save(): void
    {
        abort_unless($this->record instanceof LectureClass && LectureClassResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        $startTime = substr(trim((string) ($state['start_time'] ?? '')), 0, 5);
        $endTime = substr(trim((string) ($state['end_time'] ?? '')), 0, 5);

        if ($startTime !== '' && $endTime !== '' && $endTime <= $startTime) {
            Notification::make()
                ->danger()
                ->title(__('academic.class_data.class_schedules.errors.end_time_before_start'))
                ->send();

            return;
        }

        $status = (string) ($state['status'] ?? LectureClassSession::STATUS_SCHEDULED);
        $plannedPlain = trim(strip_tags((string) ($state['planned_topic'] ?? '')));
        $actualPlain = trim(strip_tags((string) ($state['actual_topic'] ?? '')));

        if ($status === LectureClassSession::STATUS_COMPLETED && ($plannedPlain === '' || $actualPlain === '')) {
            Notification::make()
                ->danger()
                ->title(__('academic.class_data.class_schedules.detail.errors.topics_required_when_completed'))
                ->send();

            return;
        }

        // Normalize blank rich-text HTML cleanly to null
        $state['planned_topic'] = $plannedPlain !== '' ? (string) $state['planned_topic'] : null;
        $state['actual_topic'] = $actualPlain !== '' ? (string) $state['actual_topic'] : null;

        // Normalize substitute selector string ('0'|'1') to boolean
        $lecturers = [];
        foreach (is_array($state['session_lecturers'] ?? null) ? $state['session_lecturers'] : [] as $row) {
            if (! is_array($row) || ! is_numeric($row['employee_id'] ?? null)) {
                continue;
            }

            $lecturers[] = [
                'employee_id' => (int) $row['employee_id'],
                'is_substitute' => (string) ($row['is_substitute'] ?? '0') === '1',
            ];
        }
        $state['session_lecturers'] = $lecturers;

        $session = $this->resolveSessionRecord($this->sessionId);

        app(LectureSessionService::class)->updateSessionFromForm(
            $session,
            $state,
            Auth::user(),
        );

        Notification::make()
            ->success()
            ->title(__('academic.class_data.class_schedules.detail.notifications.saved'))
            ->send();

        $this->redirect(LectureClassResource::getUrl('view-schedule', [
            'record' => $this->record,
            'session' => $this->sessionId,
        ]));
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_schedules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => LectureClassResource::getUrl('schedules', ['record' => $this->record])),

            Action::make('save')
                ->label(__('academic.class_data.class_schedules.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancel')
                ->label(__('academic.class_data.class_schedules.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => LectureClassResource::getUrl('view-schedule', [
                    'record' => $this->record,
                    'session' => $this->sessionId,
                ])),

            Action::make('delete')
                ->label(__('academic.class_data.class_schedules.detail.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof LectureClass && LectureClassResource::canEdit($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.class_data.lecture_sessions.modals.delete_heading'))
                ->modalDescription(__('academic.class_data.lecture_sessions.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.class_data.class_schedules.detail.actions.delete'))
                ->action(function (): void {
                    abort_unless($this->record instanceof LectureClass && LectureClassResource::canEdit($this->record), 403);

                    $session = $this->resolveSessionRecord($this->sessionId);
                    $session->delete();

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.lecture_sessions.notifications.deleted'))
                        ->send();

                    $this->redirect(LectureClassResource::getUrl('schedules', ['record' => $this->record]));
                }),
        ];
    }

    /**
     * Native Filament 5 Edit Schedule form: Detail Jadwal, Dosen Pengajar, and Materi.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                // Section 1: Detail Jadwal
                Section::make(__('academic.class_data.class_schedules.detail.sections.schedule_detail'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextInput::make('session_number')
                                ->label(__('academic.class_data.class_schedules.fields.session_number'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(99)
                                ->required(),

                            DatePicker::make('session_date')
                                ->label(__('academic.class_data.class_schedules.detail.fields.session_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->live()
                                ->required()
                                ->hintAction($this->makeFindAvailableRoomAction()),

                            Select::make('start_time')
                                ->label(__('academic.class_data.class_schedules.fields.start_time'))
                                ->options(fn (): array => LectureSessionResource::timeSlotOptionsForRecord($this->findSessionOrNull()))
                                ->native(true)
                                ->live()
                                ->required(),

                            Select::make('end_time')
                                ->label(__('academic.class_data.class_schedules.fields.end_time'))
                                ->options(fn (): array => LectureSessionResource::timeSlotOptionsForRecord($this->findSessionOrNull()))
                                ->native(true)
                                ->live()
                                ->required(),

                            Select::make('meeting_type_id')
                                ->label(__('academic.class_data.class_schedules.fields.meeting_type'))
                                ->options(static fn (): array => app(LectureClassService::class)->getMeetingTypeOptions())
                                ->placeholder(__('academic.class_data.class_schedules.placeholders.select_meeting_type'))
                                ->searchable()
                                ->native(false)
                                ->nullable(),
                        ])->columns(1),

                        Group::make([
                            Select::make('status')
                                ->label(__('academic.class_data.class_schedules.columns.status'))
                                ->options(static fn (): array => LectureSessionService::sessionStatusOptions())
                                ->native(false)
                                ->live()
                                ->required()
                                ->helperText(__('academic.class_data.class_schedules.detail.helpers.status_topics_required')),

                            Select::make('learning_method')
                                ->label(__('academic.class_data.class_schedules.fields.learning_method'))
                                ->options(static fn (): array => LectureClassService::learningMethodOptions())
                                ->native(false)
                                ->live()
                                ->required(),

                            Select::make('room_id')
                                ->label(__('academic.class_data.class_schedules.fields.room'))
                                ->options(static fn (): array => app(LectureClassService::class)->getRoomOptions())
                                ->placeholder(__('academic.class_data.class_schedules.placeholders.select_room'))
                                ->searchable()
                                ->native(false)
                                ->required(static fn (Get $get): bool => (string) ($get('learning_method') ?? LectureClass::LEARNING_METHOD_OFFLINE) !== LectureClass::LEARNING_METHOD_ONLINE)
                                ->nullable(),

                            TextInput::make('room_notes')
                                ->label(__('academic.class_data.class_schedules.detail.fields.room_notes'))
                                ->maxLength(255)
                                ->nullable(),
                        ])->columns(1),
                    ]),

                // Section 2: Dosen Pengajar
                Section::make(__('academic.class_data.class_schedules.detail.sections.lecturers'))
                    ->schema([
                        Repeater::make('session_lecturers')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.class_data.class_schedules.detail.actions.add_lecturer'))
                            ->reorderable(false)
                            ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                Select::make('employee_id')
                                    ->label(__('academic.class_data.class_schedules.fields.lecturers'))
                                    ->options(static fn (): array => self::getLecturerNameNipOptions())
                                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.select_lecturer'))
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 8]),

                                Select::make('is_substitute')
                                    ->label(__('academic.class_data.class_schedules.detail.fields.lecturer_role'))
                                    ->options(static fn (): array => [
                                        '0' => __('academic.class_data.class_schedules.detail.roles.primary'),
                                        '1' => __('academic.class_data.class_schedules.detail.roles.substitute'),
                                    ])
                                    ->default('0')
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'md' => 4]),
                            ]),
                    ]),

                // Section 3: Materi
                Section::make(__('academic.class_data.class_schedules.detail.sections.materials'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        FileUpload::make('material_attachments')
                            ->label(__('academic.class_data.class_schedules.detail.fields.material_attachments'))
                            ->multiple()
                            ->disk('public')
                            ->directory('session-materials')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable()
                            ->nullable()
                            ->columnSpanFull(),

                        TextInput::make('material_url')
                            ->label(__('academic.class_data.class_schedules.detail.fields.material_url'))
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://...')
                            ->nullable()
                            ->columnSpanFull(),

                        FileUpload::make('attendance_document_path')
                            ->label(__('academic.class_data.class_schedules.detail.fields.attendance_document'))
                            ->disk('public')
                            ->directory('session-attendance-docs')
                            ->visibility('public')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(2048)
                            ->helperText(__('academic.class_data.class_schedules.detail.helpers.pdf_jpg_2mb'))
                            ->downloadable()
                            ->openable()
                            ->nullable(),

                        FileUpload::make('journal_document_path')
                            ->label(__('academic.class_data.class_schedules.detail.fields.journal_document'))
                            ->disk('public')
                            ->directory('session-journal-docs')
                            ->visibility('public')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(2048)
                            ->helperText(__('academic.class_data.class_schedules.detail.helpers.pdf_jpg_2mb'))
                            ->downloadable()
                            ->openable()
                            ->nullable(),

                        RichEditor::make('planned_topic')
                            ->label(__('academic.class_data.class_schedules.detail.fields.planned_topic'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->required(static fn (Get $get): bool => (string) $get('status') === LectureClassSession::STATUS_COMPLETED)
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('actual_topic')
                            ->label(__('academic.class_data.class_schedules.detail.fields.actual_topic'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->required(static fn (Get $get): bool => (string) $get('status') === LectureClassSession::STATUS_COMPLETED)
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Build searchable active employee options formatted as "{name} · {nip}".
     *
     * @return array<int, string>
     */
    private static function getLecturerNameNipOptions(): array
    {
        return Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(static function (Employee $employee): array {
                $name = (string) ($employee->full_name_with_titles ?: $employee->full_name);
                $identifier = filled($employee->nip)
                    ? (string) $employee->nip
                    : (filled($employee->nidn) ? (string) $employee->nidn : '-');

                return [(int) $employee->getKey() => sprintf('%s · %s', $name, $identifier)];
            })
            ->all();
    }

    /**
     * Build the "Cari waktu & ruang" hint action modal querying LectureSessionService::findAvailableRooms().
     */
    private function makeFindAvailableRoomAction(): Action
    {
        return Action::make('findAvailableRoom')
            ->label(__('academic.class_data.class_schedules.actions.find_room'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->button()
            ->size('xs')
            ->modalHeading(__('academic.class_data.lecture_sessions.room_modal.heading'))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.room_modal.apply'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.close'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
            ->schema(function (Get $get): array {
                $date = trim((string) ($get('session_date') ?? now()->toDateString()));
                $startTime = substr(trim((string) ($get('start_time') ?? '08:00')), 0, 5);
                $endTime = substr(trim((string) ($get('end_time') ?? '09:40')), 0, 5);

                $rooms = app(LectureSessionService::class)->findAvailableRooms(
                    date: $date,
                    startTime: $startTime,
                    endTime: $endTime,
                    excludeSessionId: $this->sessionId > 0 ? $this->sessionId : null,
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

    /**
     * Resolve the session strictly scoped to the parent LectureClass.
     */
    private function resolveSessionRecord(int|string $session): LectureClassSession
    {
        /** @var LectureClass $class */
        $class = $this->record;

        /** @var LectureClassSession $model */
        $model = $class->sessions()
            ->with([
                'lectureClass.course.learningPlans',
                'sessionLecturers.employee',
            ])
            ->whereKey($session)
            ->firstOrFail();

        return $model;
    }

    /**
     * Safely resolve current session for time slot select hydration.
     */
    private function findSessionOrNull(): ?LectureClassSession
    {
        if (! $this->record instanceof LectureClass || $this->sessionId <= 0) {
            return null;
        }

        return $this->record->sessions()->whereKey($this->sessionId)->first();
    }
}
