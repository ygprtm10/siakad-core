<?php

namespace App\Filament\Academic\Pages;

use App\Enums\StudentEvaluationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Academic\StudentEvaluationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Native Filament 5 page for SIM Akademik Perkuliahan > Administrasi >
 * Evaluasi Mahasiswa (slug: list-evaluasimhs).
 *
 * Uses the locked $navigationParentItem ('academic.perkuliahan.administrasi') pattern
 * with 2x2 live filters, native Filament 5 KPI section, Ringkasan modal,
 * Perbarui Data recalculation confirmation modal, native Table, and Cetak Laporan A4 report.
 *
 * @property-read Schema $form
 */
class StudentEvaluationPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $slug = 'list-evaluasimhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.academic.pages.student-evaluation';

    /**
     * 2x2 live filter form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filters = [
        'academic_period_id' => null,
        'unit_key' => null,
        'evaluation_status' => null,
        'search' => null,
    ];

    /**
     * Pre-computed page payload (KPI counters, summary narrative, and table rows).
     *
     * @var array<string, mixed>
     */
    public array $pageData = [
        'has_data' => false,
        'period_name' => '-',
        'unit_label' => '-',
        'computed_at_label' => null,
        'total_students' => 0,
        'kpi' => [
            'dropout_risk' => 0,
            'not_on_time' => 0,
            'needs_attention' => 0,
            'on_track' => 0,
        ],
        'summary' => [
            'kondisi_umum' => '',
            'saran_utama' => [],
            'copy_text' => '',
        ],
        'rows' => [],
    ];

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
        return __('academic.administrasi.student_evaluation.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.student_evaluation.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.student_evaluation.subheading', [
            'period' => (string) ($this->pageData['period_name'] ?? '-'),
        ]);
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
        $service = app(StudentEvaluationService::class);

        $this->form->fill([
            'academic_period_id' => $service->resolveDefaultAcademicPeriodId(),
            'unit_key' => $service->resolveDefaultUnitKey(),
            'evaluation_status' => null,
            'search' => null,
        ]);

        $this->refreshEvaluationData();
    }

    public function updatedFilters(): void
    {
        $this->refreshEvaluationData();
    }

    /**
     * 2x2 native Filament 5 filter card (Periode Evaluasi, Unit Kerja, Status Evaluasi, Pencarian).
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
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('academic_period_id')
                                    ->label(__('academic.administrasi.student_evaluation.filters.period'))
                                    ->options(static fn (): array => app(StudentEvaluationService::class)->getAcademicPeriodOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshEvaluationData()),

                                Select::make('unit_key')
                                    ->label(__('academic.administrasi.student_evaluation.filters.unit'))
                                    ->options(static fn (): array => app(StudentEvaluationService::class)->getUnitFilterOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshEvaluationData()),

                                Select::make('evaluation_status')
                                    ->label(__('academic.administrasi.student_evaluation.filters.status'))
                                    ->options(static fn (): array => StudentEvaluationStatus::options())
                                    ->placeholder(__('academic.administrasi.student_evaluation.filters.all_statuses'))
                                    ->native(false)
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshEvaluationData()),

                                TextInput::make('search')
                                    ->label(__('academic.administrasi.student_evaluation.filters.search'))
                                    ->placeholder(__('academic.administrasi.student_evaluation.filters.search_placeholder'))
                                    ->live(debounce: 350)
                                    ->afterStateUpdated(fn () => $this->refreshEvaluationData())
                                    ->suffixAction(
                                        Action::make('clearSearch')
                                            ->icon(Heroicon::OutlinedXMark)
                                            ->tooltip(__('academic.administrasi.student_evaluation.actions.clear_search'))
                                            ->action(function (): void {
                                                $this->filters['search'] = null;
                                                $this->refreshEvaluationData();
                                            }),
                                    ),
                            ]),
                    ]),
            ]);
    }

    /**
     * Ringkasan modal displaying Kondisi umum, Saran utama bullets, Salin clipboard button,
     * Cetak print-ready summary view, and Tutup.
     */
    public function openSummaryAction(): Action
    {
        return Action::make('openSummary')
            ->label(__('academic.administrasi.student_evaluation.actions.summary'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->color('info')
            ->modalHeading(__('academic.administrasi.student_evaluation.summary.modal_heading'))
            ->modalWidth('2xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.administrasi.student_evaluation.actions.close'))
            ->extraModalFooterActions([
                Action::make('copySummary')
                    ->label(__('academic.administrasi.student_evaluation.actions.copy'))
                    ->icon(Heroicon::OutlinedClipboardDocument)
                    ->color('gray')
                    ->action(function (): void {
                        $this->dispatch('copy-evaluation-summary', text: (string) ($this->pageData['summary']['copy_text'] ?? ''));

                        Notification::make()
                            ->success()
                            ->title(__('academic.administrasi.student_evaluation.notifications.summary_copied'))
                            ->send();
                    }),

                Action::make('printSummary')
                    ->label(__('academic.administrasi.student_evaluation.actions.print'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('primary')
                    ->url(fn (): string => $this->summaryPrintUrl)
                    ->openUrlInNewTab(),
            ])
            ->modalContent(fn (): View => view('filament.academic.components.student-evaluation-summary-modal', [
                'periodName' => (string) ($this->pageData['period_name'] ?? '-'),
                'unitLabel' => (string) ($this->pageData['unit_label'] ?? '-'),
                'computedAt' => $this->pageData['computed_at_label'] ?? null,
                'summary' => (array) ($this->pageData['summary'] ?? []),
            ]));
    }

    /**
     * Amber "Perbarui Data" confirmation modal computing and persisting StudentEvaluationSnapshot rows.
     */
    public function recomputeEvaluationAction(): Action
    {
        return Action::make('recomputeEvaluation')
            ->label(__('academic.administrasi.student_evaluation.actions.recompute'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(__('academic.administrasi.student_evaluation.recompute_modal.heading'))
            ->modalDescription(__('academic.administrasi.student_evaluation.recompute_modal.description'))
            ->modalSubmitActionLabel(__('academic.administrasi.student_evaluation.recompute_modal.confirm_button'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('warning'))
            ->modalCancelActionLabel(__('academic.administrasi.student_evaluation.recompute_modal.cancel_button'))
            ->action(function (): void {
                [$periodId, $unitKey] = $this->resolveActiveScope();

                if ($periodId === null) {
                    return;
                }

                $result = app(StudentEvaluationService::class)->recomputeEvaluations(
                    periodId: $periodId,
                    unitKey: $unitKey,
                    userId: Auth::id(),
                );

                $this->refreshEvaluationData();

                Notification::make()
                    ->success()
                    ->title(__('academic.administrasi.student_evaluation.notifications.recomputed_title'))
                    ->body(__('academic.administrasi.student_evaluation.notifications.recomputed_body', [
                        'total' => $result['total'],
                        'on_track' => $result['on_track'],
                        'dropout_risk' => $result['dropout_risk'],
                    ]))
                    ->send();
            });
    }

    /**
     * Pre-computed URL for Cetak Laporan (/academic/list-evaluasimhscetak).
     */
    #[Computed]
    public function reportPrintUrl(): string
    {
        [$periodId, $unitKey, $statusFilter] = $this->resolveActiveScope();

        return route('academic.evaluations.report.print', array_filter([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'status' => $statusFilter,
            'include_appendix' => '1',
        ], static fn (mixed $v): bool => $v !== null && $v !== ''));
    }

    /**
     * Pre-computed URL for Ringkasan Cetak (/academic/list-evaluasimhs-ringkasan-cetak).
     */
    #[Computed]
    public function summaryPrintUrl(): string
    {
        [$periodId, $unitKey] = $this->resolveActiveScope();

        return route('academic.evaluations.summary.print', array_filter([
            'period_id' => $periodId,
            'unit' => $unitKey,
        ], static fn (mixed $v): bool => $v !== null && $v !== ''));
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->pageData['rows'] ?? [])
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.administrasi.student_evaluation.columns.action'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.administrasi.student_evaluation.columns.student'))
                    ->weight('semibold')
                    ->description(static fn (array $record): string => (string) ($record['nim'] ?? ''))
                    ->wrap(),
                TextColumn::make('study_program_label')
                    ->label(__('academic.administrasi.student_evaluation.columns.study_program'))
                    ->wrap(),
                TextColumn::make('entry_period_label')
                    ->label(__('academic.administrasi.student_evaluation.columns.entry_period'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('study_duration')
                    ->label(__('academic.administrasi.student_evaluation.columns.study_duration'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('semester')
                    ->label(__('academic.administrasi.student_evaluation.columns.semester'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('passed_credits')
                    ->label(__('academic.administrasi.student_evaluation.columns.passed_credits'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('ipk_formatted')
                    ->label(__('academic.administrasi.student_evaluation.columns.ipk'))
                    ->alignCenter()
                    ->weight('semibold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('attendance_formatted')
                    ->label(__('academic.administrasi.student_evaluation.columns.attendance'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('status_label')
                    ->label(__('academic.administrasi.student_evaluation.columns.status'))
                    ->alignCenter()
                    ->badge()
                    ->color(static fn (array $record): string => (string) ($record['status_color'] ?? 'gray')),
            ])
            ->recordActions([
                Action::make('viewProgress')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.student_evaluation.actions.view_progress'))
                    ->tooltip(__('academic.administrasi.student_evaluation.actions.view_progress'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (array $record): string => (string) ($record['detail_url'] ?? '#'))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading(fn (): string => ! ($this->pageData['has_data'] ?? false)
                ? __('academic.administrasi.student_evaluation.empty_table')
                : __('academic.administrasi.student_evaluation.empty_filtered'));
    }

    /**
     * Reload evaluation snapshots and KPI metrics from current filters.
     */
    public function refreshEvaluationData(): void
    {
        [$periodId, $unitKey, $statusFilter, $search] = $this->resolveActiveScope();

        if ($periodId === null) {
            $this->pageData = app(StudentEvaluationService::class)->emptyPagePayload('-', '-');
        } else {
            $this->pageData = app(StudentEvaluationService::class)->buildPageData(
                periodId: $periodId,
                unitKey: $unitKey,
                statusFilter: $statusFilter,
                search: $search,
            );
        }

        unset($this->reportPrintUrl, $this->summaryPrintUrl);
        $this->flushCachedTableRecords();
    }

    /**
     * Resolve normalized [periodId, unitKey, statusFilter, search] tuple.
     *
     * @return array{0: ?int, 1: string, 2: ?string, 3: ?string}
     */
    private function resolveActiveScope(): array
    {
        $service = app(StudentEvaluationService::class);

        $rawPeriod = $this->filters['academic_period_id'] ?? null;
        $periodId = is_numeric($rawPeriod) && (int) $rawPeriod > 0
            ? (int) $rawPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $rawUnit = $this->filters['unit_key'] ?? null;
        $unitKey = filled($rawUnit) ? (string) $rawUnit : $service->resolveDefaultUnitKey();

        $rawStatus = $this->filters['evaluation_status'] ?? null;
        $statusFilter = filled($rawStatus) ? (string) $rawStatus : null;

        $rawSearch = $this->filters['search'] ?? null;
        $search = filled($rawSearch) ? trim((string) $rawSearch) : null;

        return [$periodId, $unitKey, $statusFilter, $search];
    }
}
