<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisMember;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\FinalThesisExamAndGradeService;
use App\Services\Academic\FinalThesisService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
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
use Illuminate\Support\Facades\Auth;

/**
 * Record Sub-Navigation Page inside FinalThesisResource:
 * Syarat & Jadwal Ujian ({record}/syarat-jadwal-ujian).
 *
 * Combines:
 * - Stage tabs with weight and unmet-requirements indicator
 * - Syarat Ujian checklist table (native FileUpload modal + Tgl Validasi + select-all & per-row Valid checkboxes)
 * - Jadwal Ujian section with unmet warning callout, Rekap Catatan modal, + Tambah Jadwal modal,
 *   and native Filament 5 Table with solid icon-only row actions.
 */
class ManageFinalThesisExamRequirementsAndSchedules extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-exam-requirements-and-schedules';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public string $activeStageName = FinalThesisExamAndGradeService::DEFAULT_EXAM_STAGE_NAME;

    /**
     * @var list<array<string, mixed>>
     */
    public array $stageTabs = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $requirements = [];

    public bool $allRequirementsMet = true;

    public bool $allValidated = false;

    /**
     * Mutable requirement validation states keyed by requirement_id.
     *
     * @var array<int, array{requirement_id: int, file_path: ?string, original_filename: ?string, is_validated: bool}>
     */
    public array $checks = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.subnav.exam_requirements');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.exam_requirements.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.exam_requirements.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.subnav.exam_requirements');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
        $this->reloadStageData();
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    /**
     * Switch active exam stage tab and refresh both requirements and exam schedule table.
     */
    public function selectStage(string $stageName): void
    {
        $this->activeStageName = trim($stageName);
        $this->reloadStageData();
        $this->resetTable();
    }

    /**
     * Toggle select-all validation checkboxes for the currently active stage.
     */
    public function toggleAllValidated(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $target = ! $this->allValidated;
        $this->allValidated = $target;

        foreach ($this->requirements as $idx => $item) {
            $reqId = (int) $item['requirement_id'];
            if (isset($this->checks[$reqId])) {
                $this->checks[$reqId]['is_validated'] = $target;
            }
            $this->requirements[$idx]['is_validated'] = $target;
        }
    }

    /**
     * Keep header select-all checkbox synchronized when any single row checkbox toggles.
     */
    public function updatedChecks(): void
    {
        $allChecked = $this->requirements !== [];

        foreach ($this->requirements as $idx => $item) {
            $reqId = (int) $item['requirement_id'];
            $checked = (bool) ($this->checks[$reqId]['is_validated'] ?? false);
            $this->requirements[$idx]['is_validated'] = $checked;

            if (! $checked) {
                $allChecked = false;
            }
        }

        $this->allValidated = $allChecked;
    }

    /**
     * Persist uploaded files & validation flags transactionally.
     */
    public function saveRequirements(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        app(FinalThesisExamAndGradeService::class)->saveRequirementChecks(
            thesis: $thesis,
            items: $this->checks,
            userId: Auth::id(),
        );

        $this->reloadStageData();

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.exam_requirements.notifications.saved'))
            ->send();
    }

    /**
     * Native Filament 5 FileUpload modal action per requirement row
     * (jpg, png, pdf, jpeg, docx, doc, ppt, pptx, max 2 MB).
     */
    public function uploadRequirementFileAction(): Action
    {
        return Action::make('uploadRequirementFile')
            ->label(__('academic.final_theses.exam_requirements.actions.upload_file'))
            ->icon(Heroicon::OutlinedPaperClip)
            ->color('info')
            ->modalWidth('lg')
            ->modalHeading(static function (array $arguments): string {
                $reqId = (int) ($arguments['requirementId'] ?? 0);
                $req = $reqId > 0 ? FinalThesisExamRequirement::query()->find($reqId) : null;

                return __('academic.final_theses.exam_requirements.modals.upload_heading', [
                    'name' => (string) ($req?->name ?? '-'),
                ]);
            })
            ->modalSubmitActionLabel(__('academic.final_theses.actions.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.actions.cancel'))
            ->fillForm(function (array $arguments): array {
                $reqId = (int) ($arguments['requirementId'] ?? 0);
                $row = $this->checks[$reqId] ?? null;

                return [
                    'file_path' => is_array($row) ? ($row['file_path'] ?? null) : null,
                    'original_filename' => is_array($row) ? ($row['original_filename'] ?? null) : null,
                ];
            })
            ->schema([
                FileUpload::make('file_path')
                    ->label(__('academic.final_theses.exam_requirements.fields.supporting_file'))
                    ->disk('public')
                    ->directory('final-thesis-requirements')
                    ->storeFileNamesIn('original_filename')
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    ])
                    ->maxSize(2048)
                    ->helperText(__('academic.final_theses.exam_requirements.fields.supporting_file_helper'))
                    ->downloadable()
                    ->openable()
                    ->nullable(),
            ])
            ->action(function (array $data, array $arguments): void {
                abort_unless($this->canManage(), 403);

                $reqId = (int) ($arguments['requirementId'] ?? 0);
                if ($reqId <= 0 || ! isset($this->checks[$reqId])) {
                    return;
                }

                $filePath = filled($data['file_path'] ?? null) ? trim((string) $data['file_path']) : null;
                $origName = filled($data['original_filename'] ?? null)
                    ? trim((string) $data['original_filename'])
                    : ($filePath !== null ? basename($filePath) : null);

                $this->checks[$reqId]['file_path'] = $filePath;
                $this->checks[$reqId]['original_filename'] = $origName;

                /** @var FinalThesis $thesis */
                $thesis = $this->record;
                app(FinalThesisExamAndGradeService::class)->saveRequirementChecks(
                    thesis: $thesis,
                    items: [$reqId => $this->checks[$reqId]],
                    userId: Auth::id(),
                );

                $this->reloadStageData();

                Notification::make()
                    ->success()
                    ->title(__('academic.final_theses.exam_requirements.notifications.file_saved'))
                    ->send();
            });
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.final_theses.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->action('saveRequirements'),
        ];
    }

    /**
     * Native Filament 5 Table for Jadwal Ujian with header actions (+ Tambah Jadwal & Lihat Rekap Catatan)
     * and solid semantic icon-only row actions with tooltips.
     */
    public function table(Table $table): Table
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        return $table
            ->query(fn (): Builder => FinalThesisExam::query()
                ->where('final_thesis_id', (int) $thesis->getKey())
                ->where('stage_name', $this->activeStageName)
                ->with(['room', 'examExaminers.lecturer'])
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('academic.final_theses.exams.columns.actions'))
            ->headerActions([
                Action::make('viewNotesRecap')
                    ->label(__('academic.final_theses.exams.actions.view_notes_recap'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('warning')
                    ->modalHeading(__('academic.final_theses.exams.modals.notes_recap_heading'))
                    ->modalWidth('2xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('academic.actions.close'))
                    ->modalContent(function (): View {
                        /** @var FinalThesis $record */
                        $record = $this->record;

                        return view('filament.academic.components.final-thesis-exam-notes-modal', [
                            'recap' => app(FinalThesisExamAndGradeService::class)
                                ->buildExamNotesRecap($record, $this->activeStageName),
                        ]);
                    }),

                Action::make('createExam')
                    ->label(__('academic.final_theses.exams.actions.add_schedule'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('success')
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('academic.final_theses.exams.modals.create_heading'))
                    ->modalWidth('3xl')
                    ->modalSubmitActionLabel(__('academic.final_theses.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->fillForm(fn (): array => [
                        'stage_name' => $this->activeStageName,
                        'is_retake' => false,
                        'room_type' => FinalThesisExam::ROOM_TYPE_OFFLINE,
                        'exam_date' => now()->toDateString(),
                        'start_time' => '09:00',
                        'end_time' => '11:00',
                    ])
                    ->schema(fn (): array => $this->buildExamFormSchema())
                    ->action(function (array $data): void {
                        abort_unless($this->canManage(), 403);

                        /** @var FinalThesis $record */
                        $record = $this->record;
                        app(FinalThesisExamAndGradeService::class)->saveThesisExam($record, $data);

                        Notification::make()
                            ->success()
                            ->title(__('academic.final_theses.exams.notifications.created'))
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.final_theses.exams.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('exam_date')
                    ->label(__('academic.final_theses.exams.columns.exam_date'))
                    ->formatStateUsing(static fn (FinalThesisExam $record): string => app(FinalThesisService::class)
                        ->formatDateShort($record->exam_date))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('start_time')
                    ->label(__('academic.final_theses.exams.columns.start_time'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('end_time')
                    ->label(__('academic.final_theses.exams.columns.end_time'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                IconColumn::make('is_retake')
                    ->label(__('academic.final_theses.exams.columns.is_retake'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('editExam')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('academic.final_theses.actions.edit'))
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('academic.final_theses.exams.modals.edit_heading'))
                    ->modalWidth('3xl')
                    ->modalSubmitActionLabel(__('academic.final_theses.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->fillForm(static fn (FinalThesisExam $record): array => app(FinalThesisExamAndGradeService::class)
                        ->extractExamFormData($record))
                    ->schema(fn (): array => $this->buildExamFormSchema())
                    ->action(function (FinalThesisExam $record, array $data): void {
                        abort_unless($this->canManage(), 403);

                        /** @var FinalThesis $thesisRecord */
                        $thesisRecord = $this->record;
                        app(FinalThesisExamAndGradeService::class)->saveThesisExam($thesisRecord, $data, $record);

                        Notification::make()
                            ->success()
                            ->title(__('academic.final_theses.exams.notifications.updated'))
                            ->send();
                    }),

                Action::make('deleteExam')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('academic.final_theses.actions.delete'))
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('academic.final_theses.exams.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.exams.modals.delete_description'))
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->action(function (FinalThesisExam $record): void {
                        abort_unless($this->canManage(), 403);

                        app(FinalThesisExamAndGradeService::class)->deleteThesisExam($record);

                        Notification::make()
                            ->success()
                            ->title(__('academic.final_theses.exams.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('academic.final_theses.exams.empty_table'));
    }

    /**
     * Build native Filament 5 form schema for + Tambah Jadwal & Edit Jadwal modals.
     *
     * @return list<Section|Tabs>
     */
    protected function buildExamFormSchema(): array
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $thesis->loadMissing('advisors.lecturer');

        $examService = app(FinalThesisExamAndGradeService::class);
        $lecturerOptions = app(FinalThesisService::class)->getLecturerOptions();
        $stageOptions = [];
        foreach ($examService->resolveExamStages($thesis) as $stage) {
            $stageOptions[$stage['name']] = $stage['name'];
        }

        $examinerNoteFields = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $examinerNoteFields[] = Textarea::make("examiner_note_{$slot}")
                ->label(static function (Get $get) use ($slot, $lecturerOptions): string {
                    $empId = $get("examiner_{$slot}_id");
                    $name = (is_numeric($empId) && isset($lecturerOptions[(int) $empId]))
                        ? $lecturerOptions[(int) $empId]
                        : __('academic.final_theses.exams.fields.examiner_slot', ['number' => $slot]);

                    return __('academic.final_theses.exams.fields.examiner_note', ['name' => $name]);
                })
                ->placeholder(__('academic.final_theses.exams.placeholders.note'))
                ->rows(3)
                ->nullable();
        }

        $supervisorNoteFields = [];
        if ($thesis->advisors->isEmpty()) {
            $supervisorNoteFields[] = TextEntry::make('no_supervisors_notice')
                ->hiddenLabel()
                ->state(__('academic.final_theses.exams.modals.no_supervisors_assigned'));
        } else {
            foreach ($thesis->advisors->values() as $idx => $supervisor) {
                /** @var FinalThesisMember $supervisor */
                $role = __('academic.final_theses.supervisor_role', ['number' => $idx + 1]);
                $name = (string) ($supervisor->lecturer?->full_name_with_titles ?? '-');

                $supervisorNoteFields[] = Textarea::make('supervisor_note_'.$supervisor->employee_id)
                    ->label(__('academic.final_theses.exams.fields.supervisor_note', [
                        'role' => $role,
                        'name' => $name,
                    ]))
                    ->placeholder(__('academic.final_theses.exams.placeholders.note'))
                    ->rows(3)
                    ->nullable();
            }
        }

        return [
            Section::make(__('academic.final_theses.exams.sections.exam_info'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Group::make([
                        Select::make('stage_name')
                            ->label(__('academic.final_theses.exams.fields.stage'))
                            ->options($stageOptions)
                            ->default($this->activeStageName)
                            ->native(false)
                            ->required(),

                        Checkbox::make('is_retake')
                            ->label(__('academic.final_theses.exams.fields.is_retake_label'))
                            ->default(false),
                    ])->columns(1),

                    Group::make([
                        $this->makeExaminerSelect(1, $lecturerOptions),
                        $this->makeExaminerSelect(2, $lecturerOptions),
                        $this->makeExaminerSelect(3, $lecturerOptions),
                    ])->columns(1),
                ]),

            Section::make(__('academic.final_theses.exams.sections.exam_schedule'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Group::make([
                        Radio::make('room_type')
                            ->label(__('academic.final_theses.exams.fields.room_type'))
                            ->options(static fn (): array => FinalThesisExamAndGradeService::roomTypeOptions())
                            ->default(FinalThesisExam::ROOM_TYPE_OFFLINE)
                            ->inline()
                            ->live()
                            ->required(),

                        DatePicker::make('exam_date')
                            ->label(__('academic.final_theses.exams.fields.exam_date'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->live()
                            ->required()
                            ->hintAction($this->makeFindAvailableRoomAction()),

                        Select::make('room_id')
                            ->label(__('academic.final_theses.exams.fields.room'))
                            ->placeholder(__('academic.final_theses.exams.placeholders.select_room'))
                            ->options(static fn (): array => app(FinalThesisExamAndGradeService::class)->getRoomOptions())
                            ->searchable()
                            ->native(false)
                            ->visible(static fn (Get $get): bool => (string) ($get('room_type') ?? FinalThesisExam::ROOM_TYPE_OFFLINE) === FinalThesisExam::ROOM_TYPE_OFFLINE)
                            ->required(static fn (Get $get): bool => (string) ($get('room_type') ?? FinalThesisExam::ROOM_TYPE_OFFLINE) === FinalThesisExam::ROOM_TYPE_OFFLINE),

                        TextInput::make('meeting_url')
                            ->label(__('academic.final_theses.exams.fields.meeting_url'))
                            ->placeholder(__('academic.final_theses.exams.placeholders.meeting_url'))
                            ->url()
                            ->maxLength(500)
                            ->visible(static fn (Get $get): bool => (string) ($get('room_type') ?? FinalThesisExam::ROOM_TYPE_OFFLINE) === FinalThesisExam::ROOM_TYPE_ONLINE)
                            ->nullable(),
                    ])->columns(1),

                    Group::make([
                        Select::make('start_time')
                            ->label(__('academic.final_theses.exams.fields.start_time'))
                            ->placeholder(__('academic.final_theses.exams.placeholders.select_time'))
                            ->options(static fn (): array => LectureClassService::timeSlotOptions())
                            ->native(true)
                            ->live()
                            ->required(),

                        Select::make('end_time')
                            ->label(__('academic.final_theses.exams.fields.end_time'))
                            ->placeholder(__('academic.final_theses.exams.placeholders.select_time'))
                            ->options(static fn (): array => LectureClassService::timeSlotOptions())
                            ->native(true)
                            ->live()
                            ->required()
                            ->rule(static function (Get $get): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    $start = substr(trim((string) ($get('start_time') ?? '')), 0, 5);
                                    $end = substr(trim((string) $value), 0, 5);

                                    if ($start !== '' && $end !== '' && strcmp($end, $start) <= 0) {
                                        $fail(__('academic.final_theses.exams.validation.end_time_after_start'));
                                    }
                                };
                            }),
                    ])->columns(1),
                ]),

            Tabs::make('final_thesis_exam_notes_tabs')
                ->tabs([
                    Tab::make(__('academic.final_theses.exams.tabs.examiner_notes'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema($examinerNoteFields),

                    Tab::make(__('academic.final_theses.exams.tabs.supervisor_notes'))
                        ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->schema($supervisorNoteFields),
                ]),
        ];
    }

    /**
     * Build one searchable Dosen Penguji Select enforcing distinct selections across slots 1..3.
     *
     * @param  array<int, string>  $lecturerOptions
     */
    private function makeExaminerSelect(int $slot, array $lecturerOptions): Select
    {
        $otherSlots = array_values(array_diff([1, 2, 3], [$slot]));

        return Select::make("examiner_{$slot}_id")
            ->label(__('academic.final_theses.exams.fields.examiner_slot', ['number' => $slot]))
            ->placeholder(__('academic.final_theses.exams.placeholders.select_examiner'))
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
                            $fail(__('academic.final_theses.exams.validation.duplicate_examiner'));

                            return;
                        }
                    }
                };
            });
    }

    /**
     * Build "Cari waktu & ruang" hint action modal reusing LectureSessionService::findAvailableRooms().
     */
    private function makeFindAvailableRoomAction(): Action
    {
        return Action::make('findAvailableRoom')
            ->label(__('academic.final_theses.exams.actions.find_room'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->button()
            ->size('xs')
            ->visible(static fn (Get $get): bool => (string) ($get('room_type') ?? FinalThesisExam::ROOM_TYPE_OFFLINE) === FinalThesisExam::ROOM_TYPE_OFFLINE)
            ->modalHeading(__('academic.class_data.lecture_sessions.room_modal.heading'))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.room_modal.apply'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('info')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.actions.close'))
            ->schema(static function (Get $get): array {
                $date = trim((string) ($get('exam_date') ?? now()->toDateString()));
                $startTime = substr(trim((string) ($get('start_time') ?? '09:00')), 0, 5);
                $endTime = substr(trim((string) ($get('end_time') ?? '11:00')), 0, 5);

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
                        ->title(__('academic.final_theses.exams.notifications.room_applied'))
                        ->send();
                }
            });
    }

    /**
     * Reload active stage tabs, checklist rows, and mutable $checks array from service.
     */
    protected function reloadStageData(): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        $payload = app(FinalThesisExamAndGradeService::class)
            ->buildRequirementsAndExamsData($thesis, $this->activeStageName);

        $this->activeStageName = (string) $payload['active_stage_name'];
        $this->stageTabs = $payload['stages'];
        $this->requirements = $payload['requirements'];
        $this->allRequirementsMet = (bool) $payload['all_requirements_met'];
        $this->allValidated = (bool) $payload['all_validated'];

        $checks = [];
        foreach ($this->requirements as $item) {
            $reqId = (int) $item['requirement_id'];
            $checks[$reqId] = [
                'requirement_id' => $reqId,
                'file_path' => $item['file_path'],
                'original_filename' => $item['file_name'],
                'is_validated' => (bool) $item['is_validated'],
            ];
        }

        $this->checks = $checks;
    }
}
