<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassExam;
use App\Services\Academic\LectureClassExamService;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Jadwal Ujian ({record}/jadwal-ujian).
 *
 * Manages exam schedules (UTS, UAS, Susulan/Remedial, Ujian Praktikum) and
 * provides the "Atur Peserta Ujian" (Generate Peserta Ujian) modal.
 */
class ManageLectureClassExams extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-exams';

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_exams.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_exams.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_exams.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_exams.navigation_label');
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

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
    }

    /**
     * Determine whether the authenticated user can add, edit, delete, or generate exam participants.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Shared native Filament 5 form schema used by CreateLectureClassExam and EditLectureClassExam.
     *
     * @return list<Section>
     */
    public static function buildExamFormComponents(int $defaultSupervisorItems = 2): array
    {
        return [
            Section::make(__('academic.class_data.class_exams.sections.schedule_detail'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Group::make([
                        Select::make('exam_type')
                            ->label(__('academic.class_data.class_exams.fields.exam_type'))
                            ->options(static fn (): array => LectureClassExamService::examTypeOptions())
                            ->placeholder(__('academic.class_data.class_exams.placeholders.select_exam_type'))
                            ->native(false)
                            ->required(),

                        Select::make('group_number')
                            ->label(__('academic.class_data.class_exams.fields.group_number'))
                            ->options(static fn (): array => LectureClassExamService::groupNumberOptions())
                            ->default(1)
                            ->native(false)
                            ->required(),

                        Select::make('room_id')
                            ->label(__('academic.class_data.class_exams.fields.room'))
                            ->options(static fn (): array => app(LectureClassService::class)->getRoomOptions())
                            ->placeholder(__('academic.class_data.class_exams.placeholders.select_room'))
                            ->searchable()
                            ->native(false)
                            ->required(),
                    ])->columns(1),

                    Group::make([
                        DatePicker::make('exam_date')
                            ->label(__('academic.class_data.class_exams.fields.exam_date'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->required(),

                        Select::make('start_time')
                            ->label(__('academic.class_data.class_exams.fields.start_time'))
                            ->options(static fn (): array => LectureClassService::timeSlotOptions())
                            ->placeholder(__('academic.class_data.class_exams.placeholders.select_time'))
                            ->native(true)
                            ->required(),

                        Select::make('end_time')
                            ->label(__('academic.class_data.class_exams.fields.end_time'))
                            ->options(static fn (): array => LectureClassService::timeSlotOptions())
                            ->placeholder(__('academic.class_data.class_exams.placeholders.select_time'))
                            ->native(true)
                            ->required(),
                    ])->columns(1),
                ]),

            Section::make(__('academic.class_data.class_exams.sections.supervisors'))
                ->schema([
                    Repeater::make('supervisors')
                        ->hiddenLabel()
                        ->addActionLabel(__('academic.class_data.class_exams.actions.add_supervisor'))
                        ->defaultItems($defaultSupervisorItems)
                        ->reorderable(false)
                        ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            Select::make('employee_id')
                                ->label(__('academic.class_data.class_exams.fields.supervisor'))
                                ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                                ->placeholder(__('academic.class_data.class_exams.placeholders.select_supervisor'))
                                ->searchable()
                                ->native(false)
                                ->distinct()
                                ->nullable(),
                        ]),
                ]),
        ];
    }

    /**
     * Register ALL header actions unconditionally (toggle visibility via ->visible(...)).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_exams.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('createExam')
                ->label(__('academic.class_data.class_exams.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => LectureClassResource::getUrl('create-exam', [
                    'record' => $this->record,
                ])),

            Action::make('generateParticipants')
                ->label(__('academic.class_data.class_exams.actions.manage_participants'))
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->modalHeading(__('academic.class_data.class_exams.generate_modal.heading'))
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('academic.class_data.class_exams.actions.generate'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('academic.class_data.class_exams.actions.close'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('info'))
                ->schema([
                    Select::make('order_by')
                        ->label(__('academic.class_data.class_exams.generate_modal.order_by'))
                        ->placeholder(__('academic.class_data.class_exams.generate_modal.placeholder'))
                        ->options(static fn (): array => LectureClassExamService::generateSortOptions())
                        ->native(false)
                        ->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless($this->canManage(), 403);

                    /** @var LectureClass $class */
                    $class = $this->record;

                    try {
                        $result = app(LectureClassExamService::class)->generateExamParticipants(
                            $class,
                            (string) ($data['order_by'] ?? 'nim'),
                        );
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    }

                    if ($result['empty_exams']) {
                        Notification::make()
                            ->warning()
                            ->title(__('academic.class_data.class_exams.notifications.empty_exams'))
                            ->send();

                        return;
                    }

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.class_exams.notifications.participants_generated', [
                            'generated' => $result['generated'],
                            'exams' => $result['exam_count'],
                        ]))
                        ->send();
                }),
        ];
    }

    /**
     * Native Filament 5 exam schedules table (no ->nowrap() calls).
     */
    public function table(Table $table): Table
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return $table
            ->query(fn (): Builder => LectureClassExam::query()
                ->where('lecture_class_id', $class->getKey())
                ->with(['room'])
                ->withCount('participants')
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->orderBy('group_number'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.class_data.class_exams.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('exam_type')
                    ->label(__('academic.class_data.class_exams.columns.exam_type'))
                    ->formatStateUsing(static fn (string $state): string => LectureClassExamService::examTypeOptions()[$state] ?? $state)
                    ->badge()
                    ->color(static fn (string $state): string => LectureClassExamService::examTypeBadgeColor($state)),

                TextColumn::make('group_number')
                    ->label(__('academic.class_data.class_exams.columns.group'))
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('exam_date')
                    ->label(__('academic.class_data.class_exams.columns.date'))
                    ->state(static function (LectureClassExam $record): string {
                        if ($record->exam_date === null) {
                            return '-';
                        }

                        return $record->exam_date
                            ->copy()
                            ->locale(app()->getLocale())
                            ->translatedFormat('j F Y');
                    })
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('time_range')
                    ->label(__('academic.class_data.class_exams.columns.time'))
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('room_display_label')
                    ->label(__('academic.class_data.class_exams.columns.room'))
                    ->wrap(),

                TextColumn::make('participants_count')
                    ->label(__('academic.class_data.class_exams.columns.participants'))
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600; font-variant-numeric: tabular-nums;']),
            ])
            ->recordActions([
                Action::make('editExam')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.class_exams.actions.edit'))
                    ->tooltip(__('academic.class_data.class_exams.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(fn (): bool => $this->canManage())
                    ->url(fn (LectureClassExam $record): string => LectureClassResource::getUrl('edit-exam', [
                        'record' => $this->record,
                        'exam' => $record,
                    ])),

                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.class_exams.actions.delete'))
                    ->tooltip(__('academic.class_data.class_exams.actions.delete'))
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('academic.class_data.class_exams.delete_modal.heading'))
                    ->modalDescription(__('academic.class_data.class_exams.delete_modal.description')),
            ])
            ->emptyStateHeading(__('academic.class_data.class_exams.empty.table'));
    }
}
