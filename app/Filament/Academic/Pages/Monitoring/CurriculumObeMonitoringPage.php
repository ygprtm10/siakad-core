<?php

namespace App\Filament\Academic\Pages\Monitoring;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use App\Services\Academic\CurriculumObeMonitoringService;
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
 * SIM Akademik (/academic) Monitoring > Kurikulum OBE (slug: monitoring-kurikulum).
 * Read-only native Filament 5 monitoring dashboard featuring a 2x2 reactive filter card,
 * neutral semantic summary KPI banner with disabled placeholder action buttons, an 8-column
 * Faculty-grouped native Filament Table, and a row-click 7-tab Detail Kurikulum modal.
 *
 * @property-read Schema $form
 */
class CurriculumObeMonitoringPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public const MODAL_TAB_KESIAPAN = 'kesiapan';

    public const MODAL_TAB_PER_SEMESTER = 'per_semester';

    public const MODAL_TAB_CAPAIAN_CPL = 'capaian_cpl';

    public const MODAL_TAB_PENGUKURAN_CPL = 'pengukuran_cpl';

    public const MODAL_TAB_CAPAIAN_PL = 'capaian_pl';

    public const MODAL_TAB_ANALISIS_LENGKAP = 'analisis_lengkap';

    public const MODAL_TAB_TEMUAN_TINDAKAN = 'temuan_tindakan';

    protected static ?string $slug = 'monitoring-kurikulum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.academic.pages.monitoring.curriculum-obe-monitoring';

    /**
     * Live 2x2 filter state (unit_key, curriculum_year, education_level_id, status).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Currently selected StudyProgramCurriculum ID for the Detail Kurikulum modal.
     */
    public ?int $selectedCurriculumId = null;

    /**
     * Active tab inside the Detail Kurikulum modal.
     */
    public string $activeModalTab = self::MODAL_TAB_KESIAPAN;

    /**
     * Optional CPL code filter for Tab 4 (Pengukuran CPL) when CPL scores exist.
     */
    public string $measurementCplFilter = '';

    // 5-step Perbarui Data modal reactive state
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
     * Transient lightweight context passed across the 5 refresh steps.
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
        return __('curriculum_obe.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('curriculum_obe.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                StudyProgramCurriculumResource::canViewAny()
                || LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    /**
     * Initialize top 2x2 filters with default University scope.
     */
    public function mount(): void
    {
        $service = app(CurriculumObeMonitoringService::class);
        $unitOptions = $service->getUnitFilterOptions();
        $yearOptions = $service->getCurriculumYearOptions();
        $levelOptions = $service->getEducationLevelOptions();
        $statusOptions = $service->getStatusFilterOptions();

        $queryUnit = request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : null;

        $queryLevel = request()->query('education_level_id');
        $levelId = is_numeric($queryLevel) && array_key_exists((int) $queryLevel, $levelOptions)
            ? (int) $queryLevel
            : null;

        $queryStatus = request()->query('status');
        $status = is_string($queryStatus) && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        $this->form->fill([
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'education_level_id' => $levelId,
            'status' => $status,
        ]);

        $this->initializeRefreshState();
    }

    /**
     * Top 2x2 native Filament 5 filter card resetting the table reactively.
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
                        Select::make('unit_key')
                            ->label(__('curriculum_obe.filters.unit'))
                            ->options(static fn (): array => app(CurriculumObeMonitoringService::class)->getUnitFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('curriculum_year')
                            ->label(__('curriculum_obe.filters.curriculum_year'))
                            ->options(static fn (): array => app(CurriculumObeMonitoringService::class)->getCurriculumYearOptions())
                            ->placeholder(__('curriculum_obe.filters.all_years'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('education_level_id')
                            ->label(__('curriculum_obe.filters.education_level'))
                            ->options(static fn (): array => app(CurriculumObeMonitoringService::class)->getEducationLevelOptions())
                            ->placeholder(__('curriculum_obe.filters.all_levels'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('status')
                            ->label(__('curriculum_obe.filters.status'))
                            ->options(static fn (): array => app(CurriculumObeMonitoringService::class)->getStatusFilterOptions())
                            ->placeholder(__('curriculum_obe.filters.all_statuses'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table with collapsible Faculty grouping, exact 8 columns,
     * zero nowrap() clipping, and row-click Detail Kurikulum modal action.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(CurriculumObeMonitoringService::class)->buildTableQuery($this->resolvedFilters()))
            ->defaultGroup(
                Group::make('faculty_group_name')
                    ->titlePrefixedWithLabel(false)
                    ->collapsible()
                    ->getKeyFromRecordUsing(static fn (StudyProgramCurriculum $record): string => (string) ($record->getAttribute('faculty_group_name') ?: __('curriculum_obe.table.no_faculty')))
                    ->getTitleFromRecordUsing(static fn (StudyProgramCurriculum $record): string => strtoupper((string) ($record->getAttribute('faculty_group_name') ?: __('curriculum_obe.table.no_faculty'))))
                    ->orderQueryUsing(static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('faculty_group_name', $direction)
                        ->orderBy('prodi_sort_name', 'asc')
                        ->orderBy('study_program_curricula.curriculum_year', 'desc')),
            )
            ->groupingSettingsHidden()
            ->recordAction('detail')
            ->paginated([10, 25, 50, 'all'])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading(__('curriculum_obe.table.empty_heading'))
            ->emptyStateDescription(__('curriculum_obe.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->columns([
                // 1. PROGRAM STUDI
                TextColumn::make('prodi_sort_name')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.study_program'),
                    ))
                    ->state(static fn (StudyProgramCurriculum $record): HtmlString => app(CurriculumObeMonitoringService::class)->renderProgramCellHtml($record))
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 2. KURIKULUM
                TextColumn::make('curriculum_year')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.curriculum'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderCurriculumCellHtml($record, $service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 3. PROFIL LULUSAN & CPL
                TextColumn::make('pl_cpl_summary')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.pl_cpl'),
                        __('curriculum_obe.table.columns.pl_cpl_sublabel'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderPlCplCellHtml($service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 4. MK WAJIB
                TextColumn::make('mandatory_mk_summary')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.mandatory_mk'),
                        __('curriculum_obe.table.columns.mandatory_mk_sublabel'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderMandatoryMkCellHtml($service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 5. IMPLEMENTASI
                TextColumn::make('implementation_summary')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.implementation'),
                        __('curriculum_obe.table.columns.implementation_sublabel'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderImplementationCellHtml($service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 6. CAPAIAN CPL
                TextColumn::make('cpl_attainment_summary')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.cpl_attainment'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderCplAttainmentCellHtml($service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 7. TAHAP & KESIAPAN
                TextColumn::make('stage_readiness_summary')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.stage_readiness'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderStageReadinessCellHtml($service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),

                // 8. TINDAKAN BERIKUTNYA (non-actionable label per scope)
                TextColumn::make('next_action_summary')
                    ->label(static fn (): HtmlString => app(CurriculumObeMonitoringService::class)->renderColumnHeaderHtml(
                        __('curriculum_obe.table.columns.next_action'),
                    ))
                    ->state(static function (StudyProgramCurriculum $record): HtmlString {
                        $service = app(CurriculumObeMonitoringService::class);

                        return $service->renderNextActionCellHtml($service->buildRowMetrics($record));
                    })
                    ->html()
                    ->wrap()
                    ->extraHeaderAttributes(['style' => 'vertical-align: top;']),
            ]);
    }

    /**
     * Row-click recordAction handler opening the 7-tab Detail Kurikulum modal.
     */
    public function detail(int|string $recordKey): void
    {
        $curriculumId = (int) $recordKey;
        if ($curriculumId <= 0) {
            return;
        }

        $this->selectedCurriculumId = $curriculumId;
        $this->activeModalTab = self::MODAL_TAB_KESIAPAN;
        $this->measurementCplFilter = '';
        unset($this->selectedCurriculumDetail);

        $this->dispatch('open-modal', id: 'curriculum-obe-detail-modal');
    }

    /**
     * Refresh the computed modal payload whenever the Tab 4 CPL filter changes.
     */
    public function updatedMeasurementCplFilter(): void
    {
        unset($this->selectedCurriculumDetail);
    }

    /**
     * Switch the active horizontal tab inside the Detail Kurikulum modal.
     */
    public function switchModalTab(string $tab): void
    {
        $allowed = [
            self::MODAL_TAB_KESIAPAN,
            self::MODAL_TAB_PER_SEMESTER,
            self::MODAL_TAB_CAPAIAN_CPL,
            self::MODAL_TAB_PENGUKURAN_CPL,
            self::MODAL_TAB_CAPAIAN_PL,
            self::MODAL_TAB_ANALISIS_LENGKAP,
            self::MODAL_TAB_TEMUAN_TINDAKAN,
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeModalTab = $tab;
        }
    }

    /**
     * Close the Detail Kurikulum modal cleanly.
     */
    public function closeDetailModal(): void
    {
        $this->dispatch('close-modal', id: 'curriculum-obe-detail-modal');
    }

    /**
     * Open the Ringkasan Kurikulum OBE modal respecting current filters.
     */
    public function openSummaryModal(): void
    {
        unset($this->summaryModalData);
        $this->dispatch('open-modal', id: 'curriculum-obe-summary-modal');
    }

    /**
     * Close the Ringkasan Kurikulum OBE modal.
     */
    public function closeSummaryModal(): void
    {
        $this->dispatch('close-modal', id: 'curriculum-obe-summary-modal');
    }

    /**
     * Send Filament success notification after Alpine copies summary plain text.
     */
    public function notifySummaryCopied(): void
    {
        Notification::make()
            ->success()
            ->title(__('curriculum_obe.notifications.summary_copied'))
            ->send();
    }

    /**
     * Open the confirmation modal before starting the 5-step data refresh.
     */
    public function openRefreshConfirmModal(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('open-modal', id: 'curriculum-obe-refresh-confirm-modal');
    }

    /**
     * Close the refresh confirmation modal with zero computation or database writes.
     */
    public function closeRefreshConfirmModal(): void
    {
        $this->dispatch('close-modal', id: 'curriculum-obe-refresh-confirm-modal');
    }

    /**
     * Confirm data refresh, close confirmation modal, and immediately start the 5-step sequence.
     */
    public function confirmAndStartRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('close-modal', id: 'curriculum-obe-refresh-confirm-modal');
        $this->startRefresh();
    }

    /**
     * Start the 5-step sequential refresh workflow inside the Perbarui Data modal.
     */
    public function startRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $user = Auth::user();
        $initiator = $user instanceof User ? (string) $user->name : __('curriculum_obe.system_user');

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

        $this->dispatch('open-modal', id: 'curriculum-obe-refresh-modal');
        $this->js('setTimeout(() => $wire.runNextRefreshStep(), 80)');
    }

    /**
     * Execute the active refresh step (0..4), advance progress (20%..100%), and refresh table after step 4.
     */
    public function runNextRefreshStep(): void
    {
        if (! $this->isRefreshing || $this->refreshCurrentStep < 0 || $this->refreshCurrentStep > 4) {
            return;
        }

        $step = $this->refreshCurrentStep;
        $service = app(CurriculumObeMonitoringService::class);
        $this->refreshContext = $service->computeStep($step, $this->refreshContext);

        $stepMs = (int) ($this->refreshContext['last_step_duration_ms'] ?? 0);
        $this->refreshStepStatuses[$step] = 'done';
        $this->refreshStepDurations[$step] = $stepMs < 1000
            ? __('curriculum_obe.refresh_modal.duration_under_one')
            : __('curriculum_obe.refresh_modal.duration_seconds', ['seconds' => (int) max(1, round($stepMs / 1000))]);

        $this->refreshProgress = (int) round((($step + 1) / 5) * 100);

        $startedMs = (int) ($this->refreshContext['started_at_ms'] ?? round(microtime(true) * 1000));
        $elapsedMs = max(1, (int) round(microtime(true) * 1000) - $startedMs);
        $this->refreshTotalSeconds = (int) max(1, round($elapsedMs / 1000));

        if ($step < 4) {
            $this->refreshCurrentStep = $step + 1;
            $this->refreshStepStatuses[$this->refreshCurrentStep] = 'running';
            $this->js('setTimeout(() => $wire.runNextRefreshStep(), 60)');

            return;
        }

        $this->isRefreshing = false;
        $this->refreshCompleted = true;
        $this->refreshContext = [];
        $this->refreshTableAndStats();
        unset($this->summaryModalData, $this->selectedCurriculumDetail);

        Notification::make()
            ->success()
            ->title(__('curriculum_obe.notifications.refreshed'))
            ->send();
    }

    /**
     * Close the Perbarui Data modal cleanly.
     */
    public function closeRefreshModal(): void
    {
        $this->dispatch('close-modal', id: 'curriculum-obe-refresh-modal');
    }

    /**
     * Perform a full page reload preserving active filters without recomputing snapshots.
     */
    public function reloadMonitoringPage(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $filters = $this->resolvedFilters();
        $params = array_filter([
            'unit_key' => $filters['unit_key'] ?? null,
            'curriculum_year' => $filters['curriculum_year'] ?? null,
            'education_level_id' => $filters['education_level_id'] ?? null,
            'status' => $filters['status'] ?? null,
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
        return app(CurriculumObeMonitoringService::class)->buildSummaryStats($this->resolvedFilters());
    }

    /**
     * Ringkasan Kurikulum OBE modal payload computed from active filters (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryModalData(): array
    {
        return app(CurriculumObeMonitoringService::class)->buildSummaryModalData($this->resolvedFilters());
    }

    /**
     * View-ready list of the 5 refresh steps with status, color, and per-step duration label.
     *
     * @return list<array{index: int, number: int, label: string, status: string, duration_label: string}>
     */
    #[Computed]
    public function refreshStepsView(): array
    {
        $items = [];
        foreach (CurriculumObeMonitoringService::refreshSteps() as $idx => $label) {
            $status = $this->refreshStepStatuses[$idx] ?? 'pending';
            $durationLabel = match ($status) {
                'done' => (string) ($this->refreshStepDurations[$idx] ?? __('curriculum_obe.refresh_modal.duration_under_one')),
                'running' => __('curriculum_obe.refresh_modal.step_running'),
                default => __('curriculum_obe.refresh_modal.step_pending'),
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
     * Complete 7-tab Detail Kurikulum modal view payload for the currently selected row.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function selectedCurriculumDetail(): array
    {
        if ($this->selectedCurriculumId === null || $this->selectedCurriculumId <= 0) {
            return ['found' => false];
        }

        return app(CurriculumObeMonitoringService::class)->buildCurriculumDetailPayload(
            curriculumId: $this->selectedCurriculumId,
            measurementCplFilter: $this->measurementCplFilter,
        );
    }

    /**
     * Outer-banner Cetak Laporan URL preserving active Unit Kerja, Tahun Kurikulum, Jenjang, and Status filters.
     */
    #[Computed]
    public function overviewPrintReportUrl(): string
    {
        $filters = $this->resolvedFilters();
        $queryParams = array_filter([
            'unit_key' => filled($filters['unit_key'] ?? null) ? (string) $filters['unit_key'] : null,
            'curriculum_year' => filled($filters['curriculum_year'] ?? null) ? (string) $filters['curriculum_year'] : null,
            'education_level_id' => is_numeric($filters['education_level_id'] ?? null)
                ? (int) $filters['education_level_id']
                : null,
            'status' => filled($filters['status'] ?? null) ? (string) $filters['status'] : null,
        ], static fn (mixed $v): bool => filled($v));

        return route('academic.monitoring.curriculum.print-report', $queryParams);
    }

    /**
     * Clear cached summary stats and reset the native Filament Table when any filter changes.
     */
    private function refreshTableAndStats(): void
    {
        unset($this->summaryStats, $this->summaryModalData, $this->overviewPrintReportUrl);
        $this->resetTable();
    }

    /**
     * Initialize all 5 refresh steps to pending state.
     */
    private function initializeRefreshState(): void
    {
        $this->refreshStepStatuses = [
            0 => 'pending',
            1 => 'pending',
            2 => 'pending',
            3 => 'pending',
            4 => 'pending',
        ];
        $this->refreshStepDurations = [];
    }

    /**
     * Normalize reactive filter form state.
     *
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        return [
            'unit_key' => filled($this->data['unit_key'] ?? null) ? (string) $this->data['unit_key'] : '',
            'curriculum_year' => filled($this->data['curriculum_year'] ?? null) ? (string) $this->data['curriculum_year'] : null,
            'education_level_id' => is_numeric($this->data['education_level_id'] ?? null)
                ? (int) $this->data['education_level_id']
                : null,
            'status' => filled($this->data['status'] ?? null) ? (string) $this->data['status'] : null,
        ];
    }
}
