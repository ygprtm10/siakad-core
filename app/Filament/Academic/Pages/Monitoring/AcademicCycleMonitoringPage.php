<?php

namespace App\Filament\Academic\Pages\Monitoring;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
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
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * SIM Akademik (/academic) Monitoring > Siklus Akademik (slug: monitoring-siklusakademik).
 * Native Filament 5 monitoring dashboard with 3 live filters, 8-step sequential refresh modal,
 * PDDIKTI closure strip + modal, 5 stepper tabs (Agenda + 4 stages), deadline reminders,
 * Ringkasan Agenda modal (copy + clean A4 portrait print), and A4 landscape full report link.
 *
 * @property-read Schema $form
 */
class AcademicCycleMonitoringPage extends Page implements HasForms
{
    use InteractsWithForms;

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
                ->action('startRefresh'),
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
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),

                        Select::make('unit_key')
                            ->label(__('academic_cycle.filters.unit'))
                            ->options(static fn (): array => app(AcademicCycleMonitoringService::class)->getUnitFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),

                        Select::make('education_level_id')
                            ->label(__('academic_cycle.filters.education_level'))
                            ->options(static fn (): array => app(AcademicCycleMonitoringService::class)->getEducationLevelOptions())
                            ->placeholder(__('academic_cycle.filters.all_levels'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),
                    ]),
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
        $this->clearComputedCache();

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

        foreach ((array) ($panel['faculty_groups'] ?? []) as $group) {
            $rows = array_values(array_filter(
                (array) ($group['rows'] ?? []),
                static fn (array $row): bool => $filter === 'all' || ($row['filter_bucket'] ?? '') === $filter,
            ));

            if ($rows === []) {
                continue;
            }

            $group['rows'] = $rows;
            $group['filtered_prodi_count_label'] = __('academic_cycle.stage_tabs.faculty_prodi_count', ['count' => count($rows)]);
            $filteredGroups[] = $group;
        }

        $panel['filtered_faculty_groups'] = $filteredGroups;

        return $panel;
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
