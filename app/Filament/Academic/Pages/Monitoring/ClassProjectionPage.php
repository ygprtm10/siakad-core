<?php

namespace App\Filament\Academic\Pages\Monitoring;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\ClassProjectionItem;
use App\Models\User;
use App\Services\Academic\ClassProjectionService;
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
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;

/**
 * SIM Akademik (/academic) Proyeksi Kelas (slug: proyeksikelas, unregistered from sidebar —
 * opened in a new tab from Monitoring > Persiapan KRS).
 * Features a 2x3 reactive filter card, neutral semantic summary banner, 7-KPI Kesiapan KRS Mahasiswa
 * section + full-width 5-col prodi table, 16-col native Filament 5 Table, Ringkasan modal,
 * 1-step Perbarui Data refresh modal, and A4 portrait/landscape print routes.
 *
 * @property-read Schema $form
 */
class ClassProjectionPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $slug = 'proyeksikelas';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.monitoring.class-projection';

    /**
     * Live 2x3 filter state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Selected ClassProjectionItem ID for the Kuota per Program Studi modal.
     */
    public ?int $selectedQuotaItemId = null;

    // 1-step Perbarui Data modal reactive state
    public bool $isRefreshing = false;

    public bool $refreshCompleted = false;

    public int $refreshProgress = 0;

    public int $refreshTotalSeconds = 0;

    public string $refreshStepStatus = 'pending';

    public string $refreshStepDuration = '';

    public string $refreshInitiatorName = '';

    /**
     * @var array<string, mixed>
     */
    public array $refreshContext = [];

    public function getTitle(): string|Htmlable
    {
        return __('class_projection.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('class_projection.subheading');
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
     * Initialize 6 reactive filters from query parameters or defaults.
     */
    public function mount(): void
    {
        $service = app(ClassProjectionService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $prodiOptions = $service->getStudyProgramOptions();
        $yearOptions = $service->getCurriculumYearOptions();
        $cohortOptions = $service->getCohortYearOptions();
        $systemOptions = $service->getLearningSystemOptions();
        $statusOptions = $service->getStatusOptions();

        $queryPeriod = request()->query('period_id') ?? request()->query('academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryProdi = request()->query('study_program_id');
        $prodiId = is_numeric($queryProdi) && array_key_exists((int) $queryProdi, $prodiOptions)
            ? (int) $queryProdi
            : null;

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : $service->resolveDefaultCurriculumYear((int) ($periodId ?? 0));

        $queryCohort = request()->query('cohort_year');
        $cohortYear = is_string($queryCohort) && array_key_exists($queryCohort, $cohortOptions)
            ? $queryCohort
            : null;

        $querySystem = request()->query('learning_system_id');
        $systemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        $queryStatus = request()->query('status');
        $status = is_string($queryStatus) && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        $this->form->fill([
            'academic_period_id' => $periodId,
            'study_program_id' => $prodiId,
            'curriculum_year' => $curriculumYear,
            'cohort_year' => $cohortYear,
            'learning_system_id' => $systemId,
            'status' => $status,
        ]);
    }

    /**
     * Top 2x3 reactive native Filament 5 filter card.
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
                        Select::make('academic_period_id')
                            ->label(__('class_projection.filters.academic_period'))
                            ->options(static fn (): array => app(ClassProjectionService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('study_program_id')
                            ->label(__('class_projection.filters.study_program'))
                            ->options(static fn (): array => app(ClassProjectionService::class)->getStudyProgramOptions())
                            ->placeholder(__('class_projection.filters.all_study_programs'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('curriculum_year')
                            ->label(__('class_projection.filters.curriculum_year'))
                            ->options(static fn (): array => app(ClassProjectionService::class)->getCurriculumYearOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('cohort_year')
                            ->label(__('class_projection.filters.cohort_year'))
                            ->options(static fn (): array => app(ClassProjectionService::class)->getCohortYearOptions())
                            ->placeholder(__('class_projection.filters.all_cohorts'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('learning_system_id')
                            ->label(__('class_projection.filters.learning_system'))
                            ->options(static fn (): array => app(ClassProjectionService::class)->getLearningSystemOptions())
                            ->placeholder(__('class_projection.filters.all_learning_systems'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),

                        Select::make('status')
                            ->label(__('class_projection.filters.class_status'))
                            ->options(static fn (): array => app(ClassProjectionService::class)->getStatusOptions())
                            ->placeholder(__('class_projection.filters.all_statuses'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshTableAndStats()),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 16-column Table querying persisted ClassProjectionItem rows.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(ClassProjectionService::class)->buildTableQuery($this->resolvedFilters()))
            ->paginated([15, 25, 50, 'all'])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading(__('class_projection.table.empty_heading'))
            ->emptyStateDescription(__('class_projection.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedPresentationChartBar)
            ->columns([
                // 1. NO
                TextColumn::make('row_index')
                    ->label(__('class_projection.table.cols.no'))
                    ->rowIndex()
                    ->alignCenter(),

                // 2. ID MK
                TextColumn::make('course_code')
                    ->label(__('class_projection.table.cols.course_code'))
                    ->sortable()
                    ->searchable()
                    ->weight('semibold')
                    ->wrap(),

                // 3. NAMA MK
                TextColumn::make('course_name')
                    ->label(__('class_projection.table.cols.course_name'))
                    ->sortable()
                    ->searchable()
                    ->wrap(),

                // 4. W/P
                TextColumn::make('is_mandatory')
                    ->label(__('class_projection.table.cols.mandatory'))
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('class_projection.table.mandatory_code')
                        : __('class_projection.table.elective_code'))
                    ->badge()
                    ->color(static fn (bool $state): string => $state ? 'primary' : 'gray')
                    ->alignCenter(),

                // 5. SEM
                TextColumn::make('semester')
                    ->label(__('class_projection.table.cols.semester'))
                    ->sortable()
                    ->alignCenter(),

                // 6. JUMLAH PROGRAM STUDI (clickable primary badge opening Kuota per Program Studi modal)
                TextColumn::make('study_program_count')
                    ->label(__('class_projection.table.cols.prodi_count'))
                    ->state(static fn (ClassProjectionItem $record): HtmlString => app(ClassProjectionService::class)->renderProdiCountBadgeHtml($record))
                    ->html()
                    ->action(fn (ClassProjectionItem $record) => $this->openQuotaModal($record->getKey()))
                    ->sortable()
                    ->alignCenter(),

                // 7. JUMLAH MAHASISWA
                TextColumn::make('student_count')
                    ->label(__('class_projection.table.cols.student_count'))
                    ->state(static fn (ClassProjectionItem $record): HtmlString => app(ClassProjectionService::class)->renderCountWithBreakdownHtml(
                        (int) $record->student_count,
                        $record->student_breakdown_label,
                    ))
                    ->html()
                    ->sortable()
                    ->alignCenter(),

                // 8. JUMLAH AMBIL KRS
                TextColumn::make('krs_taken_count')
                    ->label(__('class_projection.table.cols.krs_taken'))
                    ->state(static fn (ClassProjectionItem $record): HtmlString => app(ClassProjectionService::class)->renderCountWithBreakdownHtml(
                        (int) $record->krs_taken_count,
                        $record->krs_taken_breakdown_label,
                    ))
                    ->html()
                    ->sortable()
                    ->alignCenter(),

                // 9. ADA MENGULANG
                TextColumn::make('retake_count')
                    ->label(__('class_projection.table.cols.retake'))
                    ->formatStateUsing(static fn (mixed $state): string => (int) $state > 0 ? (string) $state : '-')
                    ->sortable()
                    ->alignCenter(),

                // 10. DAYA TAMPUNG KELAS
                TextColumn::make('class_capacity')
                    ->label(__('class_projection.table.cols.class_capacity'))
                    ->sortable()
                    ->alignCenter(),

                // 11. JUMLAH KELAS
                TextColumn::make('class_count')
                    ->label(__('class_projection.table.cols.class_count'))
                    ->sortable()
                    ->alignCenter(),

                // 12. RERATA DAYA TAMPUNG
                TextColumn::make('avg_capacity')
                    ->label(__('class_projection.table.cols.avg_capacity'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? (string) $state : '-')
                    ->sortable()
                    ->alignCenter(),

                // 13. JUMLAH KELAS IDEAL
                TextColumn::make('ideal_class_count')
                    ->label(__('class_projection.table.cols.ideal_class_count'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? (string) $state : '-')
                    ->sortable()
                    ->alignCenter(),

                // 14. STATUS
                TextColumn::make('status')
                    ->label(__('class_projection.table.cols.status'))
                    ->formatStateUsing(static fn (string $state): string => $state === ClassProjectionItem::STATUS_SHORTAGE
                        ? __('class_projection.statuses.shortage')
                        : __('class_projection.statuses.sufficient'))
                    ->badge()
                    ->color(static fn (string $state): string => $state === ClassProjectionItem::STATUS_SHORTAGE ? 'danger' : 'success')
                    ->sortable()
                    ->searchable()
                    ->alignCenter(),

                // 15. KESIAPAN KRS
                TextColumn::make('krs_ready_count')
                    ->label(__('class_projection.table.cols.krs_readiness'))
                    ->state(static fn (ClassProjectionItem $record): HtmlString => app(ClassProjectionService::class)->renderKrsReadinessCellHtml($record))
                    ->html()
                    ->sortable()
                    ->wrap(),

                // 16. KELAS
                TextColumn::make('class_names')
                    ->label(__('class_projection.table.cols.classes'))
                    ->formatStateUsing(static fn (?string $state): string => filled($state) ? $state : '-')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
            ]);
    }

    /**
     * Open the Kuota per Program Studi modal for a specific ClassProjectionItem row.
     */
    public function openQuotaModal(int|string $itemId): void
    {
        $id = (int) $itemId;
        if ($id <= 0) {
            return;
        }

        $this->selectedQuotaItemId = $id;
        unset($this->selectedQuotaModalData);
        $this->dispatch('open-modal', id: 'class-projection-quota-modal');
    }

    /**
     * Close the Kuota per Program Studi modal cleanly.
     */
    public function closeQuotaModal(): void
    {
        $this->dispatch('close-modal', id: 'class-projection-quota-modal');
    }

    /**
     * Open the Ringkasan Proyeksi Kelas modal respecting active filters.
     */
    public function openSummaryModal(): void
    {
        unset($this->summaryModalData);
        $this->dispatch('open-modal', id: 'class-projection-summary-modal');
    }

    /**
     * Close the Ringkasan Proyeksi Kelas modal cleanly.
     */
    public function closeSummaryModal(): void
    {
        $this->dispatch('close-modal', id: 'class-projection-summary-modal');
    }

    /**
     * Trigger Filament success toast after Alpine copies summary plain text.
     */
    public function notifySummaryCopied(): void
    {
        Notification::make()
            ->success()
            ->title(__('class_projection.notifications.summary_copied'))
            ->send();
    }

    /**
     * Open the confirmation modal before starting the 1-step class projection refresh.
     */
    public function openRefreshConfirmModal(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('open-modal', id: 'class-projection-refresh-confirm-modal');
    }

    /**
     * Close the refresh confirmation modal with zero computation or database writes.
     */
    public function closeRefreshConfirmModal(): void
    {
        $this->dispatch('close-modal', id: 'class-projection-refresh-confirm-modal');
    }

    /**
     * Confirm data refresh, close confirmation modal, and immediately start the 1-step sequence.
     */
    public function confirmAndStartRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('close-modal', id: 'class-projection-refresh-confirm-modal');
        $this->startRefresh();
    }

    /**
     * Start the 1-step refresh workflow inside the Perbarui Data Proyeksi Kelas modal.
     */
    public function startRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $user = Auth::user();
        $initiator = $user instanceof User ? (string) $user->name : __('class_projection.system_user');

        $this->isRefreshing = true;
        $this->refreshCompleted = false;
        $this->refreshProgress = 0;
        $this->refreshTotalSeconds = 0;
        $this->refreshStepStatus = 'running';
        $this->refreshStepDuration = __('class_projection.refresh_modal.step_running');
        $this->refreshInitiatorName = $initiator;
        $this->refreshContext = [
            'started_at_ms' => (int) round(microtime(true) * 1000),
            'computed_by' => $user instanceof User ? (int) $user->getKey() : null,
            'computed_by_name' => $initiator,
        ];

        $this->dispatch('open-modal', id: 'class-projection-refresh-modal');
        $this->js('setTimeout(() => $wire.runRefreshStep(), 80)');
    }

    /**
     * Execute the 1-step projection computation (0% -> 100%), persist snapshot, and refresh table & KPIs.
     */
    public function runRefreshStep(): void
    {
        if (! $this->isRefreshing) {
            return;
        }

        $filters = $this->resolvedFilters();
        $periodId = (int) ($filters['academic_period_id'] ?? 0);
        $curriculumYear = (string) ($filters['curriculum_year'] ?? '2026');

        $userId = is_numeric($this->refreshContext['computed_by'] ?? null)
            ? (int) $this->refreshContext['computed_by']
            : null;
        $userName = filled($this->refreshContext['computed_by_name'] ?? null)
            ? (string) $this->refreshContext['computed_by_name']
            : null;

        $stepStartMs = (int) round(microtime(true) * 1000);
        app(ClassProjectionService::class)->computeAndStoreSnapshot(
            academicPeriodId: $periodId,
            curriculumYear: $curriculumYear,
            userId: $userId,
            userName: $userName,
        );
        $stepMs = max(1, (int) round(microtime(true) * 1000) - $stepStartMs);

        $startedMs = (int) ($this->refreshContext['started_at_ms'] ?? $stepStartMs);
        $elapsedMs = max(1, (int) round(microtime(true) * 1000) - $startedMs);

        $this->refreshStepStatus = 'done';
        $this->refreshStepDuration = $stepMs < 1000
            ? __('class_projection.refresh_modal.duration_under_one')
            : __('class_projection.refresh_modal.duration_seconds', ['seconds' => (int) max(1, round($stepMs / 1000))]);
        $this->refreshProgress = 100;
        $this->refreshTotalSeconds = (int) max(1, round($elapsedMs / 1000));
        $this->isRefreshing = false;
        $this->refreshCompleted = true;
        $this->refreshContext = [];

        $this->refreshTableAndStats();

        Notification::make()
            ->success()
            ->title(__('class_projection.notifications.refreshed'))
            ->send();
    }

    /**
     * Close the Perbarui Data Proyeksi Kelas modal cleanly.
     */
    public function closeRefreshModal(): void
    {
        $this->dispatch('close-modal', id: 'class-projection-refresh-modal');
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
        $periodId = (int) ($filters['academic_period_id'] ?? 0);
        $params = array_filter([
            'period_id' => $periodId > 0 ? $periodId : null,
            'study_program_id' => $filters['study_program_id'] ?? null,
            'curriculum_year' => $filters['curriculum_year'] ?? null,
            'cohort_year' => $filters['cohort_year'] ?? null,
            'learning_system_id' => $filters['learning_system_id'] ?? null,
            'status' => $filters['status'] ?? null,
        ], static fn (mixed $v): bool => filled($v));

        $this->redirect(static::getUrl($params, panel: 'academic'), navigate: false);
    }

    /**
     * Page banner + 7 student readiness KPIs + 5-col prodi readiness payload.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function pageViewData(): array
    {
        return app(ClassProjectionService::class)->buildPageViewData($this->resolvedFilters());
    }

    /**
     * Ringkasan Proyeksi Kelas modal payload respecting active filters.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryModalData(): array
    {
        return app(ClassProjectionService::class)->buildSummaryModalData($this->resolvedFilters());
    }

    /**
     * View-ready single refresh step status & duration descriptor.
     *
     * @return list<array{index: int, number: int, label: string, status: string, duration_label: string}>
     */
    #[Computed]
    public function refreshStepsView(): array
    {
        $steps = ClassProjectionService::refreshSteps();
        $label = $steps[0] ?? __('class_projection.refresh_modal.steps.0');
        $durationLabel = match ($this->refreshStepStatus) {
            'done' => $this->refreshStepDuration !== '' ? $this->refreshStepDuration : __('class_projection.refresh_modal.duration_under_one'),
            'running' => __('class_projection.refresh_modal.step_running'),
            default => __('class_projection.refresh_modal.step_pending'),
        };

        return [
            [
                'index' => 0,
                'number' => 1,
                'label' => $label,
                'status' => $this->refreshStepStatus,
                'duration_label' => $durationLabel,
            ],
        ];
    }

    /**
     * New-tab Cetak Laporan URL carrying all active filter query params.
     */
    #[Computed]
    public function printReportUrl(): string
    {
        $params = app(ClassProjectionService::class)->buildFilterQueryParams($this->resolvedFilters());

        return route('academic.monitoring.class-projection.print-report', $params);
    }

    /**
     * View-ready Kuota per Program Studi modal payload for the selected course row.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function selectedQuotaModalData(): array
    {
        if ($this->selectedQuotaItemId === null || $this->selectedQuotaItemId <= 0) {
            return ['found' => false];
        }

        return app(ClassProjectionService::class)->buildCourseQuotaModalData($this->selectedQuotaItemId);
    }

    /**
     * Verified panel: 'academic' shortcut URLs for Setting Program Studi, Setting Dosen PA, and Kelas Kuliah.
     *
     * @return array{study_program_setting: ?string, advisor_setting: ?string, lecture_classes: ?string}
     */
    #[Computed]
    public function shortcutUrls(): array
    {
        $periodId = (int) ($this->resolvedFilters()['academic_period_id'] ?? 0);

        return app(ClassProjectionService::class)->buildShortcutUrls($periodId);
    }

    /**
     * Reset computed payloads and native Filament 5 Table on filter or refresh updates.
     */
    private function refreshTableAndStats(): void
    {
        unset($this->pageViewData, $this->summaryModalData, $this->printReportUrl, $this->shortcutUrls, $this->selectedQuotaModalData);
        $this->resetTable();
    }

    /**
     * Normalize reactive filter form state.
     *
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        return [
            'academic_period_id' => is_numeric($this->data['academic_period_id'] ?? null)
                ? (int) $this->data['academic_period_id']
                : 0,
            'study_program_id' => is_numeric($this->data['study_program_id'] ?? null)
                ? (int) $this->data['study_program_id']
                : null,
            'curriculum_year' => filled($this->data['curriculum_year'] ?? null)
                ? trim((string) $this->data['curriculum_year'])
                : '2026',
            'cohort_year' => filled($this->data['cohort_year'] ?? null)
                ? trim((string) $this->data['cohort_year'])
                : null,
            'learning_system_id' => is_numeric($this->data['learning_system_id'] ?? null)
                ? (int) $this->data['learning_system_id']
                : null,
            'status' => filled($this->data['status'] ?? null)
                ? (string) $this->data['status']
                : null,
        ];
    }
}
