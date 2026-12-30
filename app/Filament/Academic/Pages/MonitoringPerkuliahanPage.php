<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureMonitoringSnapshot;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureMonitoringService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Custom Filament 5 monitoring dashboard for SIM Akademik Monitoring > Perkuliahan
 * (slug: monitoring-perkuliahan) with 2x2 live filter card, flat deep-blue KPI hero banner,
 * snapshot refresh workflow, Ringkasan modal, printable A4 report link, and 5 native tabs.
 *
 * @property-read Schema $form
 */
class MonitoringPerkuliahanPage extends Page implements HasForms
{
    use InteractsWithForms;

    public const TAB_LECTURES = 'lectures';

    public const TAB_GRADING = 'grading';

    public const TAB_MEETINGS = 'meetings';

    public const TAB_LECTURERS = 'lecturers';

    public const TAB_QUESTIONNAIRES = 'questionnaires';

    protected static ?string $slug = 'monitoring-perkuliahan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.academic.pages.monitoring-perkuliahan';

    /**
     * Live filter form state (period_id, unit_key, curriculum_year, lecture_system_id).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public string $activeTab = self::TAB_LECTURES;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.monitoring');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.monitoring.lectures.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.monitoring.lectures.title');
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
     * Hydrate filter defaults from optional query parameters forwarded by list-kelas.
     */
    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();
        $yearOptions = $classService->getCurriculumYearOptions();
        $systemOptions = $classService->getLectureSystemOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $classService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $classService->resolveDefaultProdiFilterKey();

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && $queryYear !== '' && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : null;

        $querySystem = request()->query('lecture_system_id');
        $lectureSystemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        $this->form->fill([
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
        ]);

