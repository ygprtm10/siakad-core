<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Dosen Pengajar ({record}/dosen-pengajar).
 *
 * Supports View and Edit modes on lecture_class_lecturers including optional
 * reporting substitute lecturer, reactive SKS load banner, status toggles
 * (Penanggung Jawab & Isi Kuesioner), weekly schedule checkboxes, session subset
 * modal (Ubah Sesi), and Lihat Pengajaran modal.
 */
class ManageLectureClassLecturers extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-lecturers';

    public bool $isEditing = false;

    /**
     * Edit-mode form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $editData = [];

    /**
     * Logic-free hydrated ViewModel payload for View Mode and summary strip.
     *
     * @var array<string, mixed>
     */
    public array $viewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_lecturers.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_lecturers.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_lecturers.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_lecturers.navigation_label');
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

        $this->refreshViewData();
    }

    /**
     * Determine whether the authenticated user can modify class lecturers.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Enter Edit Mode and hydrate the native Filament 5 lecturer repeater form.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;
        $this->refreshViewData();
        $this->hydrateEditForm($class);
        $this->isEditing = true;
    }

    /**
     * Discard unsaved changes and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->editData = [];
        $this->refreshViewData();
    }

    /**
     * Validate and save lecturer assignments transactionally, syncing teaching_method.
     */
    public function saveLecturers(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;
        $state = $this->form->getState();
        $rawRows = is_array($state['lecturers'] ?? null) ? array_values($state['lecturers']) : [];

        $payloadRows = [];

        foreach ($rawRows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $showSubstitute = filter_var($row['show_reporting_substitute'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $csv = trim((string) ($row['session_numbers_csv'] ?? ''));
            $isAllSessions = $csv === '';
            $sessionNumbers = $isAllSessions
                ? null
                : array_values(array_filter(
                    array_map('intval', explode(',', $csv)),
                    static fn (int $n): bool => $n > 0,
                ));

            $payloadRows[] = [
                'employee_id' => $row['employee_id'] ?? null,
                'reporting_substitute_employee_id' => $showSubstitute
                    ? ($row['reporting_substitute_employee_id'] ?? null)
                    : null,
                'sks_load' => $row['sks_load'] ?? null,
                'is_primary' => (bool) ($row['is_primary'] ?? false),
                'is_questionnaire_active' => (bool) ($row['is_questionnaire_active'] ?? true),
                'schedule_ids' => is_array($row['schedule_ids'] ?? null) ? $row['schedule_ids'] : null,
                'all_sessions' => $isAllSessions,
                'session_numbers' => $sessionNumbers,
            ];
        }

        try {
            app(LectureClassRosterService::class)->saveClassLecturers($class, $payloadRows);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditing = false;
        $this->editData = [];
        $this->refreshViewData();

        Notification::make()
            ->success()
            ->title(__('academic.class_data.class_lecturers.notifications.saved'))
            ->send();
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
                ->label(__('academic.class_data.class_lecturers.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('editLecturers')
                ->label(__('academic.class_data.class_lecturers.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->action(fn () => $this->startEditing()),

            Action::make('saveLecturers')
                ->label(__('academic.class_data.class_lecturers.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isEditing && $this->canManage())
                ->action(fn () => $this->saveLecturers()),

            Action::make('cancelEditLecturers')
                ->label(__('academic.class_data.class_lecturers.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->cancelEditing()),
        ];
    }

    /**
     * Native Filament 5 schema for Edit Mode lecturer rows.
     */
    public function form(Schema $schema): Schema
    {
        /** @var LectureClass|null $class */
        $class = $this->record instanceof LectureClass ? $this->record : null;
        $rosterService = app(LectureClassRosterService::class);
        $meetingCount = max(1, (int) ($class?->meeting_count ?: 16));
        $defaultCredits = $class instanceof LectureClass
            ? number_format($class->effective_credits, 2, '.', '')
            : '0.00';

        $scheduleOptions = [];

        if ($class instanceof LectureClass) {
            $class->loadMissing('weeklySchedules');

            foreach ($class->weeklySchedules as $slot) {
                $scheduleOptions[(string) $slot->getKey()] = $rosterService->formatWeeklyScheduleSlotLabel($slot);
            }
        }

        $allScheduleIdStrings = array_keys($scheduleOptions);
        $sessionOptions = [];

        for ($num = 1; $num <= $meetingCount; $num++) {
            $sessionOptions[(string) $num] = __('academic.class_data.class_lecturers.sessions.session_item', [
                'number' => $num,
            ]);
        }

        return $schema
            ->statePath('editData')
            ->components([
                Repeater::make('lecturers')
                    ->hiddenLabel()
                    ->addActionLabel(__('academic.class_data.class_lecturers.actions.add_lecturer'))
                    ->addAction(static fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedPlus))
                    ->deleteAction(static fn (Action $action): Action => $action
                        ->color('danger')
                        ->tooltip(__('academic.class_data.class_lecturers.actions.remove_row')))
                    ->minItems(1)
                    ->reorderable(false)
                    ->defaultItems(1)
                    ->schema([
                        Hidden::make('show_reporting_substitute')
                            ->default('0'),

                        Hidden::make('session_numbers_csv')
                            ->default(''),

                        Grid::make(['default' => 1, 'xl' => 12])
                            ->schema([
                                // Lecturer selector + optional reporting substitute + live SKS load banner
                                Group::make([
                                    Select::make('employee_id')
                                        ->label(__('academic.class_data.class_lecturers.columns.lecturer'))
                                        ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                                        ->placeholder(__('academic.class_data.class_lecturers.placeholders.select_lecturer'))
                                        ->searchable()
                                        ->native(false)
                                        ->distinct()
                                        ->live()
                                        ->required(),

                                    Actions::make([
                                        Action::make('showReportingSubstitute')
                                            ->label(__('academic.class_data.class_lecturers.actions.add_reporting_substitute'))
                                            ->color('success')
                                            ->link()
                                            ->size('sm')
                                            ->visible(static fn (Get $get): bool => ! filter_var($get('show_reporting_substitute'), FILTER_VALIDATE_BOOLEAN))
                                            ->action(static function (Set $set): void {
                                                $set('show_reporting_substitute', '1');
                                            }),

                                        Action::make('hideReportingSubstitute')
                                            ->label(__('academic.class_data.class_lecturers.actions.hide_reporting_substitute'))
                                            ->color('danger')
                                            ->link()
                                            ->size('sm')
                                            ->visible(static fn (Get $get): bool => filter_var($get('show_reporting_substitute'), FILTER_VALIDATE_BOOLEAN))
                                            ->action(static function (Set $set): void {
                                                $set('show_reporting_substitute', '0');
                                                $set('reporting_substitute_employee_id', null);
                                            }),
                                    ]),

                                    Select::make('reporting_substitute_employee_id')
                                        ->label(__('academic.class_data.class_lecturers.labels.reporting_substitute'))
                                        ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                                        ->placeholder(__('academic.class_data.class_lecturers.placeholders.select_reporting_substitute'))
                                        ->searchable()
                                        ->native(false)
                                        ->nullable()
                                        ->visible(static fn (Get $get): bool => filter_var($get('show_reporting_substitute'), FILTER_VALIDATE_BOOLEAN)),

                                    SchemaView::make('filament.academic.components.lecture-class-sks-banner')
                                        ->visible(static fn (Get $get): bool => is_numeric($get('employee_id')) && (int) $get('employee_id') > 0)
                                        ->viewData(function (Get $get): array {
                                            $employeeId = is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0;

                                            if ($employeeId <= 0 || ! $this->record instanceof LectureClass) {
                                                return [
                                                    'summaries' => [],
                                                    'show_lecturer_name' => false,
                                                ];
                                            }

                                            $sks = $this->resolveRowCredits($get('sks_load'));

                                            return [
                                                'summaries' => [
                                                    app(LectureClassService::class)->getLecturerTeachingSummary(
                                                        employeeId: $employeeId,
                                                        academicPeriodId: (int) $this->record->ref_academic_period_id,
                                                        excludeClassId: (int) $this->record->getKey(),
                                                        currentClassCredits: $sks,
                                                    ),
                                                ],
                                                'show_lecturer_name' => false,
                                            ];
                                        }),
                                ])->columnSpan(['default' => 1, 'xl' => 4]),

                                // SKS input
                                TextInput::make('sks_load')
                                    ->label(__('academic.class_data.class_lecturers.columns.sks'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(99.99)
                                    ->step('0.01')
                                    ->default($defaultCredits)
                                    ->live(onBlur: true)
                                    ->required()
                                    ->columnSpan(['default' => 1, 'xl' => 1]),

                                // Status checkboxes
                                Group::make([
                                    Checkbox::make('is_primary')
                                        ->label(__('academic.class_data.class_lecturers.labels.is_primary'))
                                        ->default(false),

                                    Checkbox::make('is_questionnaire_active')
                                        ->label(__('academic.class_data.class_lecturers.labels.is_questionnaire_active'))
                                        ->default(true),
                                ])->columnSpan(['default' => 1, 'xl' => 2]),

                                // Weekly schedule checkboxes
                                Group::make([
                                    CheckboxList::make('schedule_ids')
                                        ->label(__('academic.class_data.class_lecturers.columns.schedule'))
                                        ->options($scheduleOptions)
                                        ->default($allScheduleIdStrings)
                                        ->visible($scheduleOptions !== []),

                                    TextEntry::make('empty_schedules_note')
                                        ->label(__('academic.class_data.class_lecturers.columns.schedule'))
                                        ->state(__('academic.class_data.class_lecturers.labels.no_schedule'))
                                        ->visible($scheduleOptions === []),
                                ])->columnSpan(['default' => 1, 'xl' => 2]),

                                // Session summary + Ubah Sesi modal trigger
                                Group::make([
                                    TextEntry::make('sessions_summary')
                                        ->label(__('academic.class_data.class_lecturers.columns.sessions'))
                                        ->weight(FontWeight::Medium)
                                        ->state(function (Get $get): string {
                                            if (! $this->record instanceof LectureClass) {
                                                return '-';
                                            }

                                            $csv = trim((string) ($get('session_numbers_csv') ?? ''));

                                            if ($csv === '') {
                                                return app(LectureClassRosterService::class)->formatSessionsLabel($this->record, null);
                                            }

                                            $nums = array_map('intval', explode(',', $csv));

                                            return app(LectureClassRosterService::class)->formatSessionsLabel($this->record, $nums);
                                        }),

                                    Actions::make([
                                        Action::make('changeSessions')
                                            ->label(__('academic.class_data.class_lecturers.actions.change_sessions'))
                                            ->icon(Heroicon::OutlinedCalendarDays)
                                            ->color('success')
                                            ->size('sm')
                                            ->modalHeading(__('academic.class_data.class_lecturers.sessions_modal.heading'))
                                            ->modalWidth('lg')
                                            ->modalSubmitActionLabel(__('academic.class_data.class_lecturers.actions.apply_sessions'))
                                            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                                            ->modalCancelActionLabel(__('academic.class_data.class_lecturers.actions.cancel'))
                                            ->fillForm(static function (Get $get) use ($meetingCount): array {
                                                $csv = trim((string) ($get('session_numbers_csv') ?? ''));

                                                if ($csv === '') {
                                                    return [
                                                        'modal_all_sessions' => true,
                                                        'modal_session_numbers' => array_map('strval', range(1, $meetingCount)),
                                                    ];
                                                }

                                                $selected = array_values(array_unique(array_filter(
                                                    array_map('intval', explode(',', $csv)),
                                                    static fn (int $n): bool => $n >= 1 && $n <= $meetingCount,
                                                )));
                                                sort($selected, SORT_NUMERIC);

                                                return [
                                                    'modal_all_sessions' => count($selected) === $meetingCount,
                                                    'modal_session_numbers' => array_map('strval', $selected),
                                                ];
                                            })
                                            ->schema([
                                                Checkbox::make('modal_all_sessions')
                                                    ->label(__('academic.class_data.class_lecturers.sessions_modal.all_sessions', ['total' => $meetingCount]))
                                                    ->live()
                                                    ->afterStateUpdated(static function (bool $state, Set $set) use ($meetingCount): void {
                                                        $set(
                                                            'modal_session_numbers',
                                                            $state ? array_map('strval', range(1, $meetingCount)) : [],
                                                        );
                                                    }),

                                                CheckboxList::make('modal_session_numbers')
                                                    ->label(__('academic.class_data.class_lecturers.sessions_modal.select_sessions'))
                                                    ->options($sessionOptions)
                                                    ->columns(['default' => 2, 'sm' => 4])
                                                    ->live()
                                                    ->afterStateUpdated(static function (mixed $state, Set $set) use ($meetingCount): void {
                                                        $selected = is_array($state) ? array_unique(array_map('intval', $state)) : [];
                                                        $set('modal_all_sessions', count($selected) === $meetingCount);
                                                    }),
                                            ])
                                            ->action(static function (array $data, Set $set) use ($meetingCount): void {
                                                $allChecked = (bool) ($data['modal_all_sessions'] ?? false);
                                                $rawSelected = is_array($data['modal_session_numbers'] ?? null)
                                                    ? $data['modal_session_numbers']
                                                    : [];

                                                $selected = array_values(array_unique(array_filter(
                                                    array_map('intval', $rawSelected),
                                                    static fn (int $n): bool => $n >= 1 && $n <= $meetingCount,
                                                )));
                                                sort($selected, SORT_NUMERIC);

                                                if ($allChecked || count($selected) === $meetingCount) {
                                                    $set('session_numbers_csv', '');
                                                } else {
                                                    $set('session_numbers_csv', implode(',', $selected));
                                                }
                                            }),
                                    ]),
                                ])->columnSpan(['default' => 1, 'xl' => 2]),

                                // Lihat Pengajaran action button for this row
                                Actions::make([
                                    Action::make('viewRowTeaching')
                                        ->label(__('academic.class_data.class_lecturers.actions.view_teaching'))
                                        ->tooltip(__('academic.class_data.class_lecturers.actions.view_teaching'))
                                        ->icon(Heroicon::OutlinedMagnifyingGlass)
                                        ->color('info')
                                        ->button()
                                        ->hiddenLabel()
                                        ->size('sm')
                                        ->disabled(static fn (Get $get): bool => ! is_numeric($get('employee_id')) || (int) $get('employee_id') <= 0)
                                        ->modalHeading(function (Get $get): string {
                                            $summary = $this->resolveTeachingSummary(
                                                is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0,
                                                $this->resolveRowCredits($get('sks_load')),
                                            );

                                            return __('academic.class_data.lecture_classes.teaching_modal.heading', [
                                                'lecturer' => $summary['employee_label'],
                                            ]);
                                        })
                                        ->modalDescription(function (Get $get): string {
                                            $summary = $this->resolveTeachingSummary(
                                                is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0,
                                                $this->resolveRowCredits($get('sks_load')),
                                            );

                                            return __('academic.class_data.lecture_classes.teaching_modal.subheading', [
                                                'period' => $summary['period_name'],
                                            ]);
                                        })
                                        ->modalContent(fn (Get $get): View => view(
                                            'filament.academic.components.lecture-class-teaching-modal',
                                            [
                                                'summary' => $this->resolveTeachingSummary(
                                                    is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0,
                                                    $this->resolveRowCredits($get('sks_load')),
                                                ),
                                            ],
                                        ))
                                        ->modalWidth('4xl')
                                        ->modalSubmitAction(false)
                                        ->modalCancelActionLabel(__('academic.class_data.class_lecturers.actions.close')),
                                ])
                                    ->verticallyAlignCenter()
                                    ->columnSpan(['default' => 1, 'xl' => 1]),
                            ]),
                    ]),
            ]);
    }

    /**
     * View-mode row action opening the Lihat Pengajaran modal for a specific lecturer row.
     */
    public function viewTeachingAction(): Action
    {
        return Action::make('viewTeaching')
            ->label(__('academic.class_data.class_lecturers.actions.view_teaching'))
            ->tooltip(__('academic.class_data.class_lecturers.actions.view_teaching'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->button()
            ->hiddenLabel()
            ->size('sm')
            ->modalHeading(function (array $arguments): string {
                $summary = $this->resolveTeachingSummary(
                    (int) ($arguments['employee_id'] ?? 0),
                    (float) ($arguments['sks'] ?? 0),
                );

                return __('academic.class_data.lecture_classes.teaching_modal.heading', [
                    'lecturer' => $summary['employee_label'],
                ]);
            })
            ->modalDescription(function (array $arguments): string {
                $summary = $this->resolveTeachingSummary(
                    (int) ($arguments['employee_id'] ?? 0),
                    (float) ($arguments['sks'] ?? 0),
                );

                return __('academic.class_data.lecture_classes.teaching_modal.subheading', [
                    'period' => $summary['period_name'],
                ]);
            })
            ->modalContent(fn (array $arguments): View => view(
                'filament.academic.components.lecture-class-teaching-modal',
                [
                    'summary' => $this->resolveTeachingSummary(
                        (int) ($arguments['employee_id'] ?? 0),
                        (float) ($arguments['sks'] ?? 0),
                    ),
                ],
            ))
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.class_data.class_lecturers.actions.close'));
    }

    /**
     * Resolve same-period teaching load summary via LectureClassService.
     *
     * @return array<string, mixed>
     */
    private function resolveTeachingSummary(int $employeeId, float $credits): array
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return app(LectureClassService::class)->getLecturerTeachingSummary(
            employeeId: $employeeId,
            academicPeriodId: (int) $class->ref_academic_period_id,
            excludeClassId: (int) $class->getKey(),
            currentClassCredits: $credits > 0 ? $credits : $class->effective_credits,
        );
    }

    /**
     * Resolve float SKS load from a raw form field value with fallback to course credits.
     */
    private function resolveRowCredits(mixed $rawSks): float
    {
        /** @var LectureClass $class */
        $class = $this->record;

        try {
            $parsed = app(LectureClassRosterService::class)->parseDecimalInput($rawSks);

            return $parsed !== null ? $parsed : $class->effective_credits;
        } catch (InvalidArgumentException) {
            return $class->effective_credits;
        }
    }

    /**
     * Hydrate the Edit Mode repeater state from persisted lecture_class_lecturers rows.
     */
    private function hydrateEditForm(LectureClass $class): void
    {
        $rows = app(LectureClassRosterService::class)->buildLecturersEditRows($class);
        $formatted = [];

        foreach ($rows as $row) {
            $formatted[] = [
                'employee_id' => $row['employee_id'],
                'show_reporting_substitute' => $row['show_reporting_substitute'] ? '1' : '0',
                'reporting_substitute_employee_id' => $row['reporting_substitute_employee_id'],
                'sks_load' => $row['sks_load'],
                'is_primary' => $row['is_primary'],
                'is_questionnaire_active' => $row['is_questionnaire_active'],
                'schedule_ids' => array_map('strval', $row['schedule_ids']),
                'session_numbers_csv' => $row['all_sessions']
                    ? ''
                    : implode(',', $row['session_numbers']),
            ];
        }

        $this->form->fill([
            'lecturers' => $formatted,
        ]);
    }

    /**
     * Reload the backing LectureClass record and rebuild logic-free view data.
     */
    private function refreshViewData(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->viewData = app(LectureClassRosterService::class)->buildLecturersViewData($class);
    }
}
