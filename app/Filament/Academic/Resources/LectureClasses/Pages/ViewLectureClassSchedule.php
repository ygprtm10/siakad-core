<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use Livewire\Attributes\Computed;

/**
 * Dedicated in-class Jadwal Perkuliahan Detail View page ({record}/jadwal-perkuliahan/{session})
 * inside LectureClassResource, preserving the left Kelas Kuliah sub-navigation with
 * Jadwal Perkuliahan highlighted.
 */
class ViewLectureClassSchedule extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-schedule';

    public int $sessionId = 0;

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free hydrated schedule detail view payload.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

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
        return __('academic.class_data.class_schedules.detail.view_breadcrumb');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record, int|string $session): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $sessionModel = $this->resolveSessionRecord($session);
        $this->sessionId = (int) $sessionModel->getKey();

        $this->hydrateViewData($sessionModel);
    }

    /**
     * Determine whether the authenticated user can modify or delete this class schedule.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Sanitized HTML for Rencana Materi (falling back to RPS learning plan when blank).
     */
    #[Computed]
    public function sanitizedPlannedTopicHtml(): ?HtmlString
    {
        $raw = (string) ($this->detailViewData['planned_topic_raw'] ?? '');

        if (trim($raw) === '' || trim(strip_tags($raw)) === '') {
            return null;
        }

        return str($raw)->sanitizeHtml()->toHtmlString();
    }

    /**
     * Sanitized HTML for Realisasi Materi.
     */
    #[Computed]
    public function sanitizedActualTopicHtml(): ?HtmlString
    {
        $raw = (string) ($this->detailViewData['actual_topic_raw'] ?? '');

        if (trim($raw) === '' || trim(strip_tags($raw)) === '') {
            return null;
        }

        return str($raw)->sanitizeHtml()->toHtmlString();
    }

    /**
     * Register all header actions unconditionally and toggle visibility via ->visible(...).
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

            Action::make('addSession')
                ->label(__('academic.class_data.class_schedules.detail.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->modalHeading(__('academic.class_data.class_schedules.add_modal.heading'))
                ->modalWidth('2xl')
                ->modalSubmitActionLabel(__('academic.class_data.class_schedules.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
                ->fillForm(fn (): array => $this->resolveDefaultNewSessionFormState())
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            TextInput::make('session_number')
                                ->label(__('academic.class_data.class_schedules.fields.session_number'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(99)
                                ->required(),

                            DatePicker::make('session_date')
                                ->label(__('academic.class_data.class_schedules.fields.session_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->required(),

                            Select::make('start_time')
                                ->label(__('academic.class_data.class_schedules.fields.start_time'))
                                ->options(static fn (): array => LectureSessionResource::timeSlotOptionsForRecord())
                                ->native(true)
                                ->required(),

                            Select::make('end_time')
                                ->label(__('academic.class_data.class_schedules.fields.end_time'))
                                ->options(static fn (): array => LectureSessionResource::timeSlotOptionsForRecord())
                                ->native(true)
                                ->required(),

                            Select::make('meeting_type_id')
                                ->label(__('academic.class_data.class_schedules.fields.meeting_type'))
                                ->options(static fn (): array => app(LectureClassService::class)->getMeetingTypeOptions())
                                ->native(false)
                                ->searchable()
                                ->required(),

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

                            Select::make('group_number')
                                ->label(__('academic.class_data.class_schedules.fields.group_number'))
                                ->options($this->groupNumberOptions())
                                ->placeholder(__('academic.class_data.class_schedules.placeholders.select_group'))
                                ->native(false)
                                ->nullable(),
                        ]),

                    CheckboxList::make('employee_ids')
                        ->label(__('academic.class_data.class_schedules.fields.lecturers'))
                        ->options(fn (): array => $this->record instanceof LectureClass
                            ? app(LectureSessionService::class)->getClassLecturerCheckboxOptions($this->record)
                            : [])
                        ->columns(1),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless($this->canManage(), 403);

                    /** @var LectureClass $class */
                    $class = $this->record;

                    try {
                        $created = app(LectureSessionService::class)->createSessionForClass($class, $data);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.class_schedules.notifications.created'))
                        ->send();

                    $this->redirect(LectureClassResource::getUrl('view-schedule', [
                        'record' => $class,
                        'session' => $created,
                    ]));
                }),

            Action::make('edit')
                ->label(__('academic.class_data.class_schedules.detail.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => LectureClassResource::getUrl('edit-schedule', [
                    'record' => $this->record,
                    'session' => $this->sessionId,
                ])),

            Action::make('delete')
                ->label(__('academic.class_data.class_schedules.detail.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.class_data.lecture_sessions.modals.delete_heading'))
                ->modalDescription(__('academic.class_data.lecture_sessions.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.class_data.class_schedules.detail.actions.delete'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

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
     * Resolve and verify the session belongs to the active LectureClass.
     */
    private function resolveSessionRecord(int|string $session): LectureClassSession
    {
        /** @var LectureClass $class */
        $class = $this->record;

        /** @var LectureClassSession $model */
        $model = $class->sessions()
            ->with([
                'lectureClass.course.learningPlans',
                'meetingType',
                'room',
                'sessionLecturers.employee',
                'topicFilledByEmployee',
                'topicFilledByUser',
            ])
            ->whereKey($session)
            ->firstOrFail();

        return $model;
    }

    /**
     * Populate logic-free view arrays for the Blade template.
     */
    private function hydrateViewData(LectureClassSession $session): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $sessionService = app(LectureSessionService::class);
        $statusLabels = LectureSessionService::sessionStatusOptions();
        $methodLabels = LectureClassService::learningMethodOptions();

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $lecturers = [];
        $index = 1;
        foreach ($session->sessionLecturers as $row) {
            $employee = $row->employee;
            $nip = $employee instanceof Employee
                ? (filled($employee->nip) ? (string) $employee->nip : (filled($employee->nidn) ? (string) $employee->nidn : '-'))
                : '-';
            $name = $employee instanceof Employee
                ? (string) ($employee->full_name_with_titles ?: $employee->full_name)
                : '-';

            $lecturers[] = [
                'label' => __('academic.class_data.class_schedules.detail.lecturer_row_label', ['number' => $index++]),
                'display' => sprintf('%s - %s', $nip, $name),
                'is_substitute' => (bool) $row->is_substitute,
            ];
        }

        $plannedTopicRaw = filled($session->planned_topic)
            ? (string) $session->planned_topic
            : (string) ($sessionService->resolveDefaultPlannedTopic($session) ?? '');

        $this->detailViewData = [
            'session_number' => (string) $session->session_number,
            'formatted_date' => $session->formatted_session_date ?? '-',
            'start_time' => substr((string) $session->start_time, 0, 5) ?: '-',
            'end_time' => substr((string) $session->end_time, 0, 5) ?: '-',
            'meeting_type' => (string) ($session->meetingType?->name ?? '-'),
            'status_label' => $statusLabels[(string) $session->status] ?? (string) $session->status,
            'status_color' => LectureSessionService::statusBadgeColor((string) $session->status),
            'learning_method' => $methodLabels[(string) $session->learning_method] ?? (string) $session->learning_method,
            'room' => $session->room_display_label ?? '-',
            'room_notes' => filled($session->room_notes) ? (string) $session->room_notes : '-',
            'lecturers' => $lecturers,
            'material_attachments' => $session->material_attachment_items,
            'material_url' => filled($session->material_url) ? (string) $session->material_url : null,
            'attendance_document_url' => $session->attendance_document_url,
            'attendance_document_filename' => $session->attendance_document_filename,
            'journal_document_url' => $session->journal_document_url,
            'journal_document_filename' => $session->journal_document_filename,
            'planned_topic_raw' => $plannedTopicRaw,
            'actual_topic_raw' => (string) ($session->actual_topic ?? ''),
            'topic_filler' => $sessionService->buildTopicFillerName($session),
        ];
    }

    /**
     * Build default form values for the "+ Tambah Baru" modal.
     *
     * @return array<string, mixed>
     */
    private function resolveDefaultNewSessionFormState(): array
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->loadMissing(['weeklySchedules', 'lecturers']);

        $maxSession = (int) ($class->sessions()->max('session_number') ?? 0);
        $firstSlot = $class->weeklySchedules->first();

        return [
            'session_number' => $maxSession + 1,
            'session_date' => now()->toDateString(),
            'start_time' => $firstSlot !== null ? substr((string) $firstSlot->start_time, 0, 5) : '08:00',
            'end_time' => $firstSlot !== null ? substr((string) $firstSlot->end_time, 0, 5) : '09:40',
            'meeting_type_id' => $firstSlot?->meeting_type_id ?? app(LectureClassService::class)->resolveDefaultMeetingTypeId(),
            'learning_method' => (string) ($firstSlot?->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
            'room_id' => $firstSlot?->room_id,
            'group_number' => null,
            'employee_ids' => $class->lecturers
                ->pluck('employee_id')
                ->map(static fn (mixed $id): string => (string) ((int) $id))
                ->unique()
                ->values()
                ->all(),
        ];
    }

    /**
     * Build group number select options (1..10).
     *
     * @return array<int, string>
     */
    private function groupNumberOptions(): array
    {
        $options = [];
        for ($i = 1; $i <= 10; $i++) {
            $options[$i] = (string) $i;
        }

        return $options;
    }
}
