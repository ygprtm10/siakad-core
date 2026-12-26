<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Services\Academic\LectureClassAttendanceService;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Presensi Kelas ({record}/presensi-kelas).
 *
 * Displays all sessions with a 100% native Filament 5 Form Schema attendance modal
 * ("Presensi Peserta Kelas" using Section, TextEntry, Checkbox, Repeater::table(),
 * Select, and TextInput), batch attendance validation ("Validasi Presensi"), and
 * links to 4 printable A4 attendance reports (Dosen & Mahasiswa).
 */
class ManageLectureClassAttendance extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-attendance';

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Dismissible top alert banner text displayed after clicking Validasi Presensi.
     */
    public ?string $validationBannerMessage = null;

    /**
     * Total enrolled students used for attendance percentage calculation.
     */
    public int $totalEnrolledCount = 0;

    #[\Livewire\Attributes\Locked]
    public string $attendanceSnapshot = '';

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_attendance.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_attendance.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_attendance.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_attendance.navigation_label');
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
     * Determine whether the authenticated user can record or validate attendance.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Dismiss the top validation result alert banner.
     */
    public function dismissValidationBanner(): void
    {
        $this->validationBannerMessage = null;
    }

    /**
     * Localized status options for the Presensi Peserta Kelas modal selects.
     *
     * @return array<string, string>
     */
    public static function modalAttendanceStatusOptions(): array
    {
        return [
            LectureClassSessionStudentAttendance::STATUS_ABSENT => __('academic.class_data.class_attendance.modal.statuses.absent'),
            LectureClassSessionStudentAttendance::STATUS_PRESENT => __('academic.class_data.class_attendance.modal.statuses.present'),
            LectureClassSessionStudentAttendance::STATUS_EXCUSED => __('academic.class_data.class_attendance.modal.statuses.excused'),
            LectureClassSessionStudentAttendance::STATUS_SICK => __('academic.class_data.class_attendance.modal.statuses.sick'),
        ];
    }

    /**
     * Register ALL header actions unconditionally (toggle visibility via ->visible(...)).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_attendance.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            ActionGroup::make([
                Action::make('lecturerAttendanceSheet')
                    ->label(__('academic.class_data.class_attendance.actions.attendance_sheet'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => route('academic.class-attendance.lecturer-sheet', [
                        'lectureClass' => $this->record,
                    ]))
                    ->openUrlInNewTab(),

                Action::make('lecturerAttendanceRecap')
                    ->label(__('academic.class_data.class_attendance.actions.attendance_report'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->url(fn (): string => route('academic.class-attendance.lecturer-recap', [
                        'lectureClass' => $this->record,
                    ]))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.class_data.class_attendance.actions.lecturers_menu'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),

            ActionGroup::make([
                Action::make('studentAttendanceSheet')
                    ->label(__('academic.class_data.class_attendance.actions.attendance_sheet'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => route('academic.class-attendance.student-sheet', [
                        'lectureClass' => $this->record,
                    ]))
                    ->openUrlInNewTab(),

                Action::make('studentAttendancePercentage')
                    ->label(__('academic.class_data.class_attendance.actions.attendance_report'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->url(fn (): string => route('academic.class-attendance.student-percentage', [
                        'lectureClass' => $this->record,
                    ]))
                    ->openUrlInNewTab(),

                Action::make('validateAttendance')
                    ->label(__('academic.class_data.class_attendance.actions.validate_attendance'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn (): bool => $this->canManage())
                    ->action(function (): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;
                        $result = app(LectureClassAttendanceService::class)->validateClassAttendance($class);

                        $this->validationBannerMessage = $result['message'];
                        $this->refreshSummary();
                        $this->resetTable();

                        Notification::make()
                            ->color($result['failed'] > 0 ? 'warning' : 'success')
                            ->title($result['message'])
                            ->send();
                    }),
            ])
                ->label(__('academic.class_data.class_attendance.actions.students_menu'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Native Filament 5 per-class session attendance table (no ->nowrap() calls).
     */
    public function table(Table $table): Table
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return $table
            ->query(fn (): Builder => LectureClassSession::query()
                ->where('lecture_class_id', $class->getKey())
                ->with([
                    'room',
                    'sessionLecturers.employee',
                ])
                ->withCount([
                    'studentAttendances as present_students_count' => static fn (Builder $query): Builder => $query
                        ->where('status', LectureClassSessionStudentAttendance::STATUS_PRESENT),
                ])
                ->orderBy('session_number')
                ->orderBy('group_number'))
            ->defaultSort('session_number', 'asc')
            ->columns([
                TextColumn::make('session_number')
                    ->label(__('academic.class_data.class_attendance.columns.session'))
                    ->alignCenter()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600; font-variant-numeric: tabular-nums;']),

                TextColumn::make('session_date')
                    ->label(__('academic.class_data.class_attendance.columns.time'))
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

                        return ($start !== '' && $end !== '') ? sprintf('%s - %s', $start, $end) : '-';
                    })
                    ->sortable()
                    ->extraAttributes(['style' => 'min-width: 10rem; white-space: nowrap;']),

                TextColumn::make('topics_summary')
                    ->label(__('academic.class_data.class_attendance.columns.topics'))
                    ->state(static function (LectureClassSession $record): HtmlString {
                        $plannedRaw = trim(html_entity_decode(strip_tags((string) ($record->planned_topic ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $actualRaw = trim(html_entity_decode(strip_tags((string) ($record->actual_topic ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                        $plannedHtml = $plannedRaw !== '' ? e($plannedRaw) : '<span style="opacity: 0.55;">-</span>';
                        $actualHtml = $actualRaw !== '' ? e($actualRaw) : '<span style="opacity: 0.55;">-</span>';

                        return new HtmlString(
                            '<div style="display: grid; gap: 0.3rem; min-width: 0; white-space: normal; overflow-wrap: break-word;">'
                            .'<div>'.$plannedHtml.'</div>'
                            .'<hr style="margin: 0; border: 0; border-top: 1px solid rgba(148, 163, 184, 0.35);">'
                            .'<div style="opacity: 0.88;">'.$actualHtml.'</div>'
                            .'</div>'
                        );
                    })
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 16rem; max-width: 26rem; white-space: normal; overflow-wrap: break-word;']),

                TextColumn::make('lecturers_display')
                    ->label(__('academic.class_data.class_attendance.columns.lecturers'))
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

                TextColumn::make('room.name')
                    ->label(__('academic.class_data.class_attendance.columns.room'))
                    ->placeholder('')
                    ->wrap(),

                TextColumn::make('present_students_count')
                    ->label(__('academic.class_data.class_attendance.columns.present'))
                    ->alignEnd()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 600;']),

                TextColumn::make('attendance_pct_display')
                    ->label(__('academic.class_data.class_attendance.columns.percentage'))
                    ->state(function (LectureClassSession $record): string {
                        $present = (int) ($record->present_students_count ?? 0);
                        $total = $this->totalEnrolledCount;
                        $pct = $total > 0 ? round(($present / $total) * 100, 2) : 0.0;

                        return number_format($pct, 2, '.', '');
                    })
                    ->alignEnd()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
            ])
            ->recordActions([
                Action::make('fill_attendance')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.class_attendance.columns.attendance_action'))
                    ->tooltip(__('academic.class_data.class_attendance.actions.fill_attendance'))
                    ->icon('heroicon-m-user')
                    ->color('info')
                    ->modalHeading(__('academic.class_data.class_attendance.modal.heading'))
                    ->modalWidth('5xl')
                    ->modalSubmitActionLabel(__('academic.class_data.class_attendance.actions.save'))
                    ->modalSubmitAction(fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedCheck)
                        ->visible(fn (): bool => $this->canManage()))
                    ->modalCancelActionLabel(__('academic.class_data.class_attendance.actions.close'))
                    ->modalCancelAction(static fn (Action $action): Action => $action
                        ->color('danger')
                        ->icon(Heroicon::OutlinedXMark))
                    ->fillForm(fn (LectureClassSession $record): array => $this->buildAttendanceModalFormState($record))
                    ->schema($this->buildAttendanceModalSchema())
                    ->action(function (LectureClassSession $record, array $data): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;

                        $lecturerInputs = is_array($data['lecturers'] ?? null)
                            ? array_values($data['lecturers'])
                            : [];
                        $studentInputs = is_array($data['students'] ?? null)
                            ? array_values($data['students'])
                            : [];

                        try {
                            app(LectureClassAttendanceService::class)->saveSessionAttendance(
                                $class,
                                $record,
                                $lecturerInputs,
                                $studentInputs,
                                $this->attendanceSnapshot,
                            );
                        } catch (\Illuminate\Validation\ValidationException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();

                            return;
                        }

                        $this->refreshSummary();
                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('academic.class_data.class_attendance.notifications.saved'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('academic.class_data.class_attendance.empty.table'));
    }

    /**
     * Hydrate plain scalar form state for the native Filament 5 Presensi Peserta Kelas modal.
     *
     * @return array<string, mixed>
     */
    private function buildAttendanceModalFormState(LectureClassSession $session): array
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $payload = app(LectureClassAttendanceService::class)->getSessionAttendanceModalData($class, $session);
        $this->attendanceSnapshot = hash('sha256', serialize($payload));

        $lecturers = [];
        foreach ($payload['lecturers'] as $row) {
            $displayName = (string) $row['name'];
            if (! empty($row['is_substitute'])) {
                $displayName = sprintf(
                    '%s (%s)',
                    $displayName,
                    __('academic.class_data.class_schedules.detail.roles.substitute'),
                );
            }

            $lecturers[] = [
                'employee_id' => (int) $row['employee_id'],
                'is_substitute' => (bool) ($row['is_substitute'] ?? false),
                'nip' => (string) $row['nip'],
                'name' => $displayName,
                'attendance_notes' => (string) ($row['attendance_notes'] ?? ''),
                'attendance_status' => filled($row['attendance_status'] ?? null)
                    ? (string) $row['attendance_status']
                    : null,
            ];
        }

        $students = [];
        foreach ($payload['students'] as $row) {
            $nim = (string) $row['student_nim'];
            $name = (string) $row['student_name'];

            $students[] = [
                'enrollment_id' => $row['enrollment_id'],
                'student_id' => $row['student_id'],
                'student_nim' => $nim,
                'student_name' => $name,
                'label' => sprintf('%s - %s', $nim, $name),
                'status' => filled($row['status'] ?? null)
                    ? (string) $row['status']
                    : null,
                'notes' => (string) ($row['notes'] ?? ''),
            ];
        }

        return [
            'course_label' => (string) $payload['course_label'],
            'schedule_label' => (string) $payload['schedule_label'],
            'lecture_hours' => (string) $payload['lecture_hours'],
            'mark_all_lecturers_present' => (bool) $payload['all_lecturers_present'],
            'mark_all_students_present' => (bool) $payload['all_students_present'],
            'lecturers' => $lecturers,
            'students' => $students,
        ];
    }

    /**
     * Build the 100% native Filament 5 Form Schema for the Presensi Peserta Kelas modal.
     *
     * @return list<Section>
     */
    private function buildAttendanceModalSchema(): array
    {
        return [
            // Section 1: Compact Session Summary Strip
            Section::make()
                ->compact()
                ->extraAttributes([
                    'style' => 'background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30);',
                ])
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    TextEntry::make('course_label')
                        ->label(__('academic.class_data.class_attendance.modal.course'))
                        ->weight(FontWeight::SemiBold)
                        ->placeholder('-'),

                    TextEntry::make('schedule_label')
                        ->label(__('academic.class_data.class_attendance.modal.schedule'))
                        ->placeholder('-'),

                    TextEntry::make('lecture_hours')
                        ->label(__('academic.class_data.class_attendance.modal.lecture_hours'))
                        ->placeholder('-'),
                ]),

            // Section 2: Dosen Pengajar
            Section::make(__('academic.class_data.class_attendance.modal.lecturers_section'))
                ->compact()
                ->schema([
                    Checkbox::make('mark_all_lecturers_present')
                        ->label(__('academic.class_data.class_attendance.modal.mark_all_present'))
                        ->live()
                        ->visible(static fn (Get $get): bool => filled($get('lecturers')))
                        ->disabled(fn (): bool => ! $this->canManage())
                        ->afterStateUpdated(static function (bool $state, Get $get, Set $set): void {
                            $rows = $get('lecturers');
                            if (! is_array($rows)) {
                                return;
                            }

                            $target = $state ? LectureClassSessionLecturer::STATUS_PRESENT : null;
                            foreach ($rows as $key => $row) {
                                if (is_array($row)) {
                                    $rows[$key]['attendance_status'] = $target;
                                }
                            }

                            $set('lecturers', $rows);
                        }),

                    Repeater::make('lecturers')
                        ->hiddenLabel()
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->compact()
                        ->visible(static fn (Get $get): bool => filled($get('lecturers')))
                        ->table([
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.nip'))
                                ->width('10rem'),
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.lecturer_name')),
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.notes')),
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.status'))
                                ->width('11rem'),
                        ])
                        ->schema([
                            Group::make([
                                TextEntry::make('nip')
                                    ->hiddenLabel()
                                    ->placeholder('-'),
                                Hidden::make('employee_id'),
                                Hidden::make('is_substitute'),
                            ]),

                            TextEntry::make('name')
                                ->hiddenLabel()
                                ->placeholder('-'),

                            TextInput::make('attendance_notes')
                                ->hiddenLabel()
                                ->placeholder(__('academic.class_data.class_attendance.modal.placeholders.notes'))
                                ->maxLength(255)
                                ->nullable()
                                ->disabled(fn (): bool => ! $this->canManage()),

                            Select::make('attendance_status')
                                ->hiddenLabel()
                                ->placeholder(__('academic.class_data.class_attendance.modal.placeholders.select_status'))
                                ->options(static fn (): array => self::modalAttendanceStatusOptions())
                                ->native(true)
                                ->nullable()
                                ->live()
                                ->disabled(fn (): bool => ! $this->canManage())
                                ->afterStateUpdated(static function (Get $get, Set $set): void {
                                    $rows = $get('../../lecturers');
                                    $allPresent = is_array($rows)
                                        && $rows !== []
                                        && collect($rows)->every(
                                            static fn (mixed $row): bool => is_array($row)
                                                && ($row['attendance_status'] ?? null) === LectureClassSessionLecturer::STATUS_PRESENT,
                                        );

                                    $set('../../mark_all_lecturers_present', $allPresent);
                                }),
                        ]),

                    TextEntry::make('empty_lecturers')
                        ->hiddenLabel()
                        ->state(__('academic.class_data.class_attendance.empty.lecturers'))
                        ->visible(static fn (Get $get): bool => blank($get('lecturers'))),
                ]),

            // Section 3: Mahasiswa
            Section::make(__('academic.class_data.class_attendance.modal.students_section'))
                ->compact()
                ->schema([
                    Checkbox::make('mark_all_students_present')
                        ->label(__('academic.class_data.class_attendance.modal.mark_all_present'))
                        ->live()
                        ->visible(static fn (Get $get): bool => filled($get('students')))
                        ->disabled(fn (): bool => ! $this->canManage())
                        ->afterStateUpdated(static function (bool $state, Get $get, Set $set): void {
                            $rows = $get('students');
                            if (! is_array($rows)) {
                                return;
                            }

                            $target = $state ? LectureClassSessionStudentAttendance::STATUS_PRESENT : null;
                            foreach ($rows as $key => $row) {
                                if (is_array($row)) {
                                    $rows[$key]['status'] = $target;
                                }
                            }

                            $set('students', $rows);
                        }),

                    Repeater::make('students')
                        ->hiddenLabel()
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->compact()
                        ->visible(static fn (Get $get): bool => filled($get('students')))
                        ->table([
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.student')),
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.status'))
                                ->width('11rem'),
                            TableColumn::make(__('academic.class_data.class_attendance.modal.columns.notes')),
                        ])
                        ->schema([
                            Group::make([
                                TextEntry::make('label')
                                    ->hiddenLabel()
                                    ->placeholder('-'),
                                Hidden::make('enrollment_id'),
                                Hidden::make('student_id'),
                                Hidden::make('student_nim'),
                                Hidden::make('student_name'),
                            ]),

                            Select::make('status')
                                ->hiddenLabel()
                                ->placeholder(__('academic.class_data.class_attendance.modal.placeholders.select_status'))
                                ->options(static fn (): array => self::modalAttendanceStatusOptions())
                                ->native(true)
                                ->nullable()
                                ->live()
                                ->disabled(fn (): bool => ! $this->canManage())
                                ->afterStateUpdated(static function (Get $get, Set $set): void {
                                    $rows = $get('../../students');
                                    $allPresent = is_array($rows)
                                        && $rows !== []
                                        && collect($rows)->every(
                                            static fn (mixed $row): bool => is_array($row)
                                                && ($row['status'] ?? null) === LectureClassSessionStudentAttendance::STATUS_PRESENT,
                                        );

                                    $set('../../mark_all_students_present', $allPresent);
                                }),

                            TextInput::make('notes')
                                ->hiddenLabel()
                                ->placeholder(__('academic.class_data.class_attendance.modal.placeholders.notes'))
                                ->maxLength(255)
                                ->nullable()
                                ->disabled(fn (): bool => ! $this->canManage()),
                        ]),

                    TextEntry::make('empty_students')
                        ->hiddenLabel()
                        ->state(__('academic.class_data.class_attendance.empty.students'))
                        ->visible(static fn (Get $get): bool => blank($get('students'))),
                ]),
        ];
    }

    /**
     * Reload summary strip data and total enrolled count for the active LectureClass.
     */
    private function refreshSummary(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
        $this->totalEnrolledCount = $class->enrollments()->count();
    }
}
