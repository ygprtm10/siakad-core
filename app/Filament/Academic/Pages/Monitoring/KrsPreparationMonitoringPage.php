<?php

namespace App\Filament\Academic\Pages\Monitoring;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\KrsPreparationMonitoringService;
use BackedEnum;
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
 * SIM Akademik (/academic) Monitoring > Persiapan KRS (slug: monitoring-krs).
 * Read-only native Filament 5 monitoring dashboard with a 2-column reactive filter card,
 * neutral semantic KPI summary banner with disabled placeholder controls, an 11-column
 * collapsible Faculty-grouped native Filament Table, and a row-click 4-tab
 * Detail Persiapan KRS modal.
 *
 * @property-read Schema $form
 */
class KrsPreparationMonitoringPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public const MODAL_TAB_KESIAPAN = 'kesiapan';

    public const MODAL_TAB_MAHASISWA = 'mahasiswa';

    public const MODAL_TAB_KELAS_KURIKULUM = 'kelas_kurikulum';

    public const MODAL_TAB_TINDAKAN = 'tindakan';

    protected static ?string $slug = 'monitoring-krs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.academic.pages.monitoring.krs-preparation-monitoring';

    /**
     * Live top filter state (academic_period_id, education_level_id, conclusion).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Currently selected StudyProgram ID for the Detail Persiapan KRS modal.
     */
    public ?int $selectedStudyProgramId = null;

    /**
     * Active tab inside the Detail Persiapan KRS modal.
     */
    public string $activeModalTab = self::MODAL_TAB_KESIAPAN;

    // 2-step Perbarui Data modal reactive state
    public bool $isRefreshing = false;

    public bool $refreshCompleted = false;

    public int $refreshCurrentStep = 0;

    public int $refreshProgress = 0;

    public int $refreshTotalSeconds = 0;

    public string $refreshInitiatorName = '';

    /**
     * @var array<int, string>
     */
    public array $refreshStepStatuses = [];

    /**
     * @var array<int, string>
     */
    public array $refreshStepDurations = [];

    /**
     * Transient lightweight context passed across the 2 refresh steps.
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
        return __('krs_preparation.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('krs_preparation.title');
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
     * Initialize top reactive filters with active/latest regular academic period.
     */
    public function mount(): void
    {
        $service = app(KrsPreparationMonitoringService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $levelOptions = $service->getEducationLevelOptions();
        $conclusionOptions = $service->getConclusionFilterOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryLevel = request()->query('education_level_id');
        $levelId = is_numeric($queryLevel) && array_key_exists((int) $queryLevel, $levelOptions)
            ? (int) $queryLevel
            : null;

        $queryConclusion = request()->query('conclusion');
        $conclusion = is_string($queryConclusion) && array_key_exists($queryConclusion, $conclusionOptions)
            ? $queryConclusion
            : null;

        $this->form->fill([
            'academic_period_id' => $periodId,
            'education_level_id' => $levelId,
            'conclusion' => $conclusion,
        ]);

        $this->initializeRefreshState();
    }

    /**
     * Top 2-column native Filament 5 filter card resetting the table reactively.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()
                    ->compact()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('academic_period_id')
                            ->label(__('krs_preparation.filters.academic_period'))
                            ->options(static fn (): array => app(KrsPreparationMonitoringService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('education_level_id')
                            ->label(__('krs_preparation.filters.education_level'))
                            ->options(static fn (): array => app(KrsPreparationMonitoringService::class)->getEducationLevelOptions())
                            ->placeholder(__('krs_preparation.filters.all_levels'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('conclusion')
                            ->label(__('krs_preparation.filters.conclusion'))
                            ->options(static fn (): array => app(KrsPreparationMonitoringService::class)->getConclusionFilterOptions())
                            ->placeholder(__('krs_preparation.filters.all_conclusions'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table with collapsible Faculty grouping, exact 11 columns,
     * zero nowrap() clipping, paginated(false), and row-click Detail Persiapan KRS modal.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(KrsPreparationMonitoringService::class)->buildTableQuery(
                academicPeriodId: $this->resolvedAcademicPeriodId(),
                educationLevelId: $this->resolvedEducationLevelId(),
                conclusionFilter: $this->resolvedConclusionFilter(),
            ))
            ->defaultGroup(
                Group::make('faculty_group_name')
                    ->titlePrefixedWithLabel(false)
                    ->collapsible()
                    ->getKeyFromRecordUsing(static fn (StudyProgram $record): string => (string) ($record->getAttribute('faculty_group_name') ?: __('krs_preparation.table.no_faculty')))
                    ->getTitleFromRecordUsing(static fn (StudyProgram $record): string => strtoupper((string) ($record->getAttribute('faculty_group_name') ?: __('krs_preparation.table.no_faculty'))))
                    ->orderQueryUsing(static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('faculty_group_name', $direction)
                        ->orderBy('ref_study_programs.name', 'asc')),
            )
            ->groupingSettingsHidden()
            ->recordAction('detail')
            ->paginated(false)
            ->emptyStateHeading(__('krs_preparation.table.empty_heading'))
            ->emptyStateDescription(__('krs_preparation.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->columns([
                // 1. PROGRAM STUDI
                TextColumn::make('name')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.study_program'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderProgramCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 2. JUMLAH KELAS (saat ini vs periode lalu)
                TextColumn::make('class_count_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.class_count'),
                        __('krs_preparation.table.columns.class_count_sub'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderClassCountCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 3. KURIKULUM (kelas & mhs aktif)
                TextColumn::make('curriculum_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.curriculum'),
                        __('krs_preparation.table.columns.curriculum_sub'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderCurriculumCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 4. SETTING BUKA KRS
                TextColumn::make('krs_setting_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.krs_setting'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderKrsSettingCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 5. JUMLAH AKM
                TextColumn::make('akm_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.akm_count'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderAkmCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 6. PEMBAYARAN SESUAI ATURAN KRS
                TextColumn::make('payment_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.payment_compliance'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderPaymentCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 7. DOSEN PA (sudah di-plot)
                TextColumn::make('advisor_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.advisor'),
                        __('krs_preparation.table.columns.advisor_sub'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderAdvisorCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 8. SEBARAN SISTEM KULIAH
                TextColumn::make('study_systems_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.study_systems'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderStudySystemsCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 9. STATUS KRS
                TextColumn::make('krs_status_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.krs_status'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderKrsStatusCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 10. KESIMPULAN
                TextColumn::make('conclusion_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.conclusion'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderConclusionCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 11. TO DO LIST
                TextColumn::make('todo_list_summary')
                    ->label(static fn (): HtmlString => app(KrsPreparationMonitoringService::class)->renderColumnHeaderHtml(
                        __('krs_preparation.table.columns.todo_list'),
                    ))
                    ->state(fn (StudyProgram $record): HtmlString => app(KrsPreparationMonitoringService::class)->renderTodoListCellHtml(
                        $this->metricsForRecord($record),
                    ))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),
            ]);
    }

    /**
     * Row-click recordAction handler opening the 4-tab Detail Persiapan KRS modal.
     */
    public function detail(int|string $recordKey): void
    {
        $prodiId = (int) $recordKey;
        if ($prodiId <= 0) {
            return;
        }

        $this->selectedStudyProgramId = $prodiId;
        $this->activeModalTab = self::MODAL_TAB_KESIAPAN;
        unset($this->selectedProgramDetail);

        $this->dispatch('open-modal', id: 'krs-preparation-detail-modal');
    }

    /**
     * Switch the active horizontal tab inside the Detail Persiapan KRS modal.
     */
    public function switchModalTab(string $tab): void
    {
        $allowed = [
            self::MODAL_TAB_KESIAPAN,
            self::MODAL_TAB_MAHASISWA,
            self::MODAL_TAB_KELAS_KURIKULUM,
            self::MODAL_TAB_TINDAKAN,
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeModalTab = $tab;
        }
    }

    /**
     * Close the Detail Persiapan KRS modal cleanly.
     */
    public function closeDetailModal(): void
    {
        $this->dispatch('close-modal', id: 'krs-preparation-detail-modal');
    }

    /**
     * Open the Ringkasan Persiapan KRS modal respecting active filters.
     */
    public function openSummaryModal(): void
    {
        unset($this->summaryModalData);
        $this->dispatch('open-modal', id: 'krs-preparation-summary-modal');
    }

    /**
     * Close the Ringkasan Persiapan KRS modal cleanly.
     */
    public function closeSummaryModal(): void
    {
        $this->dispatch('close-modal', id: 'krs-preparation-summary-modal');
    }

    /**
     * Trigger Filament success toast after Alpine copies summary plain text to clipboard.
     */
    public function notifySummaryCopied(): void
    {
        Notification::make()
            ->success()
            ->title(__('krs_preparation.notifications.summary_copied'))
            ->send();
    }

    /**
     * Open the confirmation modal before starting the 2-step data refresh.
     */
    public function openRefreshConfirmModal(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('open-modal', id: 'krs-preparation-refresh-confirm-modal');
    }

    /**
     * Close the refresh confirmation modal with zero computation or database writes.
     */
    public function closeRefreshConfirmModal(): void
    {
        $this->dispatch('close-modal', id: 'krs-preparation-refresh-confirm-modal');
    }

    /**
     * Confirm data refresh, close confirmation modal, and immediately start the 2-step sequence.
     */
    public function confirmAndStartRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('close-modal', id: 'krs-preparation-refresh-confirm-modal');
        $this->startRefresh();
    }

    /**
     * Start the 2-step sequential refresh workflow inside the Perbarui Data modal.
     */
    public function startRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $user = Auth::user();
        $initiator = $user instanceof User ? (string) $user->name : __('krs_preparation.system_user');

        $this->initializeRefreshState();
        $this->refreshStepStatuses[0] = 'running';
        $this->isRefreshing = true;
        $this->refreshCompleted = false;
        $this->refreshCurrentStep = 0;
        $this->refreshProgress = 0;
        $this->refreshTotalSeconds = 0;
        $this->refreshInitiatorName = $initiator;
        $this->refreshContext = [
            'started_at_ms' => (int) round(microtime(true) * 1000),
            'computed_by' => $user instanceof User ? (int) $user->getKey() : null,
            'computed_by_name' => $initiator,
            'step_timings_ms' => [],
        ];

        $this->dispatch('open-modal', id: 'krs-preparation-refresh-modal');
        $this->js('setTimeout(() => $wire.runNextRefreshStep(), 80)');
    }

    /**
     * Execute the active refresh step (0 -> 50%, 1 -> 100%), persist snapshot, and refresh table & KPIs.
     */
    public function runNextRefreshStep(): void
    {
        if (! $this->isRefreshing || $this->refreshCurrentStep < 0 || $this->refreshCurrentStep > 1) {
            return;
        }

        $step = $this->refreshCurrentStep;
        $service = app(KrsPreparationMonitoringService::class);
        $this->refreshContext = $service->computeStep(
            academicPeriodId: $this->resolvedAcademicPeriodId(),
            stepIndex: $step,
            context: $this->refreshContext,
        );

        $stepMs = (int) ($this->refreshContext['last_step_duration_ms'] ?? 0);
        $this->refreshStepStatuses[$step] = 'done';
        $this->refreshStepDurations[$step] = $stepMs < 1000
            ? __('krs_preparation.refresh_modal.duration_under_one')
            : __('krs_preparation.refresh_modal.duration_seconds', ['seconds' => (int) max(1, round($stepMs / 1000))]);

        $this->refreshProgress = (int) round((($step + 1) / 2) * 100);

        $startedMs = (int) ($this->refreshContext['started_at_ms'] ?? round(microtime(true) * 1000));
        $elapsedMs = max(1, (int) round(microtime(true) * 1000) - $startedMs);
        $this->refreshTotalSeconds = (int) max(1, round($elapsedMs / 1000));

        if ($step < 1) {
            $this->refreshCurrentStep = $step + 1;
            $this->refreshStepStatuses[$this->refreshCurrentStep] = 'running';
            $this->js('setTimeout(() => $wire.runNextRefreshStep(), 60)');

            return;
        }

        $this->isRefreshing = false;
        $this->refreshCompleted = true;
        $this->refreshContext = [];
        $this->refreshTableAndStats();

        Notification::make()
            ->success()
            ->title(__('krs_preparation.notifications.refreshed'))
            ->send();
    }

    /**
     * Close the Perbarui Data modal cleanly.
     */
    public function closeRefreshModal(): void
    {
        $this->dispatch('close-modal', id: 'krs-preparation-refresh-modal');
    }

    /**
     * Perform a full page reload preserving active filters without recomputing snapshots.
     */
    public function reloadMonitoringPage(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $periodId = $this->resolvedAcademicPeriodId();
        $params = array_filter([
            'period_id' => $periodId > 0 ? $periodId : null,
            'education_level_id' => $this->resolvedEducationLevelId(),
            'conclusion' => $this->resolvedConclusionFilter(),
        ], static fn (mixed $v): bool => filled($v));

        $this->redirect(static::getUrl($params, panel: 'academic'), navigate: false);
    }

    /**
     * Summary KPI banner stats computed live from current filters (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryStats(): array
    {
        return app(KrsPreparationMonitoringService::class)->buildSummaryStats(
            academicPeriodId: $this->resolvedAcademicPeriodId(),
            educationLevelId: $this->resolvedEducationLevelId(),
            conclusionFilter: $this->resolvedConclusionFilter(),
        );
    }

    /**
     * Ringkasan Persiapan KRS modal payload computed from active filters.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryModalData(): array
    {
        return app(KrsPreparationMonitoringService::class)->buildSummaryModalData(
            academicPeriodId: $this->resolvedAcademicPeriodId(),
            educationLevelId: $this->resolvedEducationLevelId(),
            conclusionFilter: $this->resolvedConclusionFilter(),
        );
    }

    /**
     * View-ready list of the 2 refresh steps with status and per-step duration label.
     *
     * @return list<array{index: int, number: int, label: string, status: string, duration_label: string}>
     */
    #[Computed]
    public function refreshStepsView(): array
    {
        $items = [];
        foreach (KrsPreparationMonitoringService::refreshSteps() as $idx => $label) {
            $status = $this->refreshStepStatuses[$idx] ?? 'pending';
            $durationLabel = match ($status) {
                'done' => (string) ($this->refreshStepDurations[$idx] ?? __('krs_preparation.refresh_modal.duration_under_one')),
                'running' => __('krs_preparation.refresh_modal.step_running'),
                default => __('krs_preparation.refresh_modal.step_pending'),
            };

            $items[] = [
                'index' => $idx,
                'number' => $idx + 1,
                'label' => $label,
                'status' => $status,
                'duration_label' => $durationLabel,
            ];
        }

        return $items;
    }

    /**
     * Outer-banner Proyeksi Kelas URL forwarding active period_id via explicit panel: 'academic'.
     */
    #[Computed]
    public function classProjectionUrl(): string
    {
        $periodId = $this->resolvedAcademicPeriodId();
        $params = $periodId > 0 ? ['period_id' => $periodId] : [];

        return ClassProjectionPage::getUrl($params, panel: 'academic');
    }

    /**
     * Outer-banner Cetak Laporan URL preserving active period_id, education_level_id, and conclusion filters.
     */
    #[Computed]
    public function printReportUrl(): string
    {
        $queryParams = array_filter([
            'period_id' => $this->resolvedAcademicPeriodId() > 0 ? $this->resolvedAcademicPeriodId() : null,
            'education_level_id' => $this->resolvedEducationLevelId(),
            'conclusion' => $this->resolvedConclusionFilter(),
        ], static fn (mixed $v): bool => filled($v));

        return route('academic.monitoring.krs.print-report', $queryParams);
    }

    /**
     * Complete 4-tab Detail Persiapan KRS modal view payload for the selected study program.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function selectedProgramDetail(): array
    {
        if ($this->selectedStudyProgramId === null || $this->selectedStudyProgramId <= 0) {
            return ['found' => false];
        }

        return app(KrsPreparationMonitoringService::class)->buildDetailPayload(
            studyProgramId: $this->selectedStudyProgramId,
            academicPeriodId: $this->resolvedAcademicPeriodId(),
        );
    }

    /**
     * Fetch cached row metrics for a StudyProgram table record.
     *
     * @return array<string, mixed>
     */
    private function metricsForRecord(StudyProgram $record): array
    {
        return app(KrsPreparationMonitoringService::class)->buildRowMetrics(
            prodi: $record,
            academicPeriodId: $this->resolvedAcademicPeriodId(),
        );
    }

    /**
     * Reset computed summary stats, detail modal payload, and native Filament table on filter updates.
     */
    private function refreshTableAndStats(): void
    {
        unset($this->summaryStats, $this->summaryModalData, $this->selectedProgramDetail, $this->printReportUrl, $this->classProjectionUrl);
        $this->resetTable();
    }

    /**
     * Initialize both refresh steps to pending state.
     */
    private function initializeRefreshState(): void
    {
        $this->refreshStepStatuses = [
            0 => 'pending',
            1 => 'pending',
        ];
        $this->refreshStepDurations = [];
    }

    /**
     * Resolve currently selected academic_period_id filter as integer.
     */
    private function resolvedAcademicPeriodId(): int
    {
        $raw = $this->data['academic_period_id'] ?? null;

        return is_numeric($raw) ? (int) $raw : 0;
    }

    /**
     * Resolve currently selected education_level_id filter as nullable integer.
     */
    private function resolvedEducationLevelId(): ?int
    {
        $raw = $this->data['education_level_id'] ?? null;

        return is_numeric($raw) ? (int) $raw : null;
    }

    /**
     * Resolve currently selected conclusion filter as nullable string.
     */
    private function resolvedConclusionFilter(): ?string
    {
        $raw = $this->data['conclusion'] ?? null;

        return filled($raw) ? (string) $raw : null;
    }
}
