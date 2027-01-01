<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Services\Academic\AcademicDashboardService;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Reactive;

/**
 * Tab 2 (AKM Unit/Prodi): Horizontal 6-series stacked bar chart per Faculty or Study Program.
 */
class AkmByUnitChartWidget extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected ?string $pollingInterval = null;

    /**
     * @var array<string, mixed>
     */
    #[Reactive]
    public array $filters = [];

    public function getHeading(): string|Htmlable|null
    {
        $data = app(AcademicDashboardService::class)->getAkmByUnitData($this->filters);

        return (string) ($data['chart_title'] ?? __('academic_dashboard.charts.akm_by_faculty'));
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    #[Unexposed]
    public function getData(): array
    {
        $data = app(AcademicDashboardService::class)->getAkmByUnitData($this->filters);

        return [
            'labels' => $data['chart_labels'],
            'datasets' => $data['chart_datasets'],
        ];
    }

    protected function getMaxHeight(): ?string
    {
        $data = app(AcademicDashboardService::class)->getAkmByUnitData($this->filters);

        return app(AcademicDashboardService::class)->resolveChartHeightPx(count($data['chart_labels'])).'px';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'responsive' => true,
            'maintainAspectRatio' => false,
            'datasets' => [
                'bar' => [
                    'barThickness' => 28,
                    'maxBarThickness' => 32,
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => [
                        'boxWidth' => 12,
                        'padding' => 14,
                        'usePointStyle' => true,
                        'color' => '#94a3b8',
                    ],
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'grid' => [
                        'color' => 'rgba(148, 163, 184, 0.2)',
                    ],
                    'ticks' => [
                        'color' => '#94a3b8',
                        'precision' => 0,
                    ],
                ],
                'y' => [
                    'stacked' => true,
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'color' => '#94a3b8',
                    ],
                ],
            ],
        ];
    }
}
