<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Services\Academic\AcademicDashboardService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Reactive;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tab 1 (AKM Angkatan): Native Filament 5 TableWidget with TOTAL footer and Excel export.
 */
class AkmByCohortTableWidget extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var array<string, mixed>
     */
    #[Reactive]
    public array $filters = [];

    /**
     * @var array<string, mixed>|null
     */
    private ?array $payloadCache = null;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic_dashboard.tables.akm_cohort.heading'))
            ->records(fn (): array => $this->resolvePayload()['rows'])
            ->paginated(false)
            ->emptyStateHeading(__('academic_dashboard.tables.empty_heading'))
            ->emptyStateDescription(__('academic_dashboard.tables.empty_description'))
            ->headerActions([
                Action::make('downloadExcel')
                    ->label(__('academic_dashboard.actions.download_excel'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->size('sm')
                    ->action(fn (): StreamedResponse => app(AcademicDashboardService::class)->exportTab(
                        AcademicDashboardService::TAB_AKM_COHORT,
                        $this->filters,
                    )),
            ])
            ->columns([
                TextColumn::make('cohort')
                    ->label(__('academic_dashboard.tables.akm_cohort.cohort'))
                    ->wrapHeader()
                    ->weight('semibold'),
                TextColumn::make('aktif')
                    ->label(__('academic_dashboard.status.aktif'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('cuti')
                    ->label(__('academic_dashboard.status.cuti'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('double_degree')
                    ->label(__('academic_dashboard.status.double_degree'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('kampus_merdeka')
                    ->label(__('academic_dashboard.status.kampus_merdeka'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('non_aktif')
                    ->label(__('academic_dashboard.status.non_aktif'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('menunggu_ukom')
                    ->label(__('academic_dashboard.status.menunggu_ukom'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('tanpa_akm')
                    ->label(__('academic_dashboard.status.tanpa_akm'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('akm_mismatch')
                    ->label(__('academic_dashboard.status.akm_mismatch'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('total')
                    ->label(__('academic_dashboard.tables.akm_cohort.total'))
                    ->wrapHeader()
                    ->numeric()
                    ->weight('bold')
                    ->alignEnd(),
            ])
            ->contentFooter(fn (): View => $this->renderFooterCells());
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePayload(): array
    {
        return $this->payloadCache ??= app(AcademicDashboardService::class)->getAkmByCohortData($this->filters);
    }

    private function renderFooterCells(): View
    {
        $t = $this->resolvePayload()['totals'];

        return view('filament.academic.widgets.dashboard.table-footer-cells', [
            'cells' => [
                ['value' => (string) $t['cohort'], 'align_class' => 'beranda-align-start'],
                ['value' => number_format((int) $t['aktif'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['cuti'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['double_degree'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['kampus_merdeka'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['non_aktif'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['menunggu_ukom'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['tanpa_akm'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['akm_mismatch'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['total'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
            ],
        ]);
    }
}
