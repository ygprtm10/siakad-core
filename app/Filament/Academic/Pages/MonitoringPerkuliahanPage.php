<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureMonitoringService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * SIM Akademik (/academic) Monitoring > Perkuliahan (slug: monitoring-perkuliahan).
 *
 * Native Filament 5 monitoring dashboard with dynamic 2x2 reactive filters,
 * neutral/semantic KPI banner, Ringkasan modal + A4 portrait print, 1-step
 * Perbarui Data persistent snapshot refresh modal, A4 landscape Cetak Laporan
 * (Sections 1-3 + Appendix A1-A4), URL-synced 5 horizontal tabs, native Filament 5
 * HasTable + ColumnGroup, and full-width Detail modals on Tabs 1, 2, and 4.
 *
 * @property-read Schema $form
 */
class MonitoringPerkuliahanPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public const TAB_PERKULIAHAN = LectureMonitoringService::TAB_PERKULIAHAN;

    public const TAB_PENILAIAN = LectureMonitoringService::TAB_PENILAIAN;

    public const TAB_PERTEMUAN_KELAS = LectureMonitoringService::TAB_PERTEMUAN_KELAS;

    public const TAB_KEAKTIFAN_DOSEN = LectureMonitoringService::TAB_KEAKTIFAN_DOSEN;

    public const TAB_KUESIONER_DOSEN = LectureMonitoringService::TAB_KUESIONER_DOSEN;

    // Backward-compatible tab constant aliases
    public const TAB_LECTURES = self::TAB_PERKULIAHAN;

    public const TAB_GRADING = self::TAB_PENILAIAN;

    public const TAB_MEETINGS = self::TAB_PERTEMUAN_KELAS;

    public const TAB_LECTURERS = self::TAB_KEAKTIFAN_DOSEN;

    public const TAB_QUESTIONNAIRES = self::TAB_KUESIONER_DOSEN;

    protected static ?string $slug = 'monitoring-perkuliahan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.academic.pages.monitoring-perkuliahan';

    /**
     * Live top filter form state (period_id, unit_key, curriculum_year, lecture_system_id, search).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Active monitoring tab synced with ?tab= URL query string.
     */
    #[Url(as: 'tab')]
    public string $activeTab = self::TAB_PERKULIAHAN;

    // Selected record IDs for the 3 active Detail modals
    public ?int $selectedLectureProdiId = null;

    public ?int $selectedGradingProdiId = null;

    public ?int $selectedLecturerId = null;

    // 1-step Perbarui Data Perkuliahan modal reactive state
    public bool $isRefreshing = false;

    public bool $refreshCompleted = false;

    public int $refreshProgress = 0;

    public string $refreshDurationLabel = '';

    public string $refreshInitiatorName = '';

    /**
     * @var array<int, string>
     */
    public array $refreshStepStatuses = [];

    /**
     * @var array<int, string>
     */
    public array $refreshStepDurations = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.monitoring');
    }

    public static function getNavigationLabel(): string
    {
        return __('lecture_monitoring.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('lecture_monitoring.title');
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
     * Initialize top reactive filters and normalize optional ?tab= query parameter.
     */
    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $monitoringService = app(LectureMonitoringService::class);

        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();
        $yearOptions = $classService->getCurriculumYearOptions();
        $systemOptions = $classService->getLectureSystemOptions();

        $queryPeriod = request()->query('period_id') ?? request()->query('academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $classService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit') ?? request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $classService->resolveDefaultProdiFilterKey();

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && $queryYear !== '' && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : null;

        $querySystem = request()->query('study_system') ?? request()->query('lecture_system_id');
        $lectureSystemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        $querySearch = request()->query('search');
        $search = is_string($querySearch) ? trim($querySearch) : '';

        $this->form->fill([
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
            'search' => $search,
        ]);

        $rawTab = request()->query('tab', $this->activeTab);
        $this->activeTab = $monitoringService->normalizeTab(is_string($rawTab) ? $rawTab : $this->activeTab);
        $this->initializeRefreshState();
    }

    /**
     * Dynamic 2x2 top filter card adapting cleanly per active tab (zero raw HTML inputs).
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
                        Select::make('period_id')
                            ->label(__('lecture_monitoring.filters.academic_period'))
                            ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshViewAndTable()),

                        Select::make('unit_key')
                            ->label(__('lecture_monitoring.filters.work_unit'))
                            ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshViewAndTable()),

                        Select::make('curriculum_year')
                            ->label(__('lecture_monitoring.filters.curriculum'))
                            ->options(static fn (): array => app(LectureClassService::class)->getCurriculumYearOptions())
                            ->placeholder(__('lecture_monitoring.filters.all_curricula'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->visible(fn (): bool => $this->isCurriculumFilterTab())
                            ->afterStateUpdated(fn () => $this->refreshViewAndTable()),

                        Select::make('lecture_system_id')
                            ->label(__('lecture_monitoring.filters.lecture_system'))
                            ->options(static fn (): array => app(LectureClassService::class)->getLectureSystemOptions())
                            ->placeholder(__('lecture_monitoring.filters.all_lecture_systems'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->visible(fn (): bool => $this->isCurriculumFilterTab())
                            ->afterStateUpdated(fn () => $this->refreshViewAndTable()),

                        TextInput::make('search')
                            ->label(__('lecture_monitoring.filters.search'))
                            ->placeholder(__('lecture_monitoring.filters.search_placeholder'))
                            ->prefixIcon(Heroicon::OutlinedMagnifyingGlass)
                            ->live(debounce: 350)
                            ->columnSpan(['default' => 1, 'md' => 2])
                            ->visible(fn (): bool => $this->isSearchFilterTab())
                            ->afterStateUpdated(fn () => $this->refreshViewAndTable()),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Table dynamically configured for each of the 5 monitoring tabs.
     */
    public function table(Table $table): Table
    {
        return match ($this->normalizedActiveTab()) {
            self::TAB_PENILAIAN => $this->configurePenilaianTable($table),
            self::TAB_PERTEMUAN_KELAS => $this->configurePertemuanKelasTable($table),
            self::TAB_KEAKTIFAN_DOSEN => $this->configureKeaktifanDosenTable($table),
            self::TAB_KUESIONER_DOSEN => $this->configureKuesionerDosenTable($table),
            default => $this->configurePerkuliahanTable($table),
        };
    }

    /**
     * Switch between the 5 horizontal monitoring tabs and rebuild the native Filament Table cleanly.
     */
    public function switchTab(string $tab): void
    {
        $normalized = app(LectureMonitoringService::class)->normalizeTab($tab);

        if ($normalized === $this->activeTab) {
            return;
        }

        $this->activeTab = $normalized;
        $this->syncTableAfterTabChange();
    }

    /**
     * Ensure direct URL/Livewire property updates to $activeTab also rebuild the table.
     */
    public function updatedActiveTab(): void
    {
        $this->activeTab = app(LectureMonitoringService::class)->normalizeTab($this->activeTab);
        $this->syncTableAfterTabChange();
    }

    /**
     * Open Ringkasan Perkuliahan modal respecting active filters.
     */
    public function openSummaryModal(): void
    {
        unset($this->summaryModalData);
        $this->dispatch('open-modal', id: 'lecture-monitoring-summary-modal');
    }

    /**
     * Close Ringkasan Perkuliahan modal cleanly.
     */
    public function closeSummaryModal(): void
    {
        $this->dispatch('close-modal', id: 'lecture-monitoring-summary-modal');
    }

    /**
     * Show Filament success toast after Alpine copies plain-text summary to clipboard.
     */
    public function notifySummaryCopied(): void
    {
        Notification::make()
            ->success()
            ->title(__('lecture_monitoring.notifications.summary_copied'))
            ->send();
    }

    /**
     * Open the confirmation modal before starting the 1-step lecture monitoring refresh.
     */
    public function openRefreshConfirmModal(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('open-modal', id: 'lecture-monitoring-refresh-confirm-modal');
    }

    /**
     * Close the refresh confirmation modal with zero computation or database writes.
     */
    public function closeRefreshConfirmModal(): void
    {
        $this->dispatch('close-modal', id: 'lecture-monitoring-refresh-confirm-modal');
    }

    /**
     * Confirm data refresh, close confirmation modal, and immediately start the 1-step sequence.
     */
    public function confirmAndStartRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $this->dispatch('close-modal', id: 'lecture-monitoring-refresh-confirm-modal');
        $this->startRefresh();
    }

    /**
     * Start the 1-step Perbarui Data Perkuliahan snapshot refresh workflow.
     */
    public function startRefresh(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $user = Auth::user();
        $initiator = $user instanceof User ? (string) $user->name : __('lecture_monitoring.system_user');

        $this->initializeRefreshState();
        $this->refreshStepStatuses[0] = 'running';
        $this->isRefreshing = true;
        $this->refreshCompleted = false;
        $this->refreshProgress = 0;
        $this->refreshDurationLabel = '';
        $this->refreshInitiatorName = $initiator;

        $this->dispatch('open-modal', id: 'lecture-monitoring-refresh-modal');
        $this->js('setTimeout(() => $wire.runRefreshStep(), 80)');
    }

    /**
     * Execute the single refresh step (0% -> 100%), persist snapshot tables, and refresh UI.
     */
    public function runRefreshStep(): void
    {
        if (! $this->isRefreshing) {
            return;
        }

        $filters = $this->resolvedFilters();
        $periodId = (int) ($filters['period_id'] ?? 0);

        if ($periodId <= 0) {
            $this->isRefreshing = false;

            return;
        }

        $user = Auth::user();
        $snapshot = app(LectureMonitoringService::class)->computeAndStoreSnapshot(
            academicPeriodId: $periodId,
            userId: $user instanceof User ? (int) $user->getKey() : null,
            userName: $this->refreshInitiatorName !== '' ? $this->refreshInitiatorName : null,
        );

        $durationMs = (int) ($snapshot->duration_ms ?? 0);
        $durationLabel = $durationMs < 1000
            ? __('lecture_monitoring.refresh_modal.duration_under_one')
            : __('lecture_monitoring.refresh_modal.duration_seconds', ['seconds' => (int) max(1, round($durationMs / 1000))]);

        $this->refreshStepStatuses[0] = 'done';
        $this->refreshStepDurations[0] = $durationLabel;
        $this->refreshDurationLabel = $durationLabel;
        $this->refreshProgress = 100;
        $this->isRefreshing = false;
        $this->refreshCompleted = true;

        $this->refreshViewAndTable();

        Notification::make()
            ->success()
            ->title(__('lecture_monitoring.notifications.refreshed'))
            ->send();
    }

    /**
     * Close Perbarui Data Perkuliahan modal cleanly.
     */
    public function closeRefreshModal(): void
    {
        $this->dispatch('close-modal', id: 'lecture-monitoring-refresh-modal');
    }

    /**
     * Perform a full page reload preserving active filters and tab without recomputing snapshots.
     */
    public function reloadMonitoringPage(): void
    {
        if ($this->isRefreshing) {
            return;
        }

        $filters = $this->resolvedFilters();
        $params = array_filter([
            'period_id' => $filters['period_id'],
            'unit_key' => $filters['unit_key'],
            'curriculum_year' => $filters['curriculum_year'],
            'lecture_system_id' => $filters['lecture_system_id'],
            'search' => $filters['search'] !== '' ? $filters['search'] : null,
            'tab' => $this->normalizedActiveTab(),
        ], static fn (mixed $v): bool => filled($v));

        $this->redirect(static::getUrl($params, panel: 'academic'), navigate: false);
    }

    /**
     * Open Tab 1 Detail Perkuliahan modal for the selected study program.
     */
    public function openLectureDetail(int $studyProgramId): void
    {
        if ($studyProgramId <= 0) {
            return;
        }

        $this->selectedLectureProdiId = $studyProgramId;
        unset($this->lectureDetailPayload);
        $this->dispatch('open-modal', id: 'lecture-monitoring-lecture-detail-modal');
    }

    /**
     * Close Tab 1 Detail Perkuliahan modal.
     */
    public function closeLectureDetailModal(): void
    {
        $this->dispatch('close-modal', id: 'lecture-monitoring-lecture-detail-modal');
    }

    /**
     * Open Tab 2 Detail Penilaian modal for the selected study program.
     */
    public function openGradingDetail(int $studyProgramId): void
    {
        if ($studyProgramId <= 0) {
            return;
        }

        $this->selectedGradingProdiId = $studyProgramId;
        unset($this->gradingDetailPayload);
        $this->dispatch('open-modal', id: 'lecture-monitoring-grading-detail-modal');
    }

    /**
     * Close Tab 2 Detail Penilaian modal.
     */
    public function closeGradingDetailModal(): void
    {
        $this->dispatch('close-modal', id: 'lecture-monitoring-grading-detail-modal');
    }

    /**
     * Open Tab 4 Detail Keaktifan Dosen modal for the selected lecturer.
     */
    public function openLecturerDetail(int $lecturerId): void
    {
        if ($lecturerId <= 0) {
            return;
        }

        $this->selectedLecturerId = $lecturerId;
        unset($this->lecturerDetailPayload);
        $this->dispatch('open-modal', id: 'lecture-monitoring-lecturer-detail-modal');
    }

    /**
     * Close Tab 4 Detail Keaktifan Dosen modal.
     */
    public function closeLecturerDetailModal(): void
    {
        $this->dispatch('close-modal', id: 'lecture-monitoring-lecturer-detail-modal');
    }

    /**
     * Banner metadata computed from active tab and reactive filters (zero @php in Blade).
     *
     * @return array{period_name: string, unit_label: string, status_text: string, data_timestamp: string, subtitle: string}
     */
    #[Computed]
    public function bannerMeta(): array
    {
        return app(LectureMonitoringService::class)->resolveBannerMeta(
            $this->normalizedActiveTab(),
            $this->resolvedFilters(),
        );
    }

    /**
     * Dynamic KPI cards tailored for the active monitoring tab (3 or 4 cards).
     *
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    #[Computed]
    public function summaryKpis(): array
    {
        return app(LectureMonitoringService::class)->getTabSummaryKpis(
            $this->normalizedActiveTab(),
            $this->resolvedFilters(),
        );
    }

    /**
     * Top University / active unit summary row for Tabs 1 & 2 (null for Tabs 3-5).
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function institutionSummaryRow(): ?array
    {
        return app(LectureMonitoringService::class)->getInstitutionSummaryRow(
            $this->normalizedActiveTab(),
            $this->resolvedFilters(),
        );
    }

    /**
     * Indicator whether Tab 5 (Kuesioner Dosen) currently has zero populated rows.
     */
    #[Computed]
    public function isQuestionnaireTabEmpty(): bool
    {
        if ($this->normalizedActiveTab() !== self::TAB_KUESIONER_DOSEN) {
            return false;
        }

        return app(LectureMonitoringService::class)->buildQuestionnaireRows($this->resolvedFilters()) === [];
    }

    /**
     * Banner Cetak Laporan URL forwarding active period_id, unit_key, curriculum_year, and study_system.
     */
    #[Computed]
    public function printReportUrl(): string
    {
        $filters = $this->resolvedFilters();
        $params = array_filter([
            'period_id' => $filters['period_id'],
            'unit_key' => $filters['unit_key'],
            'curriculum_year' => $filters['curriculum_year'],
            'study_system' => $filters['lecture_system_id'],
        ], static fn (mixed $v): bool => filled($v));

        return route('academic.monitoring.lecture.print-report', $params);
    }

    /**
     * Ringkasan Perkuliahan modal view payload respecting active filters.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryModalData(): array
    {
        return app(LectureMonitoringService::class)->buildSummaryModalData($this->resolvedFilters());
    }

    /**
     * View-ready checklist for the 1-step Perbarui Data Perkuliahan modal.
     *
     * @return list<array{index: int, label: string, status: string, duration_label: string}>
     */
    #[Computed]
    public function refreshStepsView(): array
    {
        $items = [];
        foreach (LectureMonitoringService::refreshSteps() as $idx => $label) {
            $status = $this->refreshStepStatuses[$idx] ?? 'pending';
            $durationLabel = match ($status) {
                'done' => (string) ($this->refreshStepDurations[$idx] ?? __('lecture_monitoring.refresh_modal.duration_under_one')),
                'running' => __('lecture_monitoring.refresh_modal.step_running'),
                default => __('lecture_monitoring.refresh_modal.step_pending'),
            };

            $items[] = [
                'index' => $idx,
                'label' => $label,
                'status' => $status,
                'duration_label' => $durationLabel,
            ];
        }

        return $items;
    }

    /**
     * Tab 1 Detail Perkuliahan modal payload.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function lectureDetailPayload(): array
    {
        if ($this->selectedLectureProdiId === null || $this->selectedLectureProdiId <= 0) {
            return ['found' => false];
        }

        return app(LectureMonitoringService::class)->buildLectureDetailPayload(
            $this->selectedLectureProdiId,
            $this->resolvedFilters(),
        );
    }

    /**
     * Tab 2 Detail Penilaian modal payload.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function gradingDetailPayload(): array
    {
        if ($this->selectedGradingProdiId === null || $this->selectedGradingProdiId <= 0) {
            return ['found' => false];
        }

        return app(LectureMonitoringService::class)->buildGradingDetailPayload(
            $this->selectedGradingProdiId,
            $this->resolvedFilters(),
        );
    }

    /**
     * Tab 4 Detail Keaktifan Dosen modal payload.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function lecturerDetailPayload(): array
    {
        if ($this->selectedLecturerId === null || $this->selectedLecturerId <= 0) {
            return ['found' => false];
        }

        return app(LectureMonitoringService::class)->buildLecturerDetailPayload(
            $this->selectedLecturerId,
            $this->resolvedFilters(),
        );
    }

    /**
     * Ordered metadata for the 5 horizontal monitoring tabs rendered in Blade.
     *
     * @return list<array{key: string, label: string, icon: string, active: bool}>
     */
    #[Computed]
    public function tabItems(): array
    {
        $active = $this->normalizedActiveTab();

        return [
            [
                'key' => self::TAB_PERKULIAHAN,
                'label' => __('lecture_monitoring.tabs.perkuliahan'),
                'icon' => 'heroicon-o-calendar',
                'active' => $active === self::TAB_PERKULIAHAN,
            ],
            [
                'key' => self::TAB_PENILAIAN,
                'label' => __('lecture_monitoring.tabs.penilaian'),
                'icon' => 'heroicon-o-clipboard-document-check',
                'active' => $active === self::TAB_PENILAIAN,
            ],
            [
                'key' => self::TAB_PERTEMUAN_KELAS,
                'label' => __('lecture_monitoring.tabs.pertemuankelas'),
                'icon' => 'heroicon-o-calendar-days',
                'active' => $active === self::TAB_PERTEMUAN_KELAS,
            ],
            [
                'key' => self::TAB_KEAKTIFAN_DOSEN,
                'label' => __('lecture_monitoring.tabs.keaktifandosen'),
                'icon' => 'heroicon-o-user',
                'active' => $active === self::TAB_KEAKTIFAN_DOSEN,
            ],
            [
                'key' => self::TAB_KUESIONER_DOSEN,
                'label' => __('lecture_monitoring.tabs.kuesionerdosen'),
                'icon' => 'heroicon-o-chat-bubble-left-right',
                'active' => $active === self::TAB_KUESIONER_DOSEN,
            ],
        ];
    }

    /**
     * Configure Tab 1 (Perkuliahan): Faculty-grouped collapsible Table with ColumnGroup headers & active Detail modal.
     */
    private function configurePerkuliahanTable(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(LectureMonitoringService::class)->buildProdiTableQuery($this->resolvedFilters()))
            ->defaultGroup($this->buildFacultyGroup())
            ->groupingSettingsHidden()
            ->paginated(false)
            ->emptyStateHeading(__('lecture_monitoring.table.empty_heading'))
            ->emptyStateDescription(__('lecture_monitoring.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedCalendar)
            ->columns([
                TextColumn::make('name')
                    ->label(__('lecture_monitoring.columns.unit_prodi'))
                    ->state(static fn (StudyProgram $record): string => (string) $record->formatted_name)
                    ->weight('semibold')
                    ->wrap(),

                TextColumn::make('readiness_score')
                    ->label(__('lecture_monitoring.columns.readiness_score'))
                    ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['score_display'])
                    ->badge()
                    ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['score_color'])
                    ->alignCenter(),

                ColumnGroup::make(__('lecture_monitoring.columns.groups.class'), [
                    TextColumn::make('class_count')
                        ->label(__('lecture_monitoring.columns.perkuliahan.class_count'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['class_count'])
                        ->alignCenter(),
                ])->alignCenter(),

                ColumnGroup::make(__('lecture_monitoring.columns.groups.sessions'), [
                    TextColumn::make('scheduled_sessions')
                        ->label(__('lecture_monitoring.columns.perkuliahan.scheduled'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['scheduled_sessions'])
                        ->alignCenter(),

                    TextColumn::make('completed_sessions')
                        ->label(__('lecture_monitoring.columns.perkuliahan.completed'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['completed_sessions'])
                        ->alignCenter(),

                    TextColumn::make('manual_completed_sessions')
                        ->label(__('lecture_monitoring.columns.perkuliahan.manual_by_lecturer'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['manual_completed_sessions'])
                        ->alignCenter(),

                    TextColumn::make('edlink_completed_sessions')
                        ->label(__('lecture_monitoring.columns.perkuliahan.completed_via_edlink'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['edlink_completed_sessions'])
                        ->alignCenter(),
                ])->alignCenter(),

                ColumnGroup::make(__('lecture_monitoring.columns.groups.attendance'), [
                    TextColumn::make('attendance_recorded_pct')
                        ->label(__('lecture_monitoring.columns.perkuliahan.attendance_recorded'))
                        ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['attendance_recorded_label'])
                        ->badge()
                        ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['attendance_recorded_color'])
                        ->alignCenter(),

                    TextColumn::make('attendance_on_time_pct')
                        ->label(__('lecture_monitoring.columns.perkuliahan.attendance_on_time'))
                        ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['attendance_on_time_label'])
                        ->badge()
                        ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PERKULIAHAN, $record)['attendance_on_time_color'])
                        ->alignCenter(),
                ])->alignCenter(),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label(__('lecture_monitoring.actions.detail'))
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->button()
                    ->hiddenLabel()
                    ->color('info')
                    ->size('sm')
                    ->tooltip(__('lecture_monitoring.actions.detail_tooltip'))
                    ->action(fn (StudyProgram $record) => $this->openLectureDetail((int) $record->getKey())),
            ])
            ->recordActionsColumnLabel(__('lecture_monitoring.columns.actions'));
    }

    /**
     * Configure Tab 2 (Penilaian): Faculty-grouped collapsible Table with ColumnGroup headers & active Detail modal.
     */
    private function configurePenilaianTable(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(LectureMonitoringService::class)->buildProdiTableQuery($this->resolvedFilters()))
            ->defaultGroup($this->buildFacultyGroup())
            ->groupingSettingsHidden()
            ->paginated(false)
            ->emptyStateHeading(__('lecture_monitoring.table.empty_heading'))
            ->emptyStateDescription(__('lecture_monitoring.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->columns([
                TextColumn::make('name')
                    ->label(__('lecture_monitoring.columns.unit_prodi'))
                    ->state(static fn (StudyProgram $record): string => (string) $record->formatted_name)
                    ->weight('semibold')
                    ->wrap(),

                TextColumn::make('grading_score')
                    ->label(__('lecture_monitoring.columns.grading_score'))
                    ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['score_display'])
                    ->badge()
                    ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['score_color'])
                    ->alignCenter(),

                ColumnGroup::make(__('lecture_monitoring.columns.groups.class'), [
                    TextColumn::make('class_count')
                        ->label(__('lecture_monitoring.columns.penilaian.class_count'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['class_count'])
                        ->alignCenter(),

                    TextColumn::make('locked_pct')
                        ->label(__('lecture_monitoring.columns.penilaian.locked_pct'))
                        ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['locked_pct_label'])
                        ->badge()
                        ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['locked_pct_color'])
                        ->alignCenter(),
                ])->alignCenter(),

                ColumnGroup::make(__('lecture_monitoring.columns.groups.krs_grades'), [
                    TextColumn::make('total_krs')
                        ->label(__('lecture_monitoring.columns.penilaian.krs_count'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['total_krs'])
                        ->alignCenter(),

                    TextColumn::make('graded_krs_pct')
                        ->label(__('lecture_monitoring.columns.penilaian.graded_pct'))
                        ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['graded_krs_pct_label'])
                        ->badge()
                        ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['graded_krs_pct_color'])
                        ->alignCenter(),

                    TextColumn::make('ungraded_krs')
                        ->label(__('lecture_monitoring.columns.penilaian.ungraded_count'))
                        ->state(fn (StudyProgram $record): int => (int) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['ungraded_krs'])
                        ->color(fn (StudyProgram $record): ?string => (int) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['ungraded_krs'] > 0 ? 'danger' : null)
                        ->weight(fn (StudyProgram $record): ?string => (int) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['ungraded_krs'] > 0 ? 'semibold' : null)
                        ->alignCenter(),
                ])->alignCenter(),

                ColumnGroup::make(__('lecture_monitoring.columns.groups.process_quality'), [
                    TextColumn::make('edited_after_lock_pct')
                        ->label(__('lecture_monitoring.columns.penilaian.edited_after_lock_pct'))
                        ->headerTooltip(__('lecture_monitoring.columns.penilaian.edited_after_lock_tooltip'))
                        ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['edited_after_lock_label'])
                        ->badge()
                        ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['edited_after_lock_color'])
                        ->alignCenter(),

                    TextColumn::make('on_time_pct')
                        ->label(__('lecture_monitoring.columns.penilaian.on_time_pct'))
                        ->headerTooltip(__('lecture_monitoring.columns.penilaian.on_time_tooltip'))
                        ->state(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['on_time_label'])
                        ->badge()
                        ->color(fn (StudyProgram $record): string => (string) $this->prodiMetrics(self::TAB_PENILAIAN, $record)['on_time_color'])
                        ->alignCenter(),
                ])->alignCenter(),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label(__('lecture_monitoring.actions.detail'))
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->button()
                    ->hiddenLabel()
                    ->color('info')
                    ->size('sm')
                    ->tooltip(__('lecture_monitoring.actions.detail_tooltip'))
                    ->action(fn (StudyProgram $record) => $this->openGradingDetail((int) $record->getKey())),
            ])
            ->recordActionsColumnLabel(__('lecture_monitoring.columns.actions'));
    }

    /**
     * Configure Tab 3 (Pertemuan per Kelas): Paginated (10/page) & sortable LectureClass Table.
     */
    private function configurePertemuanKelasTable(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(LectureMonitoringService::class)->buildClassMeetingTableQuery($this->resolvedFilters()))
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(__('lecture_monitoring.table.empty_heading'))
            ->emptyStateDescription(__('lecture_monitoring.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->columns([
                TextColumn::make('course_sort_name')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.course'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['course_name'])
                    ->description(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['course_meta'])
                    ->weight('semibold')
                    ->wrap()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('course_sort_name', $direction)
                        ->orderBy('lecture_classes.name', 'asc')),

                TextColumn::make('prodi_sort_name')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.study_program'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['study_program_name'])
                    ->wrap()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('prodi_sort_name', $direction)
                        ->orderBy('course_sort_name', 'asc')),

                TextColumn::make('lecturers_summary')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.lecturer'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['lecturers_label'])
                    ->wrap(),

                TextColumn::make('completed_sessions_sort')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.meetings'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['meetings_display'])
                    ->description(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['meetings_plan_sub'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('completed_sessions_sort', $direction)
                        ->orderBy('course_sort_name', 'asc')),

                TextColumn::make('achievement_pct_sort')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.achievement_pct'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['achievement_label'])
                    ->badge()
                    ->color(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['achievement_color'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('achievement_pct_sort', $direction)
                        ->orderBy('course_sort_name', 'asc')),

                TextColumn::make('closed_by_lecturer_pct_sort')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.closed_by_lecturer_pct'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['closed_by_lecturer_label'])
                    ->badge(fn (LectureClass $record): bool => $this->classMeetingMetrics($record)['closed_by_lecturer_pct'] !== null)
                    ->color(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['closed_by_lecturer_color'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('closed_by_lecturer_pct_sort', $direction)
                        ->orderBy('course_sort_name', 'asc')),

                TextColumn::make('on_time_pct_sort')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.on_time_pct'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['on_time_label'])
                    ->badge(fn (LectureClass $record): bool => $this->classMeetingMetrics($record)['on_time_pct'] !== null)
                    ->color(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['on_time_color'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('on_time_pct_sort', $direction)
                        ->orderBy('course_sort_name', 'asc')),

                TextColumn::make('attendance_pct_sort')
                    ->label(__('lecture_monitoring.columns.pertemuankelas.attendance_pct'))
                    ->state(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['attendance_label'])
                    ->description(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['participants_sub'])
                    ->badge(fn (LectureClass $record): bool => $this->classMeetingMetrics($record)['attendance_pct'] !== null)
                    ->color(fn (LectureClass $record): string => (string) $this->classMeetingMetrics($record)['attendance_color'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('attendance_pct_sort', $direction)
                        ->orderBy('course_sort_name', 'asc')),
            ])
            ->recordActions([]);
    }

    /**
     * Configure Tab 4 (Keaktifan Dosen): Paginated (10/page) & sortable Employee Table with active Detail modal.
     */
    private function configureKeaktifanDosenTable(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(LectureMonitoringService::class)->buildLecturerActivityTableQuery($this->resolvedFilters()))
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(__('lecture_monitoring.table.empty_heading'))
            ->emptyStateDescription(__('lecture_monitoring.table.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedUser)
            ->columns([
                TextColumn::make('full_name')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.lecturer_name'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['lecturer_name'])
                    ->description(fn (Employee $record): ?string => filled($this->lecturerActivityMetrics($record)['lecturer_identifier'])
                        ? (string) $this->lecturerActivityMetrics($record)['lecturer_identifier']
                        : null)
                    ->weight('semibold')
                    ->wrap()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('academic_lecturers.full_name', $direction)),

                TextColumn::make('unit_sort_name')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.unit_prodi'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['unit_label'])
                    ->wrap()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('unit_sort_name', $direction)
                        ->orderBy('academic_lecturers.full_name', 'asc')),

                TextColumn::make('taught_class_count_sort')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.class_count'))
                    ->state(fn (Employee $record): int => (int) $this->lecturerActivityMetrics($record)['class_count'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('taught_class_count_sort', $direction)
                        ->orderBy('academic_lecturers.full_name', 'asc')),

                TextColumn::make('completed_sessions_sort')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.sessions_done_total'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['sessions_display'])
                    ->alignCenter()
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query
                        ->reorder()
                        ->orderBy('completed_sessions_sort', $direction)
                        ->orderBy('academic_lecturers.full_name', 'asc')),

                TextColumn::make('manual_pct')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.manual_pct'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['manual_pct_label'])
                    ->badge()
                    ->color(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['manual_pct_color'])
                    ->alignCenter(),

                TextColumn::make('attendance_pct')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.attendance_pct'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['attendance_pct_label'])
                    ->badge()
                    ->color(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['attendance_pct_color'])
                    ->alignCenter(),

                TextColumn::make('edlink')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.edlink'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['edlink_display'])
                    ->badge(fn (Employee $record): bool => $this->lecturerActivityMetrics($record)['edlink_pct'] !== null)
                    ->color(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['edlink_color'])
                    ->alignCenter(),

                TextColumn::make('activity_score')
                    ->label(__('lecture_monitoring.columns.keaktifandosen.activity_score'))
                    ->state(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['score_display'])
                    ->badge()
                    ->color(fn (Employee $record): string => (string) $this->lecturerActivityMetrics($record)['score_color'])
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label(__('lecture_monitoring.actions.detail'))
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->button()
                    ->hiddenLabel()
                    ->color('info')
                    ->size('sm')
                    ->tooltip(__('lecture_monitoring.actions.detail_tooltip'))
                    ->action(fn (Employee $record) => $this->openLecturerDetail((int) $record->getKey())),
            ])
            ->recordActionsColumnLabel(__('lecture_monitoring.columns.actions'));
    }

    /**
     * Configure Tab 5 (Kuesioner Dosen): Paginated (10/page) native Table backed by real EDOM rows (Detail disabled).
     */
    private function configureKuesionerDosenTable(Table $table): Table
    {
        return $table
            ->records(fn (?string $sortColumn, ?string $sortDirection, int $page, int|string $recordsPerPage): LengthAwarePaginator => $this->paginateQuestionnaireRows(
                $sortColumn,
                $sortDirection,
                $page,
                $recordsPerPage,
            ))
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(__('lecture_monitoring.table.questionnaire_empty_heading'))
            ->emptyStateDescription(__('lecture_monitoring.table.questionnaire_empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleLeftRight)
            ->columns([
                TextColumn::make('lecturer_name')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.lecturer_name'))
                    ->description(static fn (array $record): ?string => filled($record['lecturer_identifier'] ?? null)
                        ? (string) $record['lecturer_identifier']
                        : null)
                    ->weight('semibold')
                    ->wrap()
                    ->sortable(),

                TextColumn::make('unit_label')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.unit_prodi'))
                    ->wrap()
                    ->sortable(),

                TextColumn::make('class_count')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.class_count'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('participation_label')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.participation_pct'))
                    ->badge()
                    ->color(static fn (array $record): string => (string) ($record['participation_color'] ?? 'gray'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('avg_edom_display')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.avg_edom'))
                    ->badge()
                    ->color(static fn (array $record): string => (string) ($record['status_color'] ?? 'gray'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('avg_grade_display')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.avg_grade'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('status_label')
                    ->label(__('lecture_monitoring.columns.kuesionerdosen.status'))
                    ->badge()
                    ->color(static fn (array $record): string => (string) ($record['status_color'] ?? 'gray'))
                    ->alignCenter(),
            ])
            ->recordActions([$this->buildDisabledDetailAction()])
            ->recordActionsColumnLabel(__('lecture_monitoring.columns.actions'));
    }

    /**
     * Build the collapsible Faculty Group definition shared by Tabs 1 & 2.
     */
    private function buildFacultyGroup(): Group
    {
        return Group::make('faculty_group_name')
            ->titlePrefixedWithLabel(false)
            ->collapsible()
            ->getKeyFromRecordUsing(static fn (StudyProgram $record): string => (string) ($record->getAttribute('faculty_group_name') ?: __('lecture_monitoring.table.no_faculty')))
            ->getTitleFromRecordUsing(static fn (StudyProgram $record): string => strtoupper((string) ($record->getAttribute('faculty_group_name') ?: __('lecture_monitoring.table.no_faculty'))))
            ->orderQueryUsing(static fn (Builder $query, string $direction): Builder => $query
                ->reorder()
                ->orderBy('faculty_group_name', $direction)
                ->orderBy('ref_study_programs.name', 'asc'));
    }

    /**
     * Build the cleanly disabled Detail placeholder row action (kept for Tab 5 while unpopulated).
     */
    private function buildDisabledDetailAction(): Action
    {
        return Action::make('detail')
            ->label(__('lecture_monitoring.actions.detail'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->button()
            ->hiddenLabel()
            ->color('gray')
            ->size('sm')
            ->disabled()
            ->tooltip(__('lecture_monitoring.disabled_tooltip'));
    }

    /**
     * Paginate and sort array-backed EDOM questionnaire rows for Tab 5.
     */
    private function paginateQuestionnaireRows(
        ?string $sortColumn,
        ?string $sortDirection,
        int $page,
        int|string $recordsPerPage,
    ): LengthAwarePaginator {
        $rows = collect(app(LectureMonitoringService::class)->buildQuestionnaireRows($this->resolvedFilters()));

        if (filled($sortColumn)) {
            $sortKey = match ($sortColumn) {
                'participation_label' => 'participation_pct',
                'avg_edom_display' => 'avg_edom',
                'avg_grade_display' => 'avg_grade',
                default => $sortColumn,
            };

            $rows = $rows->sortBy(
                static fn (array $row): mixed => $row[$sortKey] ?? '',
                SORT_REGULAR,
                strtolower((string) $sortDirection) === 'desc',
            )->values();
        }

        $total = $rows->count();
        $perPage = is_numeric($recordsPerPage) && (int) $recordsPerPage > 0 ? (int) $recordsPerPage : 10;
        $currentPage = max(1, $page);
        $items = $rows->forPage($currentPage, $perPage)->values();

        return new LengthAwarePaginator(
            items: $items,
            total: $total,
            perPage: $perPage,
            currentPage: $currentPage,
        );
    }

    /**
     * Fetch memoized per-prodi metrics for Tabs 1 & 2.
     *
     * @return array<string, mixed>
     */
    private function prodiMetrics(string $tab, StudyProgram $record): array
    {
        return app(LectureMonitoringService::class)->buildProdiMetrics($tab, $record, $this->resolvedFilters());
    }

    /**
     * Fetch memoized per-class meeting metrics for Tab 3.
     *
     * @return array<string, mixed>
     */
    private function classMeetingMetrics(LectureClass $record): array
    {
        return app(LectureMonitoringService::class)->buildClassMeetingMetrics($record, $this->resolvedFilters());
    }

    /**
     * Fetch memoized per-lecturer activity metrics for Tab 4.
     *
     * @return array<string, mixed>
     */
    private function lecturerActivityMetrics(Employee $record): array
    {
        return app(LectureMonitoringService::class)->buildLecturerActivityMetrics($record, $this->resolvedFilters());
    }

    /**
     * Initialize 1-step refresh checklist to pending state.
     */
    private function initializeRefreshState(): void
    {
        $this->refreshStepStatuses = [0 => 'pending'];
        $this->refreshStepDurations = [];
    }

    /**
     * Reset computed caches and native Filament 5 Table on any filter or snapshot change.
     */
    private function refreshViewAndTable(): void
    {
        app(LectureMonitoringService::class)->clearMemoCache();
        $this->clearComputedCache();
        $this->resetTable();
    }

    /**
     * Reset sort, grouping, pagination, and rebuild native Table cleanly when switching tabs.
     */
    private function syncTableAfterTabChange(): void
    {
        app(LectureMonitoringService::class)->clearMemoCache();
        $this->clearComputedCache();
        $this->tableSortColumn = null;
        $this->tableSortDirection = null;
        $this->tableGrouping = null;
        $this->tableRecordsPerPage = 10;
        $this->resetTable();
        $this->tableGrouping = $this->isProdiGroupedTab() ? 'faculty_group_name:asc' : null;
    }

    /**
     * Clear Livewire computed property caches.
     */
    private function clearComputedCache(): void
    {
        unset(
            $this->bannerMeta,
            $this->summaryKpis,
            $this->institutionSummaryRow,
            $this->isQuestionnaireTabEmpty,
            $this->printReportUrl,
            $this->summaryModalData,
            $this->refreshStepsView,
            $this->lectureDetailPayload,
            $this->gradingDetailPayload,
            $this->lecturerDetailPayload,
            $this->tabItems,
        );
    }

    /**
     * Return normalized canonical active tab key.
     */
    private function normalizedActiveTab(): string
    {
        return app(LectureMonitoringService::class)->normalizeTab($this->activeTab);
    }

    /**
     * Whether the active tab displays Kurikulum & Sistem Kuliah filters (Tabs 1-3).
     */
    private function isCurriculumFilterTab(): bool
    {
        return in_array($this->normalizedActiveTab(), [
            self::TAB_PERKULIAHAN,
            self::TAB_PENILAIAN,
            self::TAB_PERTEMUAN_KELAS,
        ], true);
    }

    /**
     * Whether the active tab displays the full-width Cari search input (Tabs 4-5).
     */
    private function isSearchFilterTab(): bool
    {
        return in_array($this->normalizedActiveTab(), [
            self::TAB_KEAKTIFAN_DOSEN,
            self::TAB_KUESIONER_DOSEN,
        ], true);
    }

    /**
     * Whether the active tab uses collapsible Faculty grouping (Tabs 1-2).
     */
    private function isProdiGroupedTab(): bool
    {
        return in_array($this->normalizedActiveTab(), [
            self::TAB_PERKULIAHAN,
            self::TAB_PENILAIAN,
        ], true);
    }

    /**
     * Resolve current normalized top filter state dictionary.
     *
     * @return array{
     *     period_id: ?int,
     *     unit_key: ?string,
     *     curriculum_year: ?string,
     *     lecture_system_id: ?int,
     *     search: string
     * }
     */
    private function resolvedFilters(): array
    {
        $periodId = is_numeric($this->data['period_id'] ?? null) ? (int) $this->data['period_id'] : null;
        $unitKey = filled($this->data['unit_key'] ?? null) ? (string) $this->data['unit_key'] : null;
        $curriculumYear = filled($this->data['curriculum_year'] ?? null) ? (string) $this->data['curriculum_year'] : null;
        $lectureSystemId = is_numeric($this->data['lecture_system_id'] ?? null) ? (int) $this->data['lecture_system_id'] : null;
        $search = trim((string) ($this->data['search'] ?? ''));

        return [
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
            'search' => $search,
        ];
    }
}
