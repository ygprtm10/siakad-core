<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Computed;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Jadwal Perkuliahan ({record}/jadwal-perkuliahan).
 *
 * Displays all dated lecture_class_sessions for the class with:
 * - Header + Tambah single-session modal, Edit Massal inline bulk-edit mode (scheduled rows only,
 *   with Cari waktu & ruang room finder and Mode ringkas toggle), and Aksi > Buat Perencanaan.
 * - Row actions (Mulai Perkuliahan, Ubah Status, View in LectureSessionResource, Delete).
 * - 4 zero-recursion toolbar BulkActions: Set Jenis Pertemuan, Set Metode Pembelajaran,
 *   Set Dosen Pengajar, and Hapus Jadwal.
 */
class ManageLectureClassSchedules extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-schedules';

    public bool $isBulkEditing = false;

    public bool $compactMode = false;

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Ordered display rows for Edit Massal (read-only + scheduled sessions).
     *
     * @var list<array<string, mixed>>
     */
    public array $bulkDisplayRows = [];

    /**
     * Live editable state strictly for 'scheduled' sessions keyed by session ID.
     *
     * @var array<int|string, array<string, mixed>>
     */
    public array $bulkRows = [];

    /**
     * Snapshot of initial bulkRows state to compute changed session count cleanly.
     *
     * @var array<int|string, array<string, mixed>>
     */
    public array $bulkOriginalRows = [];

    /**
     * Precomputed select & checkbox options for Edit Massal controls.
     *
     * @var array<string, array<int|string, string>>
     */
    public array $bulkOptions = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_schedules.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_schedules.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_schedules.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_schedules.navigation_label');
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

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->refreshSummary();
    }

    /**
     * Determine whether the authenticated user can modify class schedules.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Compute how many scheduled sessions have unsaved edits in Edit Massal mode.
     */
    #[Computed]
    public function changedSessionsCount(): int
    {
        $changed = 0;

        foreach ($this->bulkRows as $sessionId => $current) {
            $original = $this->bulkOriginalRows[$sessionId] ?? null;

            if (! is_array($original) || ! is_array($current)) {
                continue;
            }

            if ($this->normalizeBulkRowForDiff($current) !== $this->normalizeBulkRowForDiff($original)) {
                $changed++;
            }
        }

        return $changed;
    }

    /**
     * Enter inline Edit Massal mode, hydrating editable rows strictly for 'scheduled' sessions.
     */
    public function enterBulkEditMode(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $payload = app(LectureSessionService::class)->buildBulkEditPayload($class);

        $this->bulkDisplayRows = $payload['display_rows'];
        $this->bulkRows = $payload['editable_rows'];
        $this->bulkOriginalRows = $payload['editable_rows'];
        $this->bulkOptions = $payload['options'];
        $this->compactMode = false;
        $this->isBulkEditing = true;
    }

    /**
     * Discard unsaved Edit Massal changes and return to the native Filament table view.
     */
    public function cancelBulkEditMode(): void
    {
        $this->isBulkEditing = false;
        $this->compactMode = false;
        $this->bulkDisplayRows = [];
        $this->bulkRows = [];
        $this->bulkOriginalRows = [];
        $this->bulkOptions = [];
        $this->refreshSummary();
    }

    /**
     * Save modified 'scheduled' sessions transactionally via LectureSessionService.
     */
    public function saveBulkEdit(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;

        $changedRows = [];

        foreach ($this->bulkRows as $sessionId => $current) {
            $original = $this->bulkOriginalRows[$sessionId] ?? null;

            if (! is_array($current)) {
                continue;
            }

            if (! is_array($original) || $this->normalizeBulkRowForDiff($current) !== $this->normalizeBulkRowForDiff($original)) {
                $changedRows[$sessionId] = $current;
            }
        }

        if ($changedRows === []) {
            $this->cancelBulkEditMode();

            Notification::make()
                ->info()
                ->title(__('academic.class_data.class_schedules.notifications.bulk_no_changes'))
                ->send();

            return;
        }

        try {
            $result = app(LectureSessionService::class)->saveBulkEditedSessions($class, $changedRows);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->cancelBulkEditMode();
        $this->resetTable();

        Notification::make()
            ->success()
            ->title(__('academic.class_data.class_schedules.notifications.bulk_saved', [
                'count' => $result['updated'],
            ]))
            ->send();
    }

    /**
     * Action modal for "Cari waktu & ruang" per scheduled row inside Edit Massal.
     */
    public function findAvailableRoomAction(): Action
    {
        return Action::make('findAvailableRoom')
            ->label(__('academic.class_data.class_schedules.actions.find_room'))
            ->modalHeading(__('academic.class_data.lecture_sessions.room_modal.heading'))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.room_modal.apply'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.close'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
            ->schema(function (array $arguments): array {
                $sessionId = (int) ($arguments['session_id'] ?? 0);
                $row = $this->bulkRows[$sessionId] ?? [];

                $date = trim((string) ($row['session_date'] ?? now()->toDateString()));
                $startTime = substr(trim((string) ($row['start_time'] ?? '08:00')), 0, 5);
                $endTime = substr(trim((string) ($row['end_time'] ?? '09:40')), 0, 5);

                $rooms = app(LectureSessionService::class)->findAvailableRooms(
                    date: $date,
                    startTime: $startTime,
                    endTime: $endTime,
                    excludeSessionId: $sessionId > 0 ? $sessionId : null,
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
            ->action(function (array $data, array $arguments): void {
                $sessionId = (int) ($arguments['session_id'] ?? 0);

                if ($sessionId > 0 && isset($this->bulkRows[$sessionId]) && filled($data['selected_room_id'] ?? null)) {
                    $this->bulkRows[$sessionId]['room_id'] = (string) ((int) $data['selected_room_id']);

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.lecture_sessions.notifications.room_applied'))
                        ->send();
                }
            });
    }

    /**
     * Register all header actions unconditionally and toggle visibility via ->visible(...).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_schedules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('addSession')
                ->label(__('academic.class_data.class_schedules.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => ! $this->isBulkEditing && $this->canManage())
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
                                ->options(self::groupNumberOptions())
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
                        app(LectureSessionService::class)->createSessionForClass($class, $data);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    }

                    $this->refreshSummary();
                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.class_schedules.notifications.created'))
                        ->send();
                }),

            Action::make('enterBulkEdit')
                ->label(__('academic.class_data.class_schedules.actions.bulk_edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isBulkEditing && $this->canManage())
                ->action(fn () => $this->enterBulkEditMode()),

            ActionGroup::make([
                Action::make('generatePlan')
                    ->label(__('academic.class_data.class_schedules.actions.generate_plan'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedInformationCircle)
                    ->modalIconColor('warning')
                    ->modalAlignment(Alignment::Center)
                    ->modalHeading(__('academic.class_data.class_schedules.plan_modal.heading'))
                    ->modalDescription(__('academic.class_data.class_schedules.plan_modal.description'))
                    ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.cancel'))
                    ->modalSubmitActionLabel(__('academic.class_data.class_schedules.plan_modal.confirm'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
                    ->action(function (): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;

                        try {
                            $result = app(LectureSessionService::class)->generatePlanForClass($class);
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->danger()
                                ->title($exception->getMessage())
                                ->send();

                            return;
                        }

                        $this->refreshSummary();
                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('academic.class_data.class_schedules.notifications.plan_generated', $result))
                            ->send();
                    }),
            ])
                ->label(__('academic.class_data.class_schedules.actions.actions_group'))
                ->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('warning')
                ->button()
                ->visible(fn (): bool => ! $this->isBulkEditing && $this->canManage()),

            Action::make('cancelBulkEdit')
                ->label(__('academic.class_data.class_schedules.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isBulkEditing)
                ->action(fn () => $this->cancelBulkEditMode()),

            Action::make('saveBulkEdit')
                ->label(__('academic.class_data.class_schedules.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isBulkEditing && $this->canManage())
                ->action(fn () => $this->saveBulkEdit()),
        ];
    }

    /**
     * Native Filament 5 per-class session schedule table with zero-recursion toolbar BulkActions.
     */
    public function table(Table $table): Table
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return $table
            ->query(fn (): Builder => LectureClassSession::query()
                ->where('lecture_class_id', $class->getKey())
                ->with([
                    'meetingType',
                    'room',
                    'sessionLecturers.employee',
                    'lectureClass.course',
                    'lectureClass.studyProgram',
                ])
                ->orderBy('session_number')
                ->orderBy('group_number'))
            ->defaultSort('session_number', 'asc')
            ->selectable()
            ->columns([
                TextColumn::make('session_number')
                    ->label(__('academic.class_data.class_schedules.columns.session'))
                    ->alignCenter()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600; font-variant-numeric: tabular-nums;']),

                TextColumn::make('session_date')
                    ->label(__('academic.class_data.class_schedules.columns.day_and_time'))
                    ->state(static function (LectureClassSession $record): string {
                        if ($record->session_date === null) {
                            return '-';
                        }

                        return $record->session_date
                            ->copy()
                            ->locale(app()->getLocale())
                            ->translatedFormat('l, j M Y');
                    })
                    ->description(static function (LectureClassSession $record): string {
                        $start = substr((string) $record->start_time, 0, 5);
                        $end = substr((string) $record->end_time, 0, 5);

                        if ($start === '' || $end === '') {
                            return '-';
                        }

                        return __('academic.class_data.class_schedules.time_range_display', [
                            'start' => $start,
                            'end' => $end,
                        ]);
                    })
                    ->sortable()
                    ->extraAttributes(['style' => 'min-width: 10rem; white-space: nowrap;']),

                TextColumn::make('room_display')
                    ->label(__('academic.class_data.class_schedules.columns.room'))
                    ->state(static fn (LectureClassSession $record): string => $record->room_display_label
                        ?? __('academic.class_data.class_schedules.empty.room_unset'))
                    ->color(static fn (LectureClassSession $record): ?string => $record->room_id === null ? 'gray' : null)
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 10rem; max-width: 15rem; white-space: normal; overflow-wrap: break-word;'])
                    ->action(
                        Action::make('quickSetRoom')
                            ->modalHeading(__('academic.class_data.class_schedules.room_quick_modal.heading'))
                            ->modalWidth('md')
                            ->modalSubmitActionLabel(__('academic.class_data.class_schedules.actions.save'))
                            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                            ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.cancel'))
                            ->modalCancelAction(static fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
                            ->visible(fn (LectureClassSession $record): bool => $this->canManage()
                                && (string) $record->status === LectureClassSession::STATUS_SCHEDULED)
                            ->fillForm(static fn (LectureClassSession $record): array => [
                                'learning_method' => (string) ($record->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
                                'room_id' => $record->room_id,
                            ])
                            ->schema([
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
                            ])
                            ->action(function (LectureClassSession $record, array $data): void {
                                abort_unless($this->canManage(), 403);

                                app(LectureSessionService::class)->bulkUpdateLearningMethod(
                                    [(int) $record->getKey()],
                                    (string) ($data['learning_method'] ?? LectureClass::LEARNING_METHOD_OFFLINE),
                                    filled($data['room_id'] ?? null) ? (int) $data['room_id'] : null,
                                );

                                Notification::make()
                                    ->success()
                                    ->title(__('academic.class_data.class_schedules.notifications.learning_method_updated', ['count' => 1]))
                                    ->send();
                            }),
                    ),

                TextColumn::make('meetingType.name')
                    ->label(__('academic.class_data.class_schedules.columns.meeting_type'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('lecturers_display')
                    ->label(__('academic.class_data.class_schedules.columns.lecturers'))
                    ->state(static function (LectureClassSession $record): string {
                        $names = $record->sessionLecturers
                            ->map(static fn (LectureClassSessionLecturer $item): ?string => $item->employee?->full_name_with_titles ?: $item->employee?->full_name)
                            ->filter(static fn (?string $name): bool => filled($name))
                            ->values()
                            ->all();

                        return $names !== [] ? implode("\n", $names) : '-';
                    })
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 11rem; max-width: 18rem; white-space: pre-line; overflow-wrap: break-word;']),

                TextColumn::make('group_number')
                    ->label(__('academic.class_data.class_schedules.columns.group'))
                    ->state(static fn (LectureClassSession $record): string => (int) ($record->group_number ?? 1) > 1
                        ? (string) $record->group_number
                        : '')
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('status')
                    ->label(__('academic.class_data.class_schedules.columns.status'))
                    ->formatStateUsing(static fn (string $state): string => LectureSessionService::sessionStatusOptions()[$state] ?? $state)
                    ->badge()
                    ->color(static fn (string $state): string => LectureSessionService::statusBadgeColor($state))
                    ->alignCenter(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('startSession')
                        ->label(__('academic.class_data.lecture_sessions.actions.start_session'))
                        ->icon(Heroicon::OutlinedPlay)
                        ->color('info')
                        ->visible(fn (LectureClassSession $record): bool => $this->canManage()
                            && ! in_array(
                                (string) $record->status,
                                [LectureClassSession::STATUS_STARTED, LectureClassSession::STATUS_COMPLETED],
                                true,
                            ))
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
                        ->visible(fn (): bool => $this->canManage())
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
                    ->visible(fn (): bool => $this->canManage()),

                Action::make('viewSession')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.lecture_sessions.actions.view'))
                    ->tooltip(__('academic.class_data.lecture_sessions.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(fn (LectureClassSession $record): string => LectureClassResource::getUrl('view-schedule', [
                        'record' => $this->record,
                        'session' => $record,
                    ])),

                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->tooltip(__('academic.class_data.lecture_sessions.actions.delete'))
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('academic.class_data.lecture_sessions.modals.delete_heading'))
                    ->modalDescription(__('academic.class_data.lecture_sessions.modals.delete_description')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('setMeetingType')
                        ->label(__('academic.class_data.class_schedules.bulk_actions.set_meeting_type'))
                        ->icon(Heroicon::OutlinedTag)
                        ->modalHeading(__('academic.class_data.class_schedules.bulk_modals.meeting_type_heading'))
                        ->modalWidth('md')
                        ->modalSubmitActionLabel(__('academic.class_data.class_schedules.actions.save'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
                        ->schema([
                            Select::make('meeting_type_id')
                                ->label(__('academic.class_data.class_schedules.fields.meeting_type'))
                                ->options(static fn (): array => app(LectureClassService::class)->getMeetingTypeOptions())
                                ->searchable()
                                ->native(false)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            abort_unless($this->canManage(), 403);

                            $sessionIds = $records
                                ->pluck('id')
                                ->map(static fn (mixed $id): int => (int) $id)
                                ->filter(static fn (int $id): bool => $id > 0)
                                ->values()
                                ->all();

                            $count = app(LectureSessionService::class)->bulkUpdateMeetingType(
                                $sessionIds,
                                (int) ($data['meeting_type_id'] ?? 0),
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.class_schedules.notifications.meeting_type_updated', [
                                    'count' => $count,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('setLearningMethod')
                        ->label(__('academic.class_data.class_schedules.bulk_actions.set_learning_method'))
                        ->icon(Heroicon::OutlinedComputerDesktop)
                        ->modalHeading(__('academic.class_data.class_schedules.bulk_modals.learning_method_heading'))
                        ->modalWidth('md')
                        ->modalSubmitActionLabel(__('academic.class_data.class_schedules.actions.save'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
                        ->schema([
                            Select::make('learning_method')
                                ->label(__('academic.class_data.class_schedules.fields.learning_method'))
                                ->options(static fn (): array => LectureClassService::learningMethodOptions())
                                ->default(LectureClass::LEARNING_METHOD_OFFLINE)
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
                        ])
                        ->action(function (Collection $records, array $data, Action $action): void {
                            abort_unless($this->canManage(), 403);

                            $sessionIds = $records
                                ->pluck('id')
                                ->map(static fn (mixed $id): int => (int) $id)
                                ->filter(static fn (int $id): bool => $id > 0)
                                ->values()
                                ->all();

                            try {
                                $count = app(LectureSessionService::class)->bulkUpdateLearningMethod(
                                    $sessionIds,
                                    (string) ($data['learning_method'] ?? LectureClass::LEARNING_METHOD_OFFLINE),
                                    filled($data['room_id'] ?? null) ? (int) $data['room_id'] : null,
                                );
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
                                ->title(__('academic.class_data.class_schedules.notifications.learning_method_updated', [
                                    'count' => $count,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('setLecturers')
                        ->label(__('academic.class_data.class_schedules.bulk_actions.set_lecturers'))
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->modalHeading(__('academic.class_data.class_schedules.bulk_modals.lecturers_heading'))
                        ->modalWidth('lg')
                        ->modalSubmitActionLabel(__('academic.class_data.class_schedules.actions.save'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('academic.class_data.class_schedules.actions.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
                        ->schema([
                            CheckboxList::make('employee_ids')
                                ->label(__('academic.class_data.class_schedules.fields.lecturers'))
                                ->options(fn (): array => $this->record instanceof LectureClass
                                    ? app(LectureSessionService::class)->getClassLecturerCheckboxOptions($this->record)
                                    : [])
                                ->columns(1)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            abort_unless($this->canManage(), 403);

                            $sessionIds = $records
                                ->pluck('id')
                                ->map(static fn (mixed $id): int => (int) $id)
                                ->filter(static fn (int $id): bool => $id > 0)
                                ->values()
                                ->all();

                            $employeeIds = is_array($data['employee_ids'] ?? null)
                                ? array_values(array_filter(
                                    array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $data['employee_ids']),
                                    static fn (int $id): bool => $id > 0,
                                ))
                                : [];

                            $count = app(LectureSessionService::class)->bulkUpdateSessionLecturers(
                                $sessionIds,
                                $employeeIds,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.class_schedules.notifications.lecturers_updated', [
                                    'count' => $count,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make()
                        ->label(__('academic.class_data.class_schedules.bulk_actions.delete_schedules'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('academic.class_data.class_schedules.bulk_modals.delete_heading'))
                        ->modalDescription(__('academic.class_data.class_schedules.bulk_modals.delete_description')),
                ])
                    ->label(__('academic.class_data.class_schedules.actions.selected_actions'))
                    ->visible(fn (): bool => $this->canManage()),
            ])
            ->emptyStateHeading(__('academic.class_data.class_schedules.empty.table'));
    }

    /**
     * Build default field state for the "+ Tambah" single-session modal.
     *
     * @return array<string, mixed>
     */
    private function resolveDefaultNewSessionFormState(): array
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->loadMissing(['lecturers', 'weeklySchedules']);

        $maxSessionNumber = (int) ($class->sessions()->max('session_number') ?? 0);
        $firstSlot = $class->weeklySchedules->first();
        $defaultMeetingTypeId = $firstSlot?->meeting_type_id
            ?? app(LectureClassService::class)->resolveDefaultMeetingTypeId();

        $defaultEmployeeIds = $class->lecturers
            ->pluck('employee_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        return [
            'session_number' => $maxSessionNumber + 1,
            'session_date' => now()->toDateString(),
            'start_time' => $firstSlot !== null ? substr((string) $firstSlot->start_time, 0, 5) : '08:00',
            'end_time' => $firstSlot !== null ? substr((string) $firstSlot->end_time, 0, 5) : '09:40',
            'meeting_type_id' => $defaultMeetingTypeId,
            'learning_method' => (string) ($firstSlot?->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
            'room_id' => $firstSlot?->room_id,
            'group_number' => null,
            'employee_ids' => $defaultEmployeeIds,
        ];
    }

    /**
     * Normalize a bulk-edit row into a comparable scalar structure for diff detection.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeBulkRowForDiff(array $row): array
    {
        $employeeIds = is_array($row['employee_ids'] ?? null)
            ? array_values(array_unique(array_map(
                static fn (mixed $id): string => (string) ((int) $id),
                array_filter($row['employee_ids'], static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0),
            )))
            : [];

        sort($employeeIds, SORT_NUMERIC);

        return [
            'session_date' => trim((string) ($row['session_date'] ?? '')),
            'start_time' => substr(trim((string) ($row['start_time'] ?? '')), 0, 5),
            'end_time' => substr(trim((string) ($row['end_time'] ?? '')), 0, 5),
            'learning_method' => trim((string) ($row['learning_method'] ?? LectureClass::LEARNING_METHOD_OFFLINE)),
            'room_id' => trim((string) ($row['room_id'] ?? '')),
            'meeting_type_id' => trim((string) ($row['meeting_type_id'] ?? '')),
            'group_number' => trim((string) ($row['group_number'] ?? '')),
            'employee_ids' => $employeeIds,
        ];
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

    /**
     * Build group number select options 1..10.
     *
     * @return array<int, string>
     */
    private static function groupNumberOptions(): array
    {
        $options = [];

        for ($i = 1; $i <= 10; $i++) {
            $options[$i] = (string) $i;
        }

        return $options;
    }
}