        $queryTab = strtolower((string) request()->query('tab', ''));
        $tabMap = [
            'perkuliahan' => self::TAB_LECTURES,
            'lectures' => self::TAB_LECTURES,
            'penilaian' => self::TAB_GRADING,
            'grading' => self::TAB_GRADING,
            'meetings' => self::TAB_MEETINGS,
            'lecturers' => self::TAB_LECTURERS,
            'questionnaires' => self::TAB_QUESTIONNAIRES,
        ];
        if (isset($tabMap[$queryTab])) {
            $this->activeTab = $tabMap[$queryTab];
        }
    }

    /**
     * Native Filament 5 2x2 top filter card form.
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
                            ->label(__('academic.class_data.lecture_classes.filters.academic_period'))
                            ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),

                        Select::make('unit_key')
                            ->label(__('academic.monitoring.lectures.filters.work_unit'))
                            ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),

                        Select::make('curriculum_year')
                            ->label(__('academic.class_data.lecture_classes.filters.curriculum_year'))
                            ->options(static fn (): array => app(LectureClassService::class)->getCurriculumYearOptions())
                            ->placeholder(__('academic.monitoring.lectures.filters.all_curricula'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),

                        Select::make('lecture_system_id')
                            ->label(__('academic.class_data.lecture_classes.filters.lecture_system'))
                            ->options(static fn (): array => app(LectureClassService::class)->getLectureSystemOptions())
                            ->placeholder(__('academic.monitoring.lectures.filters.all_lecture_systems'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->clearComputedCache()),
                    ]),
            ]);
    }

    /**
     * Switch between the 5 native monitoring tabs.
     */
    public function switchTab(string $tab): void
    {
        $allowed = [
            self::TAB_LECTURES,
            self::TAB_GRADING,
            self::TAB_MEETINGS,
            self::TAB_LECTURERS,
            self::TAB_QUESTIONNAIRES,
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    /**
     * Recompute and persist a fresh monitoring snapshot for the active filter scope.
     */
    public function refreshData(): void
    {
        $scope = $this->resolvedScope();

        if ($scope['period_id'] === null || blank($scope['unit_key'])) {
            Notification::make()
                ->warning()
                ->title(__('academic.monitoring.lectures.notifications.select_scope'))
                ->send();

            return;
        }

        app(LectureMonitoringService::class)->refreshSnapshot(
            $scope['period_id'],
            (string) $scope['unit_key'],
            $scope['curriculum_year'],
            $scope['lecture_system_id'],
            Auth::id(),
        );

        $this->clearComputedCache();

        Notification::make()
            ->success()
            ->title(__('academic.monitoring.lectures.notifications.refreshed'))
            ->send();
    }

    /**
     * Modal action opened by the hero card's Ringkasan button.
     */
    public function summaryAction(): Action
    {
        return Action::make('summary')
            ->label(__('academic.monitoring.lectures.actions.summary'))
            ->modalHeading(__('academic.monitoring.lectures.summary_modal.heading'))
            ->modalWidth('3xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('class_batch.close'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
            ->schema(function (): array {
                $viewData = $this->viewData;

                if (! $viewData['has_snapshot']) {
                    return [
                        Callout::make(__('academic.monitoring.lectures.empty.no_snapshot_title'))
                            ->description(__('academic.monitoring.lectures.empty.no_snapshot'))
                            ->info(),
                    ];
                }

                return [
                    Grid::make(3)->schema([
                        TextEntry::make('kpi_sessions')
                            ->label(__('academic.monitoring.lectures.kpis.completed_sessions'))
                            ->state($viewData['kpis']['completed_sessions']),
                        TextEntry::make('kpi_attendance')
                            ->label(__('academic.monitoring.lectures.kpis.recorded_attendance'))
                            ->state($viewData['kpis']['recorded_attendance']),
                        TextEntry::make('kpi_attention')
                            ->label(__('academic.monitoring.lectures.kpis.attention_programs'))
                            ->state((string) $viewData['kpis']['attention_programs_count']),
                    ]),
                    Callout::make(__('academic.monitoring.lectures.summary_modal.all_good'))
                        ->success()
                        ->visible($viewData['attention_programs'] === []),
                    RepeatableEntry::make('attention_list')
                        ->label(__('academic.monitoring.lectures.summary_modal.attention_heading'))
                        ->state($viewData['attention_programs'])
                        ->visible($viewData['attention_programs'] !== [])
                        ->table([
                            TableColumn::make(__('academic.monitoring.lectures.columns.unit')),
                            TableColumn::make(__('academic.monitoring.lectures.columns.readiness')),
                            TableColumn::make(__('academic.monitoring.lectures.columns.class_count')),
                            TableColumn::make(__('academic.monitoring.lectures.columns.scheduled')),
                        ])
                        ->schema([
                            TextEntry::make('unit_label'),
                            TextEntry::make('readiness_display')->badge()->color('warning'),
                            TextEntry::make('class_count'),
                            TextEntry::make('scheduled_sessions'),
                        ]),
                ];
            });
    }

    /**
     * Pre-computed, logic-free view model for the Monitoring Perkuliahan Blade template.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function viewData(): array
    {
        $scope = $this->resolvedScope();
        $monitoringService = app(LectureMonitoringService::class);
        $classService = app(LectureClassService::class);

        $period = $scope['period_id'] !== null
            ? AcademicPeriod::query()->find($scope['period_id'])
            : null;
        $periodName = $period instanceof AcademicPeriod ? (string) $period->name : '-';
        $unitLabel = $monitoringService->resolveUnitLabel($scope['unit_key']);

        $snapshot = ($scope['period_id'] !== null && filled($scope['unit_key']))
            ? $monitoringService->getSnapshot(
                $scope['period_id'],
                (string) $scope['unit_key'],
                $scope['curriculum_year'],
                $scope['lecture_system_id'],
            )
            : null;

        $hasSnapshot = $snapshot instanceof LectureMonitoringSnapshot;
        $payload = $hasSnapshot ? (array) $snapshot->summary_payload : [];

        $statusText = $hasSnapshot
            ? __('academic.monitoring.lectures.hero.refreshed_at', [
                'time' => $snapshot->refreshed_at?->locale(app()->getLocale())->translatedFormat('j F Y, H:i') ?? '-',
            ])
            : __('academic.monitoring.lectures.hero.not_refreshed');

        $listBaseUrl = LectureClassResource::getUrl('index', panel: 'academic');
        $perkuliahanRows = [];
        $attentionPrograms = [];

        foreach ((array) ($payload['perkuliahan_rows'] ?? []) as $row) {
            $readiness = (int) ($row['readiness_score'] ?? 0);
            $readinessColor = $readiness >= 80 ? 'success' : ($readiness >= 50 ? 'warning' : 'danger');

            $filterQuery = [
                'filters' => array_filter([
                    'ref_academic_period_id' => $scope['period_id'] !== null ? ['value' => (string) $scope['period_id']] : null,
                    'prodi_pengampu' => ['value' => (string) ($row['unit_key'] ?? '')],
                    'curriculum_year' => filled($scope['curriculum_year']) ? ['value' => (string) $scope['curriculum_year']] : null,
                    'lecture_system_id' => $scope['lecture_system_id'] !== null ? ['value' => (string) $scope['lecture_system_id']] : null,
                ]),
            ];

            $prepared = [
                'study_program_id' => (int) ($row['study_program_id'] ?? 0),
                'unit_label' => (string) ($row['unit_label'] ?? '-'),
                'readiness_score' => $readiness,
                'readiness_display' => $readiness.'%',
                'readiness_color' => $readinessColor,
                'class_count' => (int) ($row['class_count'] ?? 0),
                'scheduled_sessions' => (int) ($row['scheduled_sessions'] ?? 0),
                'completed_sessions' => (int) ($row['completed_sessions'] ?? 0),
                'manual_completed_sessions' => (int) ($row['manual_completed_sessions'] ?? 0),
                'edlink_completed_sessions' => (int) ($row['edlink_completed_sessions'] ?? 0),
                'attendance_recorded_label' => number_format((float) ($row['attendance_recorded_pct'] ?? 0), 1).'%',
                'attendance_on_time_label' => number_format((float) ($row['attendance_on_time_pct'] ?? 0), 1).'%',
                'needs_attention' => (bool) ($row['needs_attention'] ?? false),
                'classes_url' => $listBaseUrl.'?'.http_build_query($filterQuery),
            ];

            $perkuliahanRows[] = $prepared;

            if ($prepared['needs_attention']) {
                $attentionPrograms[] = $prepared;
            }
        }

        $printQuery = array_filter([
            'period_id' => $scope['period_id'],
            'unit' => $scope['unit_key'],
            'curriculum_year' => $scope['curriculum_year'],
            'lecture_system_id' => $scope['lecture_system_id'],
        ], static fn (mixed $v): bool => filled($v));

        return [
            'has_snapshot' => $hasSnapshot,
            'period_name' => $periodName,
            'unit_label' => $unitLabel,
            'status_text' => $statusText,
            'print_url' => route('academic.monitoring.lectures.print', $printQuery),
            'kpis' => [
                'completed_sessions' => $hasSnapshot ? (string) ($payload['kpis']['completed_sessions'] ?? '—') : '—',
                'recorded_attendance' => $hasSnapshot ? (string) ($payload['kpis']['recorded_attendance'] ?? '—') : '—',
                'attention_programs_count' => $hasSnapshot ? (int) ($payload['kpis']['attention_programs_count'] ?? 0) : 0,
            ],
            'perkuliahan_rows' => $perkuliahanRows,
            'penilaian_rows' => (array) ($payload['penilaian_rows'] ?? []),
            'meeting_rows' => (array) ($payload['meeting_rows'] ?? []),
            'lecturer_rows' => (array) ($payload['lecturer_rows'] ?? []),
            'attention_programs' => $attentionPrograms,
            'class_service_ready' => $classService !== null,
        ];
    }

    /**
     * Resolve current normalized scope values from form state.
     *
     * @return array{
     *     period_id: ?int,
     *     unit_key: ?string,
     *     curriculum_year: ?string,
     *     lecture_system_id: ?int
     * }
     */
    private function resolvedScope(): array
    {
        $periodId = is_numeric($this->data['period_id'] ?? null) ? (int) $this->data['period_id'] : null;
        $unitKey = filled($this->data['unit_key'] ?? null) ? (string) $this->data['unit_key'] : null;
        $curriculumYear = filled($this->data['curriculum_year'] ?? null) ? (string) $this->data['curriculum_year'] : null;
        $lectureSystemId = is_numeric($this->data['lecture_system_id'] ?? null) ? (int) $this->data['lecture_system_id'] : null;

        return [
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
        ];
    }

    /**
     * Clear the cached Livewire computed property when filters or snapshots change.
     */
    private function clearComputedCache(): void
    {
        unset($this->viewData);
    }
}
