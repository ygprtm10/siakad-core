<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use App\Services\Academic\ThesisProposalService;
use App\Services\Academic\ThesisProposalWorkflowService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Page inside ThesisProposalResource:
 * Jadwal Ujian ({record}/jadwal-ujian).
 *
 * Includes the header Aksi dropdown with 1 item ONLY ("Lihat Rekap Catatan")
 * opening the 2-tab "Rekap Catatan Ujian Proposal" modal (Penguji | Pembimbing).
 */
class ManageThesisProposalExams extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected string $view = 'filament.academic.pages.thesis-proposals.manage-thesis-proposal-exams';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.exams');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.exams.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.exams.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.subnav.exams');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $this->summaryViewData = app(ThesisProposalWorkflowService::class)->buildProposalSummaryHeader($proposal);
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposal
            && ThesisProposalResource::canEdit($this->record);
    }

    /**
     * Shared native Filament 5 exam form schema used by CreateThesisProposalExam and EditThesisProposalExam.
     *
     * @param  Closure(mixed): void|null  $onStageUpdated
     * @return list<Section|Tabs>
     */
    public static function buildExamFormComponents(
        ThesisProposal $proposal,
        ?Closure $onStageUpdated = null,
    ): array {
        $proposal->loadMissing('supervisors.lecturer');
        $lecturerOptions = app(ThesisProposalService::class)->getLecturerOptions();

        $examinerNoteFields = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $examinerNoteFields[] = Textarea::make("examiner_note_{$slot}")
                ->label(static function (Get $get) use ($slot, $lecturerOptions): string {
                    $empId = $get("examiner_{$slot}_id");
                    $name = (is_numeric($empId) && isset($lecturerOptions[(int) $empId]))
                        ? $lecturerOptions[(int) $empId]
                        : __('academic.thesis_proposals.exams.fields.examiner_slot', ['number' => $slot]);

                    return __('academic.thesis_proposals.exams.fields.examiner_note', ['name' => $name]);
                })
                ->placeholder(__('academic.thesis_proposals.exams.placeholders.note'))
                ->rows(3)
                ->nullable();
        }

        $supervisorNoteFields = [];
        if ($proposal->supervisors->isEmpty()) {
            $supervisorNoteFields[] = TextEntry::make('no_supervisors_notice')
                ->hiddenLabel()
                ->state(__('academic.thesis_proposals.exams.modals.no_supervisors_assigned'));
        } else {
            foreach ($proposal->supervisors as $index => $supervisor) {
                /** @var ThesisProposalSupervisor $supervisor */
                $role = __('academic.thesis_proposals.supervisor_role', ['number' => $index + 1]);
                $name = (string) ($supervisor->lecturer?->full_name_with_titles ?? '-');

                $supervisorNoteFields[] = Textarea::make('supervisor_note_'.$supervisor->employee_id)
                    ->label(__('academic.thesis_proposals.exams.fields.supervisor_note', [
                        'role' => $role,
                        'name' => $name,
                    ]))
                    ->placeholder(__('academic.thesis_proposals.exams.placeholders.note'))
                    ->rows(3)
                    ->nullable();
            }
        }

        $stageSelect = Select::make('thesis_proposal_stage_id')
            ->label(__('academic.thesis_proposals.exams.fields.stage'))
            ->placeholder(__('academic.thesis_proposals.exams.placeholders.select_stage'))
            ->options(static fn (): array => app(ThesisProposalWorkflowService::class)->getStageOptions())
            ->native(false)
            ->live()
            ->required();

        if ($onStageUpdated !== null) {
            $stageSelect->afterStateUpdated($onStageUpdated);
        }

        return [
            Section::make(__('academic.thesis_proposals.exams.sections.exam_info'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Group::make([
                        $stageSelect,

                        Checkbox::make('is_retake')
                            ->label(__('academic.thesis_proposals.exams.fields.is_retake_label'))
                            ->default(false),
                    ])->columns(1),

                    Group::make([
                        self::makeExaminerSelect(1, $lecturerOptions),
                        self::makeExaminerSelect(2, $lecturerOptions),
                        self::makeExaminerSelect(3, $lecturerOptions),
                    ])->columns(1),
                ]),

            Section::make(__('academic.thesis_proposals.exams.sections.exam_schedule'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Group::make([
                        Radio::make('room_type')
                            ->label(__('academic.thesis_proposals.exams.fields.room_type'))
                            ->options(static fn (): array => ThesisProposalWorkflowService::roomTypeOptions())
                            ->default(ThesisProposalExam::ROOM_TYPE_OFFLINE)
                            ->inline()
                            ->live()
                            ->required(),

                        DatePicker::make('exam_date')
                            ->label(__('academic.thesis_proposals.exams.fields.exam_date'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->live()
                            ->required()
                            ->hintAction(self::makeFindAvailableRoomAction()),

                        Select::make('room_id')
                            ->label(__('academic.thesis_proposals.exams.fields.room'))
                            ->placeholder(__('academic.thesis_proposals.exams.placeholders.select_room'))
                            ->options(static fn (): array => app(ThesisProposalWorkflowService::class)->getRoomOptions())
                            ->searchable()
                            ->native(false)
                            ->visible(static fn (Get $get): bool => (string) ($get('room_type') ?? ThesisProposalExam::ROOM_TYPE_OFFLINE) === ThesisProposalExam::ROOM_TYPE_OFFLINE)
                            ->required(static fn (Get $get): bool => (string) ($get('room_type') ?? ThesisProposalExam::ROOM_TYPE_OFFLINE) === ThesisProposalExam::ROOM_TYPE_OFFLINE),

                        TextInput::make('meeting_url')
                            ->label(__('academic.thesis_proposals.exams.fields.meeting_url'))
                            ->placeholder(__('academic.thesis_proposals.exams.placeholders.meeting_url'))
                            ->url()
                            ->maxLength(500)
                            ->visible(static fn (Get $get): bool => (string) ($get('room_type') ?? ThesisProposalExam::ROOM_TYPE_OFFLINE) === ThesisProposalExam::ROOM_TYPE_ONLINE)
                            ->nullable(),
                    ])->columns(1),

                    Group::make([
                        Select::make('start_time')
                            ->label(__('academic.thesis_proposals.exams.fields.start_time'))
                            ->placeholder(__('academic.thesis_proposals.exams.placeholders.select_time'))
                            ->options(static fn (): array => LectureClassService::timeSlotOptions())
                            ->native(true)
                            ->live()
                            ->required(),

                        Select::make('end_time')
                            ->label(__('academic.thesis_proposals.exams.fields.end_time'))
                            ->placeholder(__('academic.thesis_proposals.exams.placeholders.select_time'))
                            ->options(static fn (): array => LectureClassService::timeSlotOptions())
                            ->native(true)
                            ->live()
                            ->required()
                            ->rule(static function (Get $get): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    $start = substr(trim((string) ($get('start_time') ?? '')), 0, 5);
                                    $end = substr(trim((string) $value), 0, 5);

                                    if ($start !== '' && $end !== '' && strcmp($end, $start) <= 0) {
                                        $fail(__('academic.thesis_proposals.exams.validation.end_time_after_start'));
                                    }
                                };
                            }),
                    ])->columns(1),
                ]),

            Tabs::make('exam_notes_tabs')
                ->tabs([
                    Tab::make(__('academic.thesis_proposals.exams.tabs.examiner_notes'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema($examinerNoteFields),

                    Tab::make(__('academic.thesis_proposals.exams.tabs.supervisor_notes'))
                        ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->schema($supervisorNoteFields),
                ]),
        ];
    }

    /**
     * Build one searchable Dosen Penguji Select ensuring distinct selections across slots 1..3.
     *
     * @param  array<int, string>  $lecturerOptions
     */
    private static function makeExaminerSelect(int $slot, array $lecturerOptions): Select
    {
        $otherSlots = array_values(array_diff([1, 2, 3], [$slot]));

        return Select::make("examiner_{$slot}_id")
            ->label(__('academic.thesis_proposals.exams.fields.examiner_slot', ['number' => $slot]))
            ->placeholder(__('academic.thesis_proposals.exams.placeholders.select_examiner'))
            ->options($lecturerOptions)
            ->searchable()
            ->native(false)
            ->live()
            ->nullable()
            ->rule(static function (Get $get) use ($otherSlots): Closure {
                return static function (string $attribute, mixed $value, Closure $fail) use ($get, $otherSlots): void {
                    if (! is_numeric($value) || (int) $value <= 0) {
                        return;
                    }

                    $selected = (int) $value;
                    foreach ($otherSlots as $otherSlot) {
                        $otherVal = $get("examiner_{$otherSlot}_id");
                        if (is_numeric($otherVal) && (int) $otherVal === $selected) {
                            $fail(__('academic.thesis_proposals.exams.validation.duplicate_examiner'));

                            return;
                        }
                    }
                };
            });
    }

    /**
     * Build the blue "Cari waktu & ruang" hint action modal reusing LectureSessionService::findAvailableRooms().
     */
    private static function makeFindAvailableRoomAction(): Action
    {
        return Action::make('findAvailableRoom')
            ->label(__('academic.thesis_proposals.exams.actions.find_room'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->button()
            ->size('xs')
            ->visible(static fn (Get $get): bool => (string) ($get('room_type') ?? ThesisProposalExam::ROOM_TYPE_OFFLINE) === ThesisProposalExam::ROOM_TYPE_OFFLINE)
            ->modalHeading(__('academic.class_data.lecture_sessions.room_modal.heading'))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.room_modal.apply'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.thesis_proposals.actions.close'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
            ->schema(static function (Get $get): array {
                $date = trim((string) ($get('exam_date') ?? now()->toDateString()));
                $startTime = substr(trim((string) ($get('start_time') ?? '08:00')), 0, 5);
                $endTime = substr(trim((string) ($get('end_time') ?? '10:00')), 0, 5);

                $rooms = app(LectureSessionService::class)->findAvailableRooms(
                    date: $date,
                    startTime: $startTime,
                    endTime: $endTime,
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
                        ->title(__('academic.thesis_proposals.exams.notifications.room_applied'))
                        ->send();
                }
            });
    }

    /**
     * Register ALL header actions unconditionally.
     * Header Aksi dropdown intentionally contains 1 item ONLY: "Lihat Rekap Catatan".
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('createExam')
                ->label(__('academic.thesis_proposals.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => ThesisProposalResource::getUrl('create-exam', [
                    'record' => $this->record,
                ], panel: 'academic')),

            ActionGroup::make([
                Action::make('viewNotesRecap')
                    ->label(__('academic.thesis_proposals.exams.actions.view_notes_recap'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->modalHeading(__('academic.thesis_proposals.exams.modals.notes_recap_heading'))
                    ->modalWidth('2xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('academic.thesis_proposals.actions.close'))
                    ->modalContent(function (): View {
                        /** @var ThesisProposal $proposal */
                        $proposal = $this->record;

                        return view('filament.academic.components.thesis-proposal-exam-notes-modal', [
                            'recap' => app(ThesisProposalWorkflowService::class)->buildExamNotesRecap($proposal),
                        ]);
                    }),
            ])
                ->label(__('academic.thesis_proposals.exams.actions.action_menu'))
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('warning')
                ->button(),
        ];
    }

    /**
     * Native Filament 5 exam schedules table.
     */
    public function table(Table $table): Table
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        return $table
            ->query(fn (): Builder => ThesisProposalExam::query()
                ->where('thesis_proposal_id', $proposal->getKey())
                ->with(['stage', 'room'])
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('academic.thesis_proposals.exams.columns.actions'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.thesis_proposals.exams.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('stage.name')
                    ->label(__('academic.thesis_proposals.exams.columns.stage'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('exam_date')
                    ->label(__('academic.thesis_proposals.exams.columns.exam_date'))
                    ->formatStateUsing(static fn (ThesisProposalExam $record): string => app(ThesisProposalService::class)
                        ->formatDateShort($record->exam_date))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('start_time')
                    ->label(__('academic.thesis_proposals.exams.columns.start_time'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('end_time')
                    ->label(__('academic.thesis_proposals.exams.columns.end_time'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                IconColumn::make('is_retake')
                    ->label(__('academic.thesis_proposals.exams.columns.is_retake'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('editExam')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.edit'))
                    ->tooltip(__('academic.thesis_proposals.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(fn (): bool => $this->canManage())
                    ->url(fn (ThesisProposalExam $record): string => ThesisProposalResource::getUrl('edit-exam', [
                        'record' => $this->record,
                        'exam' => $record,
                    ], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.delete'))
                    ->tooltip(__('academic.thesis_proposals.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.exams.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.exams.modals.delete_description'))
                    ->successNotificationTitle(__('academic.thesis_proposals.exams.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.exams.empty_table'));
    }
}
