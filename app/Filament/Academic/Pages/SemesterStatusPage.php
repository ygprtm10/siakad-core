<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\StudentAcademicStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentProgramRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentSemesterStatusReportPage;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;

/**
 * Native Filament 5 dashboard page for SIM Akademik
 * Perkuliahan > Administrasi > Status Semester (slug: set-semester).
 *
 * Uses the locked $navigationParentItem ('academic.perkuliahan.administrasi')
 * nested sidebar pattern (no Filament Cluster).
 *
 * @property-read Schema $form
 */
class SemesterStatusPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'set-semester';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.academic.pages.semester-status';

    /**
     * Top 3-column live filter form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filters = [
        'academic_period_id' => null,
        'entry_year' => null,
        'unit_key' => null,
    ];

    /**
     * Collapsed parent unit keys in the hierarchical matrix.
     *
     * @var list<string>
     */
    public array $collapsedUnits = [];

    /**
     * Pre-computed dashboard payload (KPI cards + hierarchical matrix rows).
     *
     * @var array<string, mixed>
     */
    public array $dashboard = [
        'period_id' => null,
        'period_name' => '-',
        'previous_period_name' => null,
        'kpi_cards' => [],
        'matrix_rows' => [],
    ];

    /**
     * Student drilldown modal state populated when a numeric matrix cell is clicked.
     */
    public string $detailModalTitle = '';

    public string $detailModalSubtitle = '';

    /**
     * @var list<array<string, mixed>>
     */
    public array $detailModalStudents = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.administrasi.semester_status.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.semester_status.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.semester_status.subheading');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                $user->hasRole(UserRole::SuperAdmin->value)
                || $user->hasAnyRole(UserRole::academicStaffRoles())
                || $user->can('ViewAny:Student')
            );
    }

    public function mount(): void
    {
        $service = app(SemesterStatusService::class);

        $this->form->fill([
            'academic_period_id' => $service->resolveDefaultAcademicPeriodId(),
            'entry_year' => null,
            'unit_key' => $service->resolveDefaultUnitKey(),
        ]);

        $this->refreshDashboard();
    }

    public function updatedFilters(): void
    {
        $this->refreshDashboard();
    }

    /**
     * Top 3-column native Filament 5 filter card (Periode Akademik, Periode Masuk, Unit / Program Studi).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->columns(1)
            ->components([
                Section::make()
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                Select::make('academic_period_id')
                                    ->label(__('academic.administrasi.semester_status.filters.academic_period'))
                                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshDashboard()),

                                Select::make('entry_year')
                                    ->label(__('academic.administrasi.semester_status.filters.entry_year'))
                                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                                    ->placeholder(__('academic.administrasi.semester_status.filters.all_entry_years'))
                                    ->searchable()
                                    ->native(false)
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshDashboard()),

                                Select::make('unit_key')
                                    ->label(__('academic.administrasi.semester_status.filters.unit'))
                                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshDashboard()),
                            ]),
                    ]),
            ]);
    }

    /**
     * Amber "Generate Status Semester" modal action with mandatory confirmation checkbox.
     */
    public function generateSemesterStatusAction(): Action
    {
        return Action::make('generateSemesterStatus')
            ->label(__('academic.administrasi.semester_status.actions.generate'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('warning')
            ->modalAlignment(Alignment::Center)
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalIconColor('warning')
            ->modalHeading(__('academic.administrasi.semester_status.generate_modal.heading'))
            ->modalWidth('lg')
            ->modalCancelActionLabel(__('academic.administrasi.semester_status.generate_modal.cancel_button'))
            ->schema(function (): array {
                $periodName = e((string) ($this->dashboard['period_name'] ?? '-'));
                $bodyHtml = __('academic.administrasi.semester_status.generate_modal.body_html', [
                    'period' => $periodName,
                ]);

                return [
                    Callout::make(__('academic.administrasi.semester_status.generate_modal.callout_title'))
                        ->description(new HtmlString($bodyHtml))
                        ->warning()
                        ->icon(Heroicon::OutlinedInformationCircle),
                    Checkbox::make('confirmed')
                        ->label(__('academic.administrasi.semester_status.generate_modal.checkbox_label', [
                            'period' => (string) ($this->dashboard['period_name'] ?? '-'),
                        ]))
                        ->accepted()
                        ->live()
                        ->required(),
                ];
            })
            ->modalSubmitAction(fn (Action $action): Action => $action
                ->label(__('academic.administrasi.semester_status.generate_modal.confirm_button'))
                ->color('warning')
                ->disabled(fn (): bool => ! (bool) data_get($this->mountedActions, '0.data.confirmed', false)))
            ->action(function (): void {
                [$periodId, $entryYear, $unitKey] = $this->resolveActiveScope();

                if ($periodId === null) {
                    return;
                }

                $result = app(SemesterStatusService::class)->generateSemesterStatuses($periodId, $entryYear, $unitKey);
                $this->refreshDashboard();

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.semester_status.notifications.generated_title'))
                    ->body(__('academic.administrasi.semester_status.notifications.generated_body', [
                        'created' => $result['created'],
                        'skipped' => $result['skipped_existing'],
                    ]))
                    ->send();
            });
    }

    /**
     * Recalculate Grades & GPA (Hitung Ulang > Nilai & Indeks Prestasi).
     */
    public function recalculateGradesAndGpaAction(): Action
    {
        return Action::make('recalculateGradesAndGpa')
            ->label(__('academic.administrasi.semester_status.actions.recalc_grades_gpa'))
            ->icon(Heroicon::OutlinedCalculator)
            ->color('warning')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(__('academic.administrasi.semester_status.confirm_modal.heading'))
            ->modalDescription(__('academic.administrasi.semester_status.confirm_modal.grades_gpa_description'))
            ->modalCancelActionLabel(__('academic.administrasi.semester_status.confirm_modal.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.semester_status.confirm_modal.confirm_button'))
            ->action(function (): void {
                [$periodId, $entryYear, $unitKey] = $this->resolveActiveScope();

                if ($periodId === null) {
                    return;
                }

                $result = app(SemesterStatusService::class)->recalculateGradesAndGpa($periodId, $entryYear, $unitKey);
                $this->refreshDashboard();

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.semester_status.notifications.recalc_grades_gpa', [
                        'count' => $result['updated'],
                    ]))
                    ->send();
            });
    }

    /**
     * Recalculate Max Credit Limits (Hitung Ulang > Batas SKS).
     */
    public function recalculateCreditLimitsAction(): Action
    {
        return Action::make('recalculateCreditLimits')
            ->label(__('academic.administrasi.semester_status.actions.recalc_credit_limits'))
            ->icon(Heroicon::OutlinedScale)
            ->color('warning')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(__('academic.administrasi.semester_status.confirm_modal.heading'))
            ->modalDescription(__('academic.administrasi.semester_status.confirm_modal.credit_limits_description'))
            ->modalCancelActionLabel(__('academic.administrasi.semester_status.confirm_modal.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.semester_status.confirm_modal.confirm_button'))
            ->action(function (): void {
                [$periodId, $entryYear, $unitKey] = $this->resolveActiveScope();

                if ($periodId === null) {
                    return;
                }

                $result = app(SemesterStatusService::class)->recalculateCreditLimits($periodId, $entryYear, $unitKey);
                $this->refreshDashboard();

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.semester_status.notifications.recalc_credit_limits', [
                        'count' => $result['updated'],
                    ]))
                    ->send();
            });
    }

    /**
     * Recalculate Semester Credits (Hitung Ulang > SKS Semester).
     */
    public function recalculateSemesterCreditsAction(): Action
    {
        return Action::make('recalculateSemesterCredits')
            ->label(__('academic.administrasi.semester_status.actions.recalc_semester_credits'))
            ->icon(Heroicon::OutlinedBookOpen)
            ->color('warning')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(__('academic.administrasi.semester_status.confirm_modal.heading'))
            ->modalDescription(__('academic.administrasi.semester_status.confirm_modal.semester_credits_description'))
            ->modalCancelActionLabel(__('academic.administrasi.semester_status.confirm_modal.cancel_button'))
            ->modalSubmitActionLabel(__('academic.administrasi.semester_status.confirm_modal.confirm_button'))
            ->action(function (): void {
                [$periodId, $entryYear, $unitKey] = $this->resolveActiveScope();

                if ($periodId === null) {
                    return;
                }

                $result = app(SemesterStatusService::class)->recalculateSemesterCredits($periodId, $entryYear, $unitKey);
                $this->refreshDashboard();

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.semester_status.notifications.recalc_semester_credits', [
                        'count' => $result['updated'],
                    ]))
                    ->send();
            });
    }

    /**
     * Read-only native Filament 5 modal showing the list of students matching a clicked matrix cell.
     */
    public function metricDetailAction(): Action
    {
        return Action::make('metricDetail')
            ->modalHeading(fn (): string => $this->detailModalTitle ?: __('academic.administrasi.semester_status.detail_modal.default_heading'))
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.administrasi.semester_status.detail_modal.close_button'))
            ->modalContent(fn (): View => view('filament.academic.components.semester-status-drilldown-modal', [
                'subtitle' => $this->detailModalSubtitle,
                'students' => $this->detailModalStudents,
            ]));
    }

    /**
     * Triggered when an admin clicks any numeric cell in the hierarchical matrix table.
     */
    public function openMetricDetail(string $unitKey, string $metricKey, string $unitLabel, string $metricLabel): void
    {
        [$periodId, $entryYear] = $this->resolveActiveScope();

        $this->detailModalTitle = sprintf('%s — %s', $metricLabel, $unitLabel);
        $this->detailModalSubtitle = sprintf(
            '%s · %s',
            (string) ($this->dashboard['period_name'] ?? '-'),
            $entryYear ?: __('academic.administrasi.semester_status.filters.all_entry_years'),
        );

        $this->detailModalStudents = $periodId !== null
            ? app(SemesterStatusService::class)->getDrilldownStudents($periodId, $entryYear, $unitKey, $metricKey)
            : [];

        $this->mountAction('metricDetail');
    }

    /**
     * Expand or collapse a parent unit node (University or Faculty) in the hierarchical matrix.
     */
    public function toggleUnitCollapse(string $unitKey): void
    {
        if (in_array($unitKey, $this->collapsedUnits, true)) {
            $this->collapsedUnits = array_values(array_filter(
                $this->collapsedUnits,
                static fn (string $item): bool => $item !== $unitKey,
            ));
        } else {
            $this->collapsedUnits[] = $unitKey;
        }

        unset($this->visibleMatrixRows);
    }

    /**
     * Pre-computed visible matrix rows with collapse state and indentation pixels for logic-free Blade rendering.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function visibleMatrixRows(): array
    {
        $collapsed = array_flip($this->collapsedUnits);
        $rows = [];

        foreach ((array) ($this->dashboard['matrix_rows'] ?? []) as $row) {
            $hidden = false;
            foreach ((array) ($row['ancestor_keys'] ?? []) as $ancestorKey) {
                if (isset($collapsed[(string) $ancestorKey])) {
                    $hidden = true;
                    break;
                }
            }

            if ($hidden) {
                continue;
            }

            $indentLevel = (int) ($row['indent_level'] ?? 0);
            $row['indent_px'] = match ($indentLevel) {
                0 => 10,
                1 => 26,
                default => 46,
            };
            $row['is_collapsed'] = isset($collapsed[(string) ($row['unit_key'] ?? '')]);
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Pre-computed printable report URLs forwarding active filters to the 3 Laporan > Administrasi pages.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function printUrls(): array
    {
        [$periodId, $entryYear, $unitKey] = $this->resolveActiveScope();

        $query = array_filter([
            'period_id' => $periodId,
            'entry_year' => $entryYear,
            'unit' => $unitKey,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'semester_status' => StudentSemesterStatusReportPage::getUrl($query, panel: 'academic'),
            'program_recap' => StudentProgramRecapReportPage::getUrl($query, panel: 'academic'),
            'academic_status' => StudentAcademicStatusReportPage::getUrl($query, panel: 'academic'),
        ];
    }

    /**
     * Pre-computed 16 metric column definitions for clean declarative Blade rendering.
     *
     * @return list<array{key: string, label: string}>
     */
    #[Computed]
    public function metricColumns(): array
    {
        $columns = [];
        foreach (SemesterStatusService::METRIC_KEYS as $key) {
            $columns[] = [
                'key' => $key,
                'label' => __('academic.administrasi.semester_status.matrix.columns.'.$key),
            ];
        }

        return $columns;
    }

    /**
     * Rebuild dashboard KPI cards and hierarchical matrix payload from current filters.
     */
    private function refreshDashboard(): void
    {
        [$periodId, $entryYear, $unitKey] = $this->resolveActiveScope();

        if ($periodId === null) {
            $this->dashboard = [
                'period_id' => null,
                'period_name' => '-',
                'previous_period_name' => null,
                'kpi_cards' => [],
                'matrix_rows' => [],
            ];
        } else {
            $this->dashboard = app(SemesterStatusService::class)->buildDashboardData($periodId, $entryYear, $unitKey);
        }

        unset($this->visibleMatrixRows, $this->printUrls);
    }

    /**
     * Resolve normalized [periodId, entryYear, unitKey] tuple from active filter form state.
     *
     * @return array{0: ?int, 1: ?string, 2: string}
     */
    private function resolveActiveScope(): array
    {
        $service = app(SemesterStatusService::class);

        $rawPeriod = $this->filters['academic_period_id'] ?? null;
        $periodId = is_numeric($rawPeriod) && (int) $rawPeriod > 0
            ? (int) $rawPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $rawEntryYear = $this->filters['entry_year'] ?? null;
        $entryYear = filled($rawEntryYear) ? trim((string) $rawEntryYear) : null;

        $rawUnit = $this->filters['unit_key'] ?? null;
        $unitKey = filled($rawUnit) ? (string) $rawUnit : $service->resolveDefaultUnitKey();

        return [$periodId, $entryYear, $unitKey];
    }
}
