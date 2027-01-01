<?php

namespace App\Filament\Academic\Widgets\Dashboard;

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
 * Tab 5 (Lulusan): Hierarchical Filament 5 TableWidget displaying graduate counts,
 * non-zero IPK Min/Rata-rata/Maks, average study years, Total footer, and Excel export.
 */
class GraduatesTableWidget extends TableWidget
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
            ->heading(__('academic_dashboard.tables.graduates.heading'))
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
                        AcademicDashboardService::TAB_GRADUATES,
                        $this->filters,
                    )),
            ])
            ->columns([
                TextColumn::make('unit_label')
                    ->label(__('academic_dashboard.tables.graduates.program'))
                    ->wrapHeader()
                    ->weight(static fn (array $record): string => ((int) ($record['level'] ?? 2)) <= 1 ? 'bold' : 'normal')
                    ->extraCellAttributes(static fn (array $record): array => match ((int) ($record['level'] ?? 0)) {
                        1 => ['class' => 'beranda-indent-1'],
                        2 => ['class' => 'beranda-indent-2'],
                        default => [],
                    }),

                TextColumn::make('graduate_count')
                    ->label(__('academic_dashboard.tables.graduates.graduate_count'))
                    ->wrapHeader()
                    ->numeric()
                    ->weight(static fn (array $record): string => ((int) ($record['level'] ?? 2)) <= 1 ? 'bold' : 'semibold')
                    ->alignEnd(),

                ColumnGroup::make(__('academic_dashboard.tables.graduates.group_gpa'), [
                    TextColumn::make('gpa_min')
                        ->label(__('academic_dashboard.tables.graduates.gpa_min'))
                        ->wrapHeader()
                        ->alignEnd(),
                    TextColumn::make('gpa_avg')
                        ->label(__('academic_dashboard.tables.graduates.gpa_avg'))
                        ->wrapHeader()
                        ->alignEnd(),
                    TextColumn::make('gpa_max')
                        ->label(__('academic_dashboard.tables.graduates.gpa_max'))
                        ->wrapHeader()
                        ->alignEnd(),
                ])->alignCenter()->wrapHeader(),

                TextColumn::make('avg_study_years')
                    ->label(__('academic_dashboard.tables.graduates.avg_study_years'))
                    ->wrapHeader()
                    ->alignEnd(),
            ])
            ->contentFooter(fn (): View => $this->renderFooterCells());
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePayload(): array
    {
        return $this->payloadCache ??= app(AcademicDashboardService::class)->getGraduatesData($this->filters);
    }

    private function renderFooterCells(): View
    {
        $t = $this->resolvePayload()['totals'];

        return view('filament.academic.widgets.dashboard.table-footer-cells', [
            'cells' => [
                ['value' => (string) $t['unit_label'], 'align_class' => 'beranda-align-start'],
                ['value' => number_format((int) $t['graduate_count'], 0, ',', '.'), 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
                ['value' => '', 'align_class' => 'beranda-align-end'],
            ],
        ]);
    }
}
