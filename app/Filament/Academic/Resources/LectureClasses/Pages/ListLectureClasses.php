<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Pages\MonitoringPerkuliahanPage;
use App\Filament\Academic\Pages\Reports\AttendanceSheetReportPage;
use App\Filament\Academic\Pages\Reports\ClassJournalReportPage;
use App\Filament\Academic\Pages\Reports\GradeDistributionReportPage;
use App\Filament\Academic\Pages\Reports\LectureGradesReportPage;
use App\Filament\Academic\Pages\Reports\StudentGradesReportPage;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Livewire\Academic\LectureClassBatchTable;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\LectureClassBatchLog;
use App\Services\Academic\LectureClassBatchService;
use App\Services\Academic\LectureClassExcelService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\StudyProgramSettingService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn as EntryColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;

class ListLectureClasses extends ListRecords
{
    protected static string $resource = LectureClassResource::class;

    private const FIELDS = 'academic.class_data.lecture_classes.fields.';

    #[Locked]
    public array $syncPreview = [];

    protected function batch(): LectureClassBatchService
    {
        return app(LectureClassBatchService::class);
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_classes.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            // Table-wide / filter-based actions only; row-selection actions live in LectureClassResource::table() BulkActionGroup.
            ActionGroup::make([
                $this->generateAction(),
                $this->importAction(true),
                $this->monitorAction(false),
                $this->syncAction(),
                $this->importAction(false),
                $this->updateClassesAction(),
                $this->copyClassesAction(),
                $this->generateSchedulesAction(),
                $this->monitoringLecturesAction(),
            ])->label(__('class_batch.actions'))->icon(Heroicon::OutlinedCog6Tooth)->color('warning')->button(),
            ActionGroup::make([
                $this->printReportAction('printClassJournal', 'academic.reports.print_menu.class_journal', ClassJournalReportPage::class),
                $this->printReportAction('printAttendanceSheet', 'academic.reports.print_menu.attendance_sheet', AttendanceSheetReportPage::class),
                $this->printReportAction('printLectureGrades', 'academic.reports.print_menu.lecture_grades', LectureGradesReportPage::class),
                $this->printReportAction('printStudentGrades', 'academic.reports.print_menu.student_grades', StudentGradesReportPage::class),
                $this->printReportAction('printGradeDistribution', 'academic.reports.print_menu.grade_distribution', GradeDistributionReportPage::class),
            ])->label(__('academic.reports.print_menu.label'))->icon(Heroicon::OutlinedPrinter)->color('info')->button(),
            Action::make('create')
                ->label(__('academic.class_data.lecture_classes.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => LectureClassResource::canCreate())
                ->url(static fn (): string => LectureClassResource::getUrl('create')),
        ];
    }

    private function batchAction(string $name, string $label, string $width, string $submit): Action
    {
        return Action::make($name)->label(__('class_batch.'.$label))->modalWidth($width)
            ->visible(fn () => LectureClassResource::canCreate())
            ->modalSubmitActionLabel(__('class_batch.'.$submit))
            ->modalSubmitAction(fn (Action $action) => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('class_batch.cancel'))
            ->modalCancelAction(fn (Action $action) => $action->color('danger'));
    }

    private function unitKey(): ?string
    {
        return $this->tableFilters['prodi_pengampu']['value'] ?? null;
    }

    private function programId(): ?int
    {
        [$type, $id] = app(StudyProgramSettingService::class)->parseUnitKey($this->unitKey());

        return $type === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && isset($this->batch()->programOptions()[$id]) ? $id : null;
    }

    private function year(): string
    {
        return (string) ($this->tableFilters['curriculum_year']['value'] ?? '');
    }

    private function periodField(): Select
    {
        return Select::make('period_id')->label(__(self::FIELDS.'academic_period'))
            ->options(fn () => $this->batch()->classes->getAcademicPeriodOptions())
            ->default(fn () => $this->tableFilters['ref_academic_period_id']['value'] ?? $this->batch()->classes->resolveDefaultAcademicPeriodId())
            ->required()->live();
    }

    private function programField(): Select
    {
        return Select::make('study_program_id')->label(__(self::FIELDS.'study_program'))
            ->options(fn () => $this->batch()->programOptions())->default(fn () => $this->programId())
            ->placeholder(__('class_batch.pick_program'))->required()->live();
    }

    private function yearField(): Select
    {
        return Select::make('curriculum_year')->label(__('academic.class_data.lecture_classes.filters.curriculum_year'))
            ->options(fn () => $this->batch()->classes->getCurriculumYearOptions())
            ->default(fn () => $this->year() ?: $this->batch()->classes->resolveDefaultCurriculumYear())->live();
    }

    private function generationRows(): array
    {
        $program = $this->programId();
        if (! $program || ! $this->year()) {
            return [];
        }

        $system = $this->batch()->classes->resolveDefaultLectureSystemId();
        $rows = [];
        foreach ($this->batch()->activeCourses($program, $this->year()) as $item) {
            $rows[] = [
                'selected' => false, 'course_id' => $item->course_id,
                'number' => count($rows) + 1, 'code' => $item->course->code, 'name' => $item->course->name,
                'credits' => LectureClassService::formatSksNumber($item->course->credits ?: $item->course->total_credits),
                'status' => __('class_batch.'.($item->is_mandatory ? 'mandatory' : 'elective')),
                'lecture_system_id' => $system, 'class_count' => 1, 'capacity' => 50,
            ];
        }

        return $rows;
    }

    private function generateAction(): Action
    {
        return $this->batchAction('generateClasses', 'generate', '5xl', 'save')
            ->modalHeading(fn () => __('class_batch.generate_title', [
                'unit' => preg_replace('/^—+\s*/u', '', $this->batch()->classes->getProdiFilterOptions()[$this->unitKey()] ?? '—'),
                'year' => $this->year() ?: '—',
            ]))
            ->modalCancelActionLabel(__('class_batch.close'))
            ->schema([
                $this->periodField(),
                Repeater::make('rows')->hiddenLabel()->default(fn () => $this->generationRows())
                    ->visible(fn (Get $get) => filled($get('rows')))
                    ->addable(false)->deletable(false)->reorderable(false)->compact()
                    ->table([
                        TableColumn::make(view('filament.academic.lecture-classes.select-courses')),
                        TableColumn::make(__('class_batch.number')),
                        TableColumn::make(__('class_batch.code')),
                        TableColumn::make(__('class_batch.course_name')),
                        TableColumn::make(__('class_batch.credits')),
                        TableColumn::make(__('class_batch.status')),
                        TableColumn::make(__(self::FIELDS.'lecture_system'))->width('10rem'),
                        TableColumn::make(__('class_batch.class_count'))->width('6rem'),
                        TableColumn::make(__('class_batch.capacity'))->width('7rem'),
                    ])->schema([
                        Group::make([Checkbox::make('selected')->hiddenLabel(), Hidden::make('course_id')]),
                        ...array_map(fn ($key) => TextEntry::make($key)->hiddenLabel()->state(fn (Get $get) => $get($key)),
                            ['number', 'code', 'name', 'credits', 'status']),
                        Select::make('lecture_system_id')->hiddenLabel()
                            ->options(fn () => $this->batch()->classes->getLectureSystemOptions())
                            ->required(fn (Get $get) => (bool) $get('selected')),
                        TextInput::make('class_count')->hiddenLabel()->integer()->minValue(1)->maxValue(65535)
                            ->required(fn (Get $get) => (bool) $get('selected')),
                        TextInput::make('capacity')->hiddenLabel()->integer()->minValue(1)->maxValue(65535)
                            ->required(fn (Get $get) => (bool) $get('selected')),
                    ]),
                SchemaView::make('filament.academic.lecture-classes.empty-courses-table')
                    ->visible(fn (Get $get) => blank($get('rows'))),
            ])
            ->action(function (array $data, Action $action) {
                $rows = collect($data['rows'])->where('selected', true)->all();
                if (! $rows || ! $this->programId()) {
                    Notification::make()->warning()->title(__('class_batch.pick_courses'))->send();
                    $action->halt();
                }

                $result = $this->batch()->generateClassesFromCurriculum($data['period_id'], $this->programId(), $this->year(), $rows);
                Notification::make()->color($result['skipped'] ? 'warning' : 'success')->title(__('class_batch.generated', $result))->send();
            });
    }

    private function importAction(bool $schedule): Action
    {
        $label = $schedule ? 'import_schedule' : 'import_classes';
        $directory = $schedule ? 'tmp-class-schedule-imports' : 'tmp-class-imports';
        $route = $schedule ? 'academic.classes.schedule-template.download' : 'academic.classes.class-template.download';

        return $this->batchAction($schedule ? 'importSchedule' : 'importClasses', $label, '2xl', 'import')
            ->schema([
                $this->periodField(),
                $this->programField()->helperText(view('filament.academic.lecture-classes.import-help', ['message' => __('class_batch.'.$label.'_help')])),
                $this->yearField()->required(),
                FileUpload::make('file')->label(__('class_batch.file'))->disk('local')->directory($directory)
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])
                    ->maxSize(5120)->helperText(__('class_batch.file_help'))->required(),
                Callout::make(__('class_batch.team_notice'))->warning()->visible(! $schedule),
                TextEntry::make('template')->hiddenLabel()
                    ->state(fn (Get $get) => $this->canDownload($get) ? __('class_batch.template') : __('class_batch.pick_template_scope'))
                    ->afterContent([
                        Action::make('downloadTemplate')->label(__('class_batch.download'))->button()->color('info')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->disabled(fn (Get $get) => ! $this->canDownload($get))
                            ->url(fn (Get $get) => $this->canDownload($get) ? route($route, [
                                'period_id' => $get('period_id'), 'study_program_id' => $get('study_program_id'),
                                'curriculum_year' => $get('curriculum_year'),
                            ]) : null),
                    ]),
            ])
            ->extraModalFooterActions($schedule ? [$this->monitorAction(false, true)] : [])
            ->action(function (array $data) use ($schedule, $directory) {
                $file = $data['file'];
                abort_unless(is_string($file) && dirname($file) === $directory && ! str_contains($file, '\\'), 422);
                $disk = Storage::disk('local');
                $arguments = [(int) $data['period_id'], (int) $data['study_program_id'], (string) $data['curriculum_year'], $disk->path($file)];
                $excel = app(LectureClassExcelService::class);
                try {
                    if ($schedule) {
                        $this->notifyLog($excel->importSchedules(...[...$arguments, auth()->id()]));

                        return;
                    }

                    $result = $excel->importClasses(...$arguments);
                    $messages = $result['errors'];
                    if ($result['team_notes']) {
                        array_unshift($messages, __('class_batch.team_result', ['count' => $result['team_notes']]));
                    }
                    Notification::make()->title(__('class_batch.class_result', ['imported' => $result['imported'], 'skipped' => $result['skipped']]))
                        ->body(implode("\n", $messages))->color($messages ? 'warning' : 'success')->persistent()->send();
                } finally {
                    $disk->delete($file);
                }
            });
    }

    private function canDownload(Get $get): bool
    {
        return filled($get('study_program_id')) && filled($get('period_id')) && filled($get('curriculum_year'));
    }

    private function updateClassesAction(): Action
    {
        $directory = 'tmp-class-updates';

        return Action::make('updateClasses')
            ->label(__('class_batch.update_classes'))
            ->modalWidth('2xl')
            ->modalHeading(__('class_batch.update_classes'))
            ->visible(fn (): bool => LectureClassResource::canCreate())
            ->modalSubmitActionLabel(__('class_batch.update_classes'))
            ->modalSubmitAction(fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCloudArrowUp))
            ->modalCancelActionLabel(__('class_batch.cancel'))
            ->modalCancelAction(fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
            ->schema([
                $this->periodField(),
                $this->programField(),
                $this->yearField()->required(),
                FileUpload::make('file')
                    ->label(__('class_batch.file'))
                    ->disk('local')
                    ->directory($directory)
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])
                    ->maxSize(5120)
                    ->helperText(__('class_batch.file_help'))
                    ->required(),
                TextEntry::make('export_data')
                    ->hiddenLabel()
                    ->state(fn (Get $get): string => $this->canDownload($get)
                        ? __('class_batch.update_export_help')
                        : __('class_batch.pick_update_scope'))
                    ->afterContent([
                        Action::make('downloadUpdateExport')
                            ->label(__('class_batch.download_data'))
                            ->button()
                            ->color('info')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->disabled(fn (Get $get): bool => ! $this->canDownload($get))
                            ->url(fn (Get $get): ?string => $this->canDownload($get)
                                ? route('academic.classes.update-export.download', [
                                    'period_id' => $get('period_id'),
                                    'study_program_id' => $get('study_program_id'),
                                    'curriculum_year' => $get('curriculum_year'),
                                ])
                                : null),
                    ]),
                Callout::make(__('class_batch.update_note_title'))
                    ->description(new HtmlString(__('class_batch.update_note_body')))
                    ->info(),
            ])
            ->action(function (array $data) use ($directory): void {
                $file = $data['file'];
                abort_unless(is_string($file) && dirname($file) === $directory && ! str_contains($file, '\\'), 422);
                $disk = Storage::disk('local');

                try {
                    $result = app(LectureClassExcelService::class)->updateClassesFromExcel(
                        (int) $data['period_id'],
                        (int) $data['study_program_id'],
                        (string) $data['curriculum_year'],
                        $disk->path($file),
                    );

                    Notification::make()
                        ->title(__('class_batch.update_result', [
                            'updated' => $result['updated'],
                            'skipped' => $result['skipped'],
                        ]))
                        ->body(implode("\n", $result['errors']))
                        ->color($result['errors'] !== [] ? 'warning' : 'success')
                        ->persistent()
                        ->send();
                } finally {
                    $disk->delete($file);
                }
            });
    }

    private function copyClassesAction(): Action
    {
        return Action::make('copyClasses')
            ->label(__('class_batch.copy_classes'))
            ->modalWidth('2xl')
            ->modalHeading(__('class_batch.copy_classes'))
            ->visible(fn (): bool => LectureClassResource::canCreate())
            ->modalSubmitActionLabel(__('class_batch.copy_classes'))
            ->modalSubmitAction(fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('class_batch.cancel'))
            ->modalCancelAction(fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
            ->schema([
                Grid::make(['default' => 1, 'md' => 2])->schema([
                    Select::make('source_period_id')
                        ->label(__('class_batch.source_period'))
                        ->options(fn (): array => $this->batch()->classes->getAcademicPeriodOptions())
                        ->default(fn () => $this->tableFilters['ref_academic_period_id']['value'] ?? $this->batch()->classes->resolveDefaultAcademicPeriodId())
                        ->searchable()
                        ->native(false)
                        ->required(),
                    Select::make('source_unit_key')
                        ->label(__('class_batch.source_unit'))
                        ->options(fn (): array => $this->batch()->classes->getProdiFilterOptions())
                        ->default(fn () => $this->batch()->classes->resolveDefaultProdiFilterKey())
                        ->searchable()
                        ->native(false)
                        ->required(),
                    Select::make('target_period_id')
                        ->label(__('class_batch.target_period'))
                        ->options(fn (): array => $this->batch()->classes->getAcademicPeriodOptions())
                        ->default(fn () => $this->tableFilters['ref_academic_period_id']['value'] ?? $this->batch()->classes->resolveDefaultAcademicPeriodId())
                        ->searchable()
                        ->native(false)
                        ->required(),
                    Checkbox::make('copy_lecturers')
                        ->label(__('class_batch.copy_lecturers'))
                        ->helperText(__('class_batch.additional_action'))
                        ->default(false),
                ]),
                Callout::make(__('class_batch.copy_notes_title'))
                    ->description(new HtmlString(__('class_batch.copy_notes_body')))
                    ->info(),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    $result = $this->batch()->copyClassesToPeriod(
                        (int) $data['source_period_id'],
                        (string) $data['source_unit_key'],
                        (int) $data['target_period_id'],
                        (bool) ($data['copy_lecturers'] ?? false),
                    );

                    Notification::make()
                        ->color($result['skipped_existing'] > 0 ? 'warning' : 'success')
                        ->title(__('class_batch.copy_result', $result))
                        ->send();
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();
                    $action->halt();
                }
            });
    }

    private function generateSchedulesAction(): Action
    {
        return Action::make('generateSchedules')
            ->label(__('class_batch.generate_schedules'))
            ->modalWidth('2xl')
            ->modalHeading(__('class_batch.generate_schedules'))
            ->visible(fn (): bool => LectureClassResource::canCreate())
            ->modalSubmitActionLabel(__('class_batch.generate_schedules'))
            ->modalSubmitAction(fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('class_batch.cancel'))
            ->modalCancelAction(fn (Action $action): Action => $action->color('danger')->icon(Heroicon::OutlinedXMark))
            ->schema([
                Section::make(__('class_batch.generate_schedule_scope_heading'))
                    ->compact()
                    ->schema([
                        Select::make('period_id')
                            ->label(__(self::FIELDS.'academic_period'))
                            ->options(fn (): array => $this->batch()->classes->getAcademicPeriodOptions())
                            ->default(fn () => $this->tableFilters['ref_academic_period_id']['value'] ?? $this->batch()->classes->resolveDefaultAcademicPeriodId())
                            ->searchable()
                            ->native(false)
                            ->required(),
                        Select::make('unit_key')
                            ->label(__('academic.class_data.lecture_classes.filters.study_program'))
                            ->options(fn (): array => $this->batch()->classes->getProdiFilterOptions())
                            ->default(fn () => $this->unitKey() ?: $this->batch()->classes->resolveDefaultProdiFilterKey())
                            ->searchable()
                            ->native(false)
                            ->required(),
                        Select::make('lecture_system_id')
                            ->label(__(self::FIELDS.'lecture_system'))
                            ->options(fn (): array => $this->batch()->classes->getLectureSystemOptions())
                            ->placeholder(__('academic.class_data.lecture_classes.placeholders.all_lecture_systems'))
                            ->searchable()
                            ->native(false)
                            ->nullable(),
                    ]),
                Section::make(__('class_batch.generate_schedule_option_heading'))
                    ->compact()
                    ->schema([
                        Radio::make('sync_lecturers')
                            ->hiddenLabel()
                            ->options([
                                1 => __('class_batch.generate_schedule_with_lecturers'),
                                0 => __('class_batch.generate_schedule_without_lecturers'),
                            ])
                            ->default(1)
                            ->required(),
                    ]),
            ])
            ->action(function (array $data): void {
                $result = $this->batch()->generateSchedules(
                    (int) $data['period_id'],
                    (string) $data['unit_key'],
                    filled($data['lecture_system_id'] ?? null) ? (int) $data['lecture_system_id'] : null,
                    (bool) ((int) ($data['sync_lecturers'] ?? 1) === 1),
                );

                $hasSkipped = $result['skipped_no_dates'] > 0 || $result['skipped_no_schedule'] > 0;

                Notification::make()
                    ->color($hasSkipped ? 'warning' : 'success')
                    ->title(__('class_batch.generate_schedule_result', $result))
                    ->send();
            });
    }

    private function monitoringLecturesAction(): Action
    {
        return Action::make('monitoringLectures')
            ->label(__('class_batch.monitoring_lectures'))
            ->icon(Heroicon::OutlinedPresentationChartLine)
            ->visible(fn (): bool => MonitoringPerkuliahanPage::canAccess())
            ->openUrlInNewTab()
            ->url(function (): string {
                $query = array_filter([
                    'period_id' => $this->tableFilters['ref_academic_period_id']['value'] ?? $this->batch()->classes->resolveDefaultAcademicPeriodId(),
                    'unit' => $this->unitKey() ?: $this->batch()->classes->resolveDefaultProdiFilterKey(),
                    'curriculum_year' => $this->year() ?: null,
                    'lecture_system_id' => $this->tableFilters['lecture_system_id']['value'] ?? null,
                ], static fn (mixed $v): bool => filled($v));

                return MonitoringPerkuliahanPage::getUrl($query, panel: 'academic');
            });
    }

    /**
     * Build a Cetak dropdown link forwarding active list-kelas filter params to a Laporan filter page.
     *
     * @param  class-string<\Filament\Pages\Page>  $pageClass
     */
    private function printReportAction(string $name, string $labelKey, string $pageClass): Action
    {
        return Action::make($name)
            ->label(__($labelKey))
            ->icon(Heroicon::OutlinedDocumentText)
            ->visible(static fn (): bool => $pageClass::canAccess())
            ->openUrlInNewTab()
            ->url(function () use ($pageClass): string {
                $query = array_filter([
                    'period_id' => $this->tableFilters['ref_academic_period_id']['value'] ?? $this->batch()->classes->resolveDefaultAcademicPeriodId(),
                    'unit' => $this->unitKey() ?: $this->batch()->classes->resolveDefaultProdiFilterKey(),
                    'lecture_system_id' => $this->tableFilters['lecture_system_id']['value'] ?? null,
                    'student_class_id' => $this->tableFilters['student_class_id']['value'] ?? null,
                ], static fn (mixed $v): bool => filled($v));

                return $pageClass::getUrl($query, panel: 'academic');
            });
    }

    private function monitorAction(bool $sync, bool $footer = false): Action
    {
        $type = $sync ? LectureClassBatchLog::SYNC_DATES : LectureClassBatchLog::IMPORT_SCHEDULE;

        return Action::make($footer ? 'monitorBatch' : 'monitorSchedule')
            ->label(__('class_batch.'.($footer ? 'monitor' : 'monitor_schedule')))
            ->color('info')->modalWidth('5xl')
            ->modalHeading(__('class_batch.'.($sync ? 'monitor_sync' : 'monitor_title')))
            ->schema([Livewire::make(LectureClassBatchTable::class, ['type' => $type])->key('logs-'.$type)])
            ->modalSubmitAction(false)->modalCancelActionLabel(__('class_batch.close'))
            ->modalCancelAction(fn (Action $action) => $action->color('danger'));
    }

    private function notifyLog(LectureClassBatchLog $log): void
    {
        Notification::make()->title(__('class_batch.batch_result', $log->only(['success_count', 'skipped_count', 'failed_count'])))
            ->body($log->notes)->color($log->status === 'failed' ? 'danger' : ($log->failed_count ? 'warning' : 'success'))->send();
    }

    private function dates(array $data): array
    {
        if ($data['source'] === 'manual') {
            return [$data['manual_start_date'], $data['manual_end_date']];
        }

        $dates = $this->batch()->resolveMasterPeriodDates($data['period_id']);
        if (! $dates['start_date'] || ! $dates['end_date'] || $dates['end_date'] < $dates['start_date']) {
            Notification::make()->danger()->title(__('class_batch.missing_dates'))->send();
            throw ValidationException::withMessages(['mountedActions.0.data.source' => __('class_batch.missing_dates')]);
        }

        return [$dates['start_date'], $dates['end_date']];
    }

    private function syncAction(): Action
    {
        return $this->batchAction('syncDates', 'sync', '3xl', 'confirm_sync')
            ->modalSubmitAction(false)
            ->beforeFormFilled(function () {
                $this->syncPreview = [];
            })
            ->extraModalFooterActions([$this->monitorAction(true, true)])
            ->schema([
                Wizard::make([
                    Step::make(__('class_batch.scope_title'))->schema([
                        Callout::make(__('class_batch.scope_title'))->warning()
                            ->description(function (Get $get) {
                                if (! $get('period_id') || ! $get('study_program_id')) {
                                    return __('class_batch.scope_help');
                                }
                                $count = $this->batch()->matchingClasses($get('period_id'), $get('study_program_id'), $get('curriculum_year'))->count();

                                return __('class_batch.matches', ['count' => $count]);
                            }),
                        $this->periodField(),
                        $this->programField(),
                        $this->yearField()->default('2026')->placeholder(__('class_batch.all_years'))->nullable(),
                        Radio::make('source')->label(__('class_batch.source'))->inline()->live()->required()
                            ->options(['master' => __('class_batch.master'), 'manual' => __('class_batch.manual')])->default('master'),
                        Callout::make(__('class_batch.master_dates'))->info()->visible(fn (Get $get) => $get('source') === 'master')
                            ->description(fn (Get $get) => __('class_batch.range', $this->batch()->resolveMasterPeriodDates((int) $get('period_id')))),
                        DatePicker::make('manual_start_date')->label(__(self::FIELDS.'start_date'))->required()
                            ->visible(fn (Get $get) => $get('source') === 'manual'),
                        DatePicker::make('manual_end_date')->label(__(self::FIELDS.'end_date'))->required()
                            ->visible(fn (Get $get) => $get('source') === 'manual')->afterOrEqual('manual_start_date'),
                        Callout::make(__('class_batch.warning'))->danger(),
                    ])->afterValidation(function (Get $get) {
                        [$start, $end] = $this->dates([
                            'source' => $get('source'), 'period_id' => $get('period_id'),
                            'manual_start_date' => $get('manual_start_date'), 'manual_end_date' => $get('manual_end_date'),
                        ]);
                        $parameters = [(int) $get('period_id'), (int) $get('study_program_id'), $get('curriculum_year') ?: null, $start, $end];
                        $this->syncPreview = $this->batch()->previewDateSync(...$parameters);
                        $this->syncPreview['parameters'] = $parameters;
                    }),
                    Step::make(__('class_batch.preview_title'))->schema([
                        Callout::make(__('class_batch.preview_title'))->info()
                            ->description(fn () => __('class_batch.summary', [
                                'total' => $this->syncPreview['total'] ?? 0,
                                'eligible' => $this->syncPreview['eligible'] ?? 0,
                                'skipped' => $this->syncPreview['skipped'] ?? 0,
                            ])),
                        RepeatableEntry::make('preview_rows')->hiddenLabel()
                            ->state(fn () => $this->syncPreview['rows'] ?? [])
                            ->table([
                                EntryColumn::make(__(self::FIELDS.'course')),
                                EntryColumn::make(__(self::FIELDS.'name')),
                                EntryColumn::make(__('class_batch.current')),
                                EntryColumn::make(__('class_batch.new')),
                                EntryColumn::make(__('class_batch.status')),
                                EntryColumn::make(__('class_batch.reason')),
                            ])->schema([
                                TextEntry::make('course_label'), TextEntry::make('class_name'),
                                TextEntry::make('current_dates'), TextEntry::make('new_dates'),
                                TextEntry::make('status_badge')->badge()
                                    ->formatStateUsing(fn ($state) => __('class_batch.'.$state))
                                    ->color(fn ($state) => $state === 'eligible' ? 'success' : 'warning'),
                                TextEntry::make('reason')->placeholder('—'),
                            ]),
                    ]),
                ])->nextAction(fn (Action $action) => $action->label(__('class_batch.preview'))->color('success'))
                    ->submitAction(view('filament.academic.lecture-classes.sync-submit')),
            ])
            ->action(function (array $data) {
                [$start, $end] = $this->dates($data);
                $parameters = [(int) $data['period_id'], (int) $data['study_program_id'], $data['curriculum_year'] ?: null, $start, $end];
                if (($this->syncPreview['parameters'] ?? null) !== $parameters) {
                    Notification::make()->warning()->title(__('class_batch.preview_again'))->send();

                    return;
                }

                $this->notifyLog($this->batch()->executeDateSync(...[...$parameters, auth()->id()]));
                $this->syncPreview = [];
            });
    }
}
