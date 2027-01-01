<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Services\Academic\AcademicDashboardService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Reactive;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tab 2 (AKM Unit/Prodi): Hierarchical Filament 5 TableWidget with grouped headers,
 * Total footer, Set Status Semester deep-link, and Excel export.
 */
class AkmByUnitTableWidget extends TableWidget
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
            ->heading(__('academic_dashboard.tables.akm_unit.heading'))
            ->records(fn (): array => $this->resolvePayload()['rows'])
            ->paginated(false)
            ->emptyStateHeading(__('academic_dashboard.tables.empty_heading'))
            ->emptyStateDescription(__('academic_dashboard.tables.empty_description'))
            ->headerActions([
                Action::make('setSemesterStatus')
                    ->label(__('academic_dashboard.actions.set_semester_status'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->color('warning')
                    ->size('sm')
                    ->url(static fn (): string => SemesterStatusPage::getUrl([], panel: 'academic')),

                Action::make('downloadExcel')
                    ->label(__('academic_dashboard.actions.download_excel'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->size('sm')
                    ->action(fn (): StreamedResponse => app(AcademicDashboardService::class)->exportTab(
                        AcademicDashboardService::TAB_AKM_UNIT,
                        $this->filters,
                    )),
            ])
            ->columns([
                TextColumn::make('unit_label')
                    ->label(__('academic_dashboard.tables.akm_unit.unit'))
                    ->wrapHeader()
                    ->weight(static fn (array $record): string => ((int) ($record['level'] ?? 2)) <= 1 ? 'bold' : 'normal')
                    ->extraCellAttributes(static fn (array $record): array => match ((int) ($record['level'] ?? 0)) {
                        1 => ['class' => 'beranda-indent-1'],
                        2 => ['class' => 'beranda-indent-2'],
                        default => [],
                    }),

                TextColumn::make('total')
                    ->label(__('academic_dashboard.tables.akm_unit.total'))
                    ->wrapHeader()
                    ->numeric()
                    ->weight(static fn (array $record): string => ((int) ($record['level'] ?? 2)) <= 1 ? 'bold' : 'semibold')
                    ->alignEnd(),

                ColumnGroup::make(__('academic_dashboard.tables.akm_unit.group_status'), [
                    TextColumn::make('a')
                        ->label(__('academic_dashboard.status.code_a'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                    TextColumn::make('c')
                        ->label(__('academic_dashboard.status.code_c'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                    TextColumn::make('g')
                        ->label(__('academic_dashboard.status.code_g'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                    TextColumn::make('km')
                        ->label(__('academic_dashboard.status.code_km'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                    TextColumn::make('n')
                        ->label(__('academic_dashboard.status.code_n'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                    TextColumn::make('u')
                        ->label(__('academic_dashboard.status.code_u'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                    TextColumn::make('non_akm')
                        ->label(__('academic_dashboard.status.non_akm'))
                        ->wrapHeader()
                        ->numeric()
                        ->alignEnd(),
                ])->alignCenter()->wrapHeader(),

                ColumnGroup::make(__('academic_dashboard.tables.akm_unit.group_average'), [
                    TextColumn::make('avg_sks')
                        ->label(__('academic_dashboard.tables.akm_unit.avg_sks'))
                        ->wrapHeader()
                        ->alignEnd(),
                    TextColumn::make('avg_ips')
                        ->label(__('academic_dashboard.tables.akm_unit.avg_ips'))
                        ->wrapHeader()
                        ->alignEnd(),
                    TextColumn::make('avg_ipk')
                        ->label(__('academic_dashboard.tables.akm_unit.avg_ipk'))
                        ->wrapHeader()
                        ->alignEnd(),
                ])->alignCenter()->wrapHeader(),
            ])
            ->contentFooter(fn (): View => $this->renderFooterCells());
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePayload(): array
    {
        return $this->payloadCache ??= app(AcademicDashboardService::class)->getAkmByUnitData($this->filters);
    }

    private function renderFooterCells(): View
    {
        $t = $this->resolvePayload()['totals'];

        return view('filament.academic.widgets.dashboard.table-footer-cells', [
            'cells' => [
                ['value' => (string) $t['unit_label'], 'align_class' => 'beranda-align-start'],
                ['value' => number_format((int) $t['total'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['a'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['c'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['g'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['km'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['n'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['u'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => number_format((int) $t['non_akm'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
            ],
        ]);
    }
}
