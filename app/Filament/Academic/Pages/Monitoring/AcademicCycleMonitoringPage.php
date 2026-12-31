<?php

namespace App\Filament\Academic\Pages\Monitoring;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\AcademicCycleProdiResult;
use App\Models\User;
use App\Services\Academic\AcademicCycleMonitoringService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;

/**
 * SIM Akademik (/academic) Monitoring > Siklus Akademik (slug: monitoring-siklusakademik).
 * Native Filament 5 monitoring dashboard with 3 live filters, 8-step sequential refresh modal,
 * PDDIKTI closure strip + modal, 5 stepper tabs (Agenda + 4 stages with native Filament Table
 * & collapsible Faculty grouping), deadline reminders, Ringkasan Agenda modal (copy + clean
 * A4 portrait print), and A4 landscape full report link.
 *
 * @property-read Schema $form
 */
class AcademicCycleMonitoringPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public const TAB_AGENDA = 'agenda';

    public const TAB_CURRICULUM = AcademicCycleMonitoringService::STAGE_CURRICULUM;

    public const TAB_KRS = AcademicCycleMonitoringService::STAGE_KRS;

    public const TAB_LECTURE = AcademicCycleMonitoringService::STAGE_LECTURE;

    public const TAB_GRADING = AcademicCycleMonitoringService::STAGE_GRADING;

    protected static ?string $slug = 'monitoring-siklusakademik';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.academic.pages.monitoring.academic-cycle-monitoring';

    /**
     * Live filter form state (period_id, unit_key, education_level_id).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public string $activeTab = self::TAB_AGENDA;

    public string $stageFilter = 'all';

    public ?string $selectedDeadlineId = null;

    // 8-step refresh modal reactive state
    public bool $isRefreshing = false;

    public bool $refreshCompleted = false;

    public int $refreshCurrentStep = 0;

    public int $refreshProgress = 0;

    public string $refreshElapsedLabel = '0,0 dtk';

    public string $refreshInitiatorName = '';

    /**
     * @var array<int, string>
     */
    public array $refreshStepStatuses = [];

    /**
     * Transient cross-step computation context for the active refresh run.
     *
     * @var array<string, mixed>
     */
    public array $refreshContext = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.monitoring');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_cycle.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_cycle.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    /**
     * Initialize top filters from optional query string parameters or defaults.
     */
    public function mount(): void
    {
        $service = app(AcademicCycleMonitoringService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();
        $levelOptions = $service->getEducationLevelOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryLevel = request()->query('education_level_id');
        $levelId = is_numeric($queryLevel) && array_key_exists((int) $queryLevel, $levelOptions)
            ? (int) $queryLevel
            : null;

        $this->form->fill([
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'education_level_id' => $levelId,
        ]);

        $queryTab = request()->query('tab');
        $allowedTabs = [
            self::TAB_AGENDA,
            self::TAB_CURRICULUM,
            self::TAB_KRS,
            self::TAB_LECTURE,
            self::TAB_GRADING,
        ];
        if (is_string($queryTab) && in_array($queryTab, $allowedTabs, true)) {
            $this->activeTab = $queryTab;
        }

        $this->initializeRefreshStepStatuses();
    }

    /**
     * 3 Header Action Buttons: Ringkasan, Cetak Laporan, and Perbarui Data.
     *
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('ringkasan')
                ->label(__('academic_cycle.actions.summary'))
                ->color('gray')
                ->icon(Heroicon::OutlinedDocumentText)
                ->disabled(fn (): bool => ! (bool) ($this->viewData['has_snapshot'] ?? false))
                ->action('openSummaryModal'),

            Action::make('cetak_laporan')
                ->label(__('academic_cycle.actions.print_report'))
                ->color('info')
                ->icon(Heroicon::OutlinedPrinter)
                ->disabled(fn (): bool => ! (bool) ($this->viewData['has_snapshot'] ?? false))
                ->url(fn (): string => (string) ($this->viewData['print_report_url'] ?? '#'), shouldOpenInNewTab: true),

            Action::make('perbarui_data')
                ->label(__('academic_cycle.actions.refresh_data'))
                ->color('primary')
                ->icon(Heroicon::OutlinedArrowPath)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedArrowPath)
                ->modalIconColor('primary')
                ->modalHeading(__('academic_cycle.refresh_confirm_modal.heading'))
                ->modalDescription(__('academic_cycle.refresh_confirm_modal.description'))
                ->modalCancelActionLabel(__('academic_cycle.actions.cancel'))
                ->modalSubmitActionLabel(__('academic_cycle.actions.continue'))
                ->action(fn () => $this->startRefresh()),
        ];
    }

    /**
     * 3 Native Filament 5 reactive top filters.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()
                    ->compact()
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        Select::make('period_id')
                            ->label(__('academic_cycle.filters.period'))
                            ->options(static fn (): array => app(AcademicCycleMonitoringService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndCache()),

                        Select::make('unit_key')
                            ->label(__('academic_cycle.filters.unit'))
                            ->options(static fn (): array => app(AcademicCycleMonitoringService::class)->getUnitFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndCache()),

                        Select::make('education_level_id')
                            ->label(__('academic_cycle.filters.education_level'))
                            ->options(static fn (): array => app(AcademicCycleMonitoringService::class)->getEducationLevelOptions())
                            ->placeholder(__('academic_cycle.filters.all_levels'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndCache()),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table for all 4 stage tabs (Kurikulum, Persiapan KRS, Perkuliahan, Penilaian)
     * with collapsible Faculty grouping and reactive per-stage columns.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getStageTableQuery())
            ->defaultGroup(
                Group::make('faculty_group_name')
                    ->titlePrefixedWithLabel(false)
                    ->collapsible()
                    ->getKeyFromRecordUsing(static fn (AcademicCycleProdiResult $record): string => (string) ($record->getAttribute('faculty_group_name') ?: __('academic_cycle.report.no_faculty')))
                    ->getTitleFromRecordUsing(static fn (AcademicCycleProdiResult $record): string => strtoupper((string) ($record->getAttribute('faculty_group_name') ?: __('academic_cycle.report.no_faculty'))))
                    ->getDescriptionFromRecordUsing(fn (AcademicCycleProdiResult $record): ?string => $this->resolveFacultyGroupDescription($record))
                    ->orderQueryUsing(static fn (Builder $query, string $direction): Builder => $query->reorder()->orderBy('faculty_group_name', $direction)->orderBy('prodi_sort_name', 'asc')),
            )
            ->groupingSettingsHidden()
            ->paginated(false)
            ->emptyStateHeading(__('academic_cycle.stage_tabs.no_matching_rows'))
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->columns([
                // Shared Column 1: Program Studi
                TextColumn::make('prodi_sort_name')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('program', __('academic_cycle.columns.study_program'), false, 'left'))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderProgramCell($record))
                    ->description(fn (AcademicCycleProdiResult $record): ?HtmlString => $this->renderProgramOverdueDescription($record))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                // Tab 1: Kurikulum (5 middle columns)
                TextColumn::make('kurikulum_active_curriculum')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('active_curriculum', __('academic_cycle.stage_tabs.columns.kurikulum.active_curriculum'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 0))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_CURRICULUM)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('kurikulum_validated_curriculum')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('validated_curriculum', __('academic_cycle.stage_tabs.columns.kurikulum.validated_curriculum'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 1))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_CURRICULUM)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('kurikulum_obe_design_score')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('obe_design_score', __('academic_cycle.stage_tabs.columns.kurikulum.obe_design_score')))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 2))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_CURRICULUM)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('kurikulum_obe_assessment_score')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('obe_assessment_score', __('academic_cycle.stage_tabs.columns.kurikulum.obe_assessment_score')))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 3))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_CURRICULUM)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('kurikulum_obe_stage')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('obe_stage', __('academic_cycle.stage_tabs.columns.kurikulum.obe_stage')))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 4))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_CURRICULUM)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                // Tab 2: Persiapan KRS (3 middle columns)
                TextColumn::make('krs_schedule_perm_classes')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('schedule_perm_classes', __('academic_cycle.stage_tabs.columns.persiapan_krs.schedule_perm_classes'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 0))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_KRS)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('krs_students_advisors')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('students_advisors', __('academic_cycle.stage_tabs.columns.persiapan_krs.students_advisors'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 1))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_KRS)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('krs_akm_bills')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('akm_bills', __('academic_cycle.stage_tabs.columns.persiapan_krs.akm_bills')))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 2))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_KRS)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                // Tab 3: Perkuliahan (3 middle columns)
                TextColumn::make('lecture_schedule_lecturers_sessions')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('schedule_lecturers_sessions', __('academic_cycle.stage_tabs.columns.perkuliahan.schedule_lecturers_sessions'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 0))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_LECTURE)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('lecture_attendance')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('attendance', __('academic_cycle.stage_tabs.columns.perkuliahan.attendance'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 1))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_LECTURE)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('lecture_exams_cards')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('exams_cards', __('academic_cycle.stage_tabs.columns.perkuliahan.exams_cards'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 2))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_LECTURE)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                // Tab 4: Penilaian (4 middle columns)
                TextColumn::make('grading_grades_and_lock')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('grades_and_lock', __('academic_cycle.stage_tabs.columns.penilaian.grades_and_lock'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 0))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_GRADING)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('grading_clean_data_before_khs')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('clean_data_before_khs', __('academic_cycle.stage_tabs.columns.penilaian.clean_data_before_khs'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 1))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_GRADING)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('grading_schedule_khs_perm')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('schedule_khs_perm', __('academic_cycle.stage_tabs.columns.penilaian.schedule_khs_perm'), true))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 2))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_GRADING)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                TextColumn::make('grading_grade_quality')
                    ->label(fn (): HtmlString => $this->renderStageColumnHeaderForKey('grade_quality', __('academic_cycle.stage_tabs.columns.penilaian.grade_quality')))
                    ->state(fn (AcademicCycleProdiResult $record): HtmlString => $this->renderStageCell($record, 3))
                    ->html()
                    ->alignCenter()
                    ->wrap()
                    ->visible(fn (): bool => $this->activeTab === self::TAB_GRADING)
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;']),

                // Shared Last Column: Skor
                TextColumn::make('stage_score')
                    ->label(__('academic_cycle.columns.score'))
                    ->state(fn (AcademicCycleProdiResult $record): string => $this->resolveRecordScoreDisplay($record))
                    ->badge()
                    ->color(fn (AcademicCycleProdiResult $record): string => $this->resolveRecordScoreColor($record))
                    ->alignCenter()
                    ->extraHeaderAttributes(['style' => 'vertical-align: bottom;'])
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ]);
    }

    /**
     * Switch between Agenda and the 4 cycle stage stepper cards, resetting stageFilter to 'all'.
     */
    public function switchTab(string $tab): void
    {
        $allowed = [
            self::TAB_AGENDA,
            self::TAB_CURRICULUM,
            self::TAB_KRS,
            self::TAB_LECTURE,
            self::TAB_GRADING,
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
            $this->stageFilter = 'all';
            unset($this->activeStagePanel, $this->activeStageTable);
            $this->resetTable();
        }
    }

    /**
     * Filter stage tab rows by Semua ('all'), Bermasalah ('problem'), or Lolos ('passed').
     */
    public function setStageFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'problem', 'passed'], true)) {
            $this->stageFilter = $filter;
            unset($this->activeStagePanel);
            $this->resetTable();
        }
    }

    /**
     * Show a clean Filament info notification for monitoring sub-pages not yet built.
     */
    public function openUnavailableMonitoringNotice(string $menu): void
    {
        Notification::make()
            ->info()
            ->title(__('academic_cycle.notifications.monitoring_unavailable_title', ['menu' => $menu]))
            ->body(__('academic_cycle.notifications.monitoring_unavailable_body', ['menu' => $menu]))
            ->send();
    }

    /**
     * Open the semester lecture deadlines modal from Tab 3 (Perkuliahan).
     */
    public function openLectureDeadlinesModal(): void
    {
        $this->dispatch('open-modal', id: 'cycle-lecture-deadlines-modal');
    }

    /**
     * Close the semester lecture deadlines modal.
     */
    public function closeLectureDeadlinesModal(): void
    {
        $this->dispatch('close-modal', id: 'cycle-lecture-deadlines-modal');
    }

    /**
     * Open the Ringkasan Agenda modal.
     */
    public function openSummaryModal(): void
    {
        if (! (bool) ($this->viewData['has_snapshot'] ?? false)) {
            Notification::make()
                ->warning()
                ->title(__('academic_cycle.notifications.no_snapshot_yet'))
                ->send();

            return;
        }

        $this->dispatch('open-modal', id: 'cycle-summary-modal');
    }

    /**
     * Close the Ringkasan Agenda modal.
     */
    public function closeSummaryModal(): void
    {
        $this->dispatch('close-modal', id: 'cycle-summary-modal');
    }

    /**
     * Open the PDDIKTI per-study-program detail modal.
     */
    public function openPddiktiModal(): void
    {
        $this->dispatch('open-modal', id: 'cycle-pddikti-modal');
    }

    /**
     * Close the PDDIKTI detail modal.
     */
    public function closePddiktiModal(): void
    {
        $this->dispatch('close-modal', id: 'cycle-pddikti-modal');
    }

    /**
     * Open the affected study programs modal for a specific deadline card.
     */
    public function openDeadlineModal(string $deadlineId): void
    {
        $this->selectedDeadlineId = $deadlineId;
        unset($this->selectedDeadline);
        $this->dispatch('open-modal', id: 'cycle-deadline-modal');
    }

    /**
     * Close the deadline detail modal.
     */
    public function closeDeadlineModal(): void
    {
        $this->dispatch('close-modal', id: 'cycle-deadline-modal');
    }

    /**
     * Begin the 8-step sequential refresh workflow inside the Perbarui Data modal.
     */
    public function startRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $scope = $this->resolvedScope();

        if ($scope['period_id'] === null) {
            Notification::make()
                ->warning()
                ->title(__('academic_cycle.notifications.select_period'))
                ->send();

            return;
        }

        $user = Auth::user();
        $initiator = $user instanceof User ? (string) $user->name : __('academic_cycle.system_user');

        $this->initializeRefreshStepStatuses();
        $this->refreshStepStatuses[1] = 'running';
        $this->isRefreshing = true;
        $this->refreshCompleted = false;
        $this->refreshCurrentStep = 1;
        $this->refreshProgress = 0;
        $this->refreshElapsedLabel = '0,0 dtk';
        $this->refreshInitiatorName = $initiator;
        $this->refreshContext = [
            'started_at_ms' => (int) round(microtime(true) * 1000),
            'computed_by' => $user instanceof User ? (int) $user->getKey() : null,
            'computed_by_name' => $initiator,
        ];

        $this->dispatch('open-modal', id: 'cycle-refresh-modal');
        $this->js('setTimeout(() => $wire.runNextRefreshStep(), 80)');
    }

    /**
     * Execute the current refresh step (1..8) and schedule the next step until 100% complete.
     */
    public function runNextRefreshStep(): void
    {
        if (! $this->isRefreshing || $this->refreshCurrentStep < 1 || $this->refreshCurrentStep > 8) {
            return;
        }

        $scope = $this->resolvedScope();
        if ($scope['period_id'] === null) {
            $this->isRefreshing = false;

            return;
        }

        $step = $this->refreshCurrentStep;
        $service = app(AcademicCycleMonitoringService::class);
        $this->refreshContext = $service->computeStep(
            $scope['period_id'],
            $step,
            $this->refreshContext,
        );

        $this->refreshStepStatuses[$step] = 'done';
        $this->refreshProgress = (int) round(($step / 8) * 100);

        $startedMs = (int) ($this->refreshContext['started_at_ms'] ?? round(microtime(true) * 1000));
        $elapsedSec = max(0.1, ((int) round(microtime(true) * 1000) - $startedMs) / 1000);
        $this->refreshElapsedLabel = number_format($elapsedSec, 1, ',', '.').' dtk';

        if ($step < 8) {
            $this->refreshCurrentStep = $step + 1;
            $this->refreshStepStatuses[$this->refreshCurrentStep] = 'running';
            $this->js('setTimeout(() => $wire.runNextRefreshStep(), 60)');

            return;
        }

        $this->isRefreshing = false;
        $this->refreshCompleted = true;
        $this->refreshContext = [];
        $this->refreshTableAndCache();

        Notification::make()
            ->success()
            ->title(__('academic_cycle.notifications.refreshed'))
            ->send();
    }

    /**
     * Close the refresh modal.
     */
    public function closeRefreshModal(): void
    {
        $this->dispatch('close-modal', id: 'cycle-refresh-modal');
    }

    /**
     * Perform a full page reload preserving active filters and tab without recomputing snapshots.
     */
    public function reloadMonitoringPage(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $scope = $this->resolvedScope();
        $params = array_filter([
            'period_id' => $scope['period_id'],
            'unit_key' => $scope['unit_key'],
            'education_level_id' => $scope['education_level_id'],
            'tab' => $this->activeTab !== self::TAB_AGENDA ? $this->activeTab : null,
        ], static fn (mixed $v): bool => filled($v));

        $this->redirect(static::getUrl($params, panel: 'academic'), navigate: false);
    }

    /**
     * Trigger a Filament toast after Alpine copies plain text to the clipboard.
     */
    public function notifyCopied(string $kind = 'summary'): void
    {
        $title = $kind === 'reminder'
            ? __('academic_cycle.notifications.reminder_copied')
            : __('academic_cycle.notifications.summary_copied');

        Notification::make()
            ->success()
            ->title($title)
            ->send();
    }

    /**
     * Pre-computed, zero-@php view model for the monitoring page.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function viewData(): array
    {
        $scope = $this->resolvedScope();
        $service = app(AcademicCycleMonitoringService::class);

        return $service->buildMonitoringViewData(
            $scope['period_id'] ?? 0,
            $scope['unit_key'] ?? '',
            $scope['education_level_id'],
        );
    }

    /**
     * View-ready list of the 8 refresh steps with current badge status for the modal.
     *
     * @return list<array{step: int, label: string, status: string, badge_color: string, status_label: string}>
     */
    #[Computed]
    public function refreshStepsView(): array
    {
        $items = [];
        foreach (AcademicCycleMonitoringService::refreshSteps() as $step => $label) {
            $st = $this->refreshStepStatuses[$step] ?? 'pending';
            $items[] = [
                'step' => $step,
                'label' => $label,
                'status' => $st,
                'badge_color' => match ($st) {
                    'done' => 'success',
                    'running' => 'primary',
                    default => 'gray',
                },
                'status_label' => match ($st) {
                    'done' => __('academic_cycle.refresh_modal.step_done'),
                    'running' => __('academic_cycle.refresh_modal.step_running'),
                    default => __('academic_cycle.refresh_modal.step_pending'),
                },
            ];
        }

        return $items;
    }

    /**
     * Currently selected deadline item for the deadline detail modal.
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function selectedDeadline(): ?array
    {
        if (blank($this->selectedDeadlineId)) {
            return null;
        }

        foreach ((array) ($this->viewData['all_deadlines'] ?? []) as $item) {
            if (($item['id'] ?? null) === $this->selectedDeadlineId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Current active stage panel (Tabs 1..4) filtered by $this->stageFilter (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function activeStagePanel(): array
    {
        $panels = (array) ($this->viewData['stage_panels'] ?? []);
        $panel = $panels[$this->activeTab] ?? null;

        if (! is_array($panel)) {
            return [
                'stage_key' => $this->activeTab,
                'counts' => ['all' => 0, 'problem' => 0, 'passed' => 0],
                'action_button' => ['label' => '', 'url' => null, 'unavailable_menu' => null],
                'deadline_strip' => null,
                'common_issues' => [],
                'columns' => [],
                'faculty_groups' => [],
                'filtered_faculty_groups' => [],
            ];
        }

        $filter = $this->stageFilter;
        $filteredGroups = [];
        $facultyDescriptions = [];
        $service = app(AcademicCycleMonitoringService::class);

        foreach ((array) ($panel['faculty_groups'] ?? []) as $group) {
            $rows = array_values(array_filter(
                (array) ($group['rows'] ?? []),
                static fn (array $row): bool => $filter === 'all' || ($row['filter_bucket'] ?? '') === $filter,
            ));

            if ($rows === []) {
                continue;
            }

            $countLabel = __('academic_cycle.stage_tabs.faculty_prodi_count', ['count' => count($rows)]);
            $statusSummary = $filter === 'all'
                ? (string) ($group['status_summary'] ?? $service->summarizeFilteredFacultyStatus($rows))
                : $service->summarizeFilteredFacultyStatus($rows);

            $group['rows'] = $rows;
            $group['filtered_prodi_count_label'] = $countLabel;
            $group['filtered_status_summary'] = $statusSummary;
            $filteredGroups[] = $group;

            $fid = (int) ($group['faculty_id'] ?? 0);
            $facultyDescriptions[$fid] = $countLabel.' · '.$statusSummary;
        }

        $columnsByKey = [];
        foreach ((array) ($panel['columns'] ?? []) as $col) {
            $key = (string) ($col['key'] ?? '');
            if ($key !== '') {
                $columnsByKey[$key] = $col;
            }
        }

        $panel['filtered_faculty_groups'] = $filteredGroups;
        $panel['faculty_descriptions_by_id'] = $facultyDescriptions;
        $panel['columns_by_key'] = $columnsByKey;

        return $panel;
    }

    /**
     * Build the SQLite + MySQL safe Eloquent query for the active stage tab.
     *
     * @return Builder<AcademicCycleProdiResult>
     */
    private function getStageTableQuery(): Builder
    {
        $snapshotId = (int) ($this->viewData['snapshot_id'] ?? 0);
        $scope = $this->resolvedScope();

        return app(AcademicCycleMonitoringService::class)->buildStageTableQuery(
            snapshotId: $snapshotId,
            stageKey: $this->activeTab,
            stageFilter: $this->stageFilter,
            unitKey: (string) ($scope['unit_key'] ?? ''),
            educationLevelId: $scope['education_level_id'],
        );
    }

    /**
     * Render a stage column header using active stage metadata (mandatory badge + optional sublabel).
     */
    private function renderStageColumnHeaderForKey(
        string $columnKey,
        string $fallbackLabel,
        bool $defaultMandatory = false,
        string $align = 'center',
    ): HtmlString {
        $col = $this->activeStagePanel['columns_by_key'][$columnKey] ?? null;

        return app(AcademicCycleMonitoringService::class)->renderStageColumnHeader(
            label: (string) ($col['label'] ?? $fallbackLabel),
            mandatory: (bool) ($col['mandatory'] ?? $defaultMandatory),
            sublabel: isset($col['sublabel']) ? (string) $col['sublabel'] : null,
            sublabelTone: (string) ($col['sublabel_tone'] ?? 'muted'),
            align: $align,
        );
    }

    /**
     * Render the Program Studi column value (with Stage 3 incomplete pill on Penilaian tab).
     */
    private function renderProgramCell(AcademicCycleProdiResult $record): HtmlString
    {
        $row = $this->resolveStageRowForRecord($record);
        $programName = (string) ($row['program_name'] ?? $record->studyProgram?->formatted_name ?? $record->getAttribute('prodi_sort_name') ?? '-');
        $showStage3Badge = $this->activeTab === self::TAB_GRADING
            && $record->lecture_status === AcademicCycleProdiResult::STATUS_NOT_ACHIEVED;

        return app(AcademicCycleMonitoringService::class)->renderProgramColumnHtml($programName, $showStage3Badge);
    }

    /**
     * Render overdue deadline description beneath Program Studi on Tab 3 (Perkuliahan).
     */
    private function renderProgramOverdueDescription(AcademicCycleProdiResult $record): ?HtmlString
    {
        if ($this->activeTab !== self::TAB_LECTURE) {
            return null;
        }

        $row = $this->resolveStageRowForRecord($record);

        return app(AcademicCycleMonitoringService::class)->renderOverdueDescriptionHtml(
            isset($row['overdue_note']) ? (string) $row['overdue_note'] : null,
        );
    }

    /**
     * Render a stage checkpoint cell by index for the given study program result.
     */
    private function renderStageCell(AcademicCycleProdiResult $record, int $cellIndex): HtmlString
    {
        $row = $this->resolveStageRowForRecord($record);
        $cell = $row['cells'][$cellIndex] ?? null;

        return app(AcademicCycleMonitoringService::class)->renderStageCellHtml(is_array($cell) ? $cell : null);
    }

    /**
     * Resolve formatted stage score display ("85%" or "–") for the Skor badge column.
     */
    private function resolveRecordScoreDisplay(AcademicCycleProdiResult $record): string
    {
        $row = $this->resolveStageRowForRecord($record);
        if (isset($row['score_display'])) {
            return (string) $row['score_display'];
        }

        return match ($this->activeTab) {
            self::TAB_CURRICULUM => $record->curriculum_score.'%',
            self::TAB_KRS => $record->krs_score.'%',
            self::TAB_LECTURE => $record->lecture_score.'%',
            self::TAB_GRADING => $record->grading_score.'%',
            default => '–',
        };
    }

    /**
     * Resolve semantic Filament badge color for the Skor column.
     */
    private function resolveRecordScoreColor(AcademicCycleProdiResult $record): string
    {
        $row = $this->resolveStageRowForRecord($record);
        $tone = (string) ($row['score_tone'] ?? 'muted');

        return match ($tone) {
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Resolve native Filament collapsible Faculty group description (e.g. "3 program studi · 2 perlu perhatian").
     */
    private function resolveFacultyGroupDescription(AcademicCycleProdiResult $record): ?string
    {
        $fid = (int) ($record->studyProgram?->faculty_id ?? 0);
        $descriptions = (array) ($this->activeStagePanel['faculty_descriptions_by_id'] ?? []);

        return isset($descriptions[$fid]) ? (string) $descriptions[$fid] : null;
    }

    /**
     * Lookup precomputed stage row metadata for a given AcademicCycleProdiResult record.
     *
     * @return array<string, mixed>|null
     */
    private function resolveStageRowForRecord(AcademicCycleProdiResult $record): ?array
    {
        $rows = (array) ($this->activeStagePanel['rows_by_prodi'] ?? []);
        $row = $rows[(int) $record->study_program_id] ?? null;

        return is_array($row) ? $row : null;
    }

    /**
     * Clear computed cache and reset the Filament Table when top filters or snapshot change.
     */
    private function refreshTableAndCache(): void
    {
        $this->clearComputedCache();
        $this->resetTable();
    }

    /**
     * Current active stage table payload when viewing tabs 1..4.
     *
     * @return array{columns: list<array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    #[Computed]
    public function activeStageTable(): array
    {
        $tables = (array) ($this->viewData['stage_tables'] ?? []);

        return $tables[$this->activeTab] ?? ['columns' => [], 'rows' => []];
    }

    /**
     * Reset all 8 refresh step statuses to pending.
     */
    private function initializeRefreshStepStatuses(): void
    {
        $statuses = [];
        for ($i = 1; $i <= 8; $i++) {
            $statuses[$i] = 'pending';
        }
        $this->refreshStepStatuses = $statuses;
    }

    /**
     * Resolve normalized filter scope from form state.
     *
     * @return array{period_id: ?int, unit_key: ?string, education_level_id: ?int}
     */
    private function resolvedScope(): array
    {
        return [
            'period_id' => is_numeric($this->data['period_id'] ?? null) ? (int) $this->data['period_id'] : null,
            'unit_key' => filled($this->data['unit_key'] ?? null) ? (string) $this->data['unit_key'] : null,
            'education_level_id' => is_numeric($this->data['education_level_id'] ?? null)
                ? (int) $this->data['education_level_id']
                : null,
        ];
    }

    /**
     * Clear cached computed properties when filters or snapshots change.
     */
    private function clearComputedCache(): void
    {
        unset($this->viewData, $this->selectedDeadline, $this->activeStagePanel, $this->activeStageTable);
    }
}
