<?php

namespace App\Filament\Academic\Widgets\Monitoring;

use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Reactive;

/**
 * Native Filament 5 vertical bar + threshold-line ChartWidget displaying
 * OBE readiness percentage per semester inside the Detail Kurikulum modal (Tab 2).
 */
class CurriculumReadinessPerSemesterChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    /**
     * Semester X-axis labels (e.g. ['Smt 1', 'Smt 2', ...]).
     *
     * @var list<string>
     */
    #[Reactive]
    public array $labels = [];

    /**
     * Readiness percentages for semesters currently running (0 for non-running slots).
     *
     * @var list<float|int>
     */
    #[Reactive]
    public array $runningValues = [];

    /**
     * Readiness percentages for semesters not running this period (0 for running slots).
     *
     * @var list<float|int>
     */
    #[Reactive]
    public array $inactiveValues = [];

    /**
     * Constant 80% OBE readiness threshold line values matching labels length.
     *
     * @var list<float|int>
     */
    #[Reactive]
    public array $thresholdValues = [];

    public function getHeading(): string|Htmlable|null
    {
        return __('curriculum_obe.modal.per_semester.charts.readiness_heading');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * Build Chart.js datasets: running bars, inactive bars, and dashed 80% threshold line.
     *
     * @return array<string, mixed>
     */
    #[Unexposed]
    public function getData(): array
    {
        $labels = $this->labels !== [] ? array_values($this->labels) : ['Smt 1'];
        $count = count($labels);

        $running = $this->runningValues !== []
            ? array_values($this->runningValues)
            : array_fill(0, $count, 0);

        $inactive = $this->inactiveValues !== []
            ? array_values($this->inactiveValues)
            : array_fill(0, $count, 0);

        $threshold = $this->thresholdValues !== []
            ? array_values($this->thresholdValues)
            : array_fill(0, $count, 80);

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => __('curriculum_obe.modal.per_semester.charts.running_label'),
                    'data' => $running,
                    'backgroundColor' => '#2563EB',
                    'borderColor' => '#1D4ED8',
                    'borderWidth' => 1,
                    'borderRadius' => 4,
                    'barPercentage' => 0.65,
                    'categoryPercentage' => 0.72,
                    'order' => 2,
                ],
                [
                    'label' => __('curriculum_obe.modal.per_semester.charts.inactive_label'),
                    'data' => $inactive,
                    'backgroundColor' => '#93C5FD',
                    'borderColor' => '#60A5FA',
                    'borderWidth' => 1,
                    'borderRadius' => 4,
                    'barPercentage' => 0.65,
                    'categoryPercentage' => 0.72,
                    'order' => 2,
                ],
                [
                    'type' => 'line',
                    'label' => __('curriculum_obe.modal.per_semester.charts.threshold_label'),
                    'data' => $threshold,
                    'borderColor' => '#475569',
                    'backgroundColor' => 'transparent',
                    'borderWidth' => 2,
                    'borderDash' => [5, 5],
                    'pointRadius' => 0,
                    'pointHoverRadius' => 0,
                    'fill' => false,
                    'tension' => 0,
                    'order' => 1,
                ],
            ],
        ];
    }

    /**
     * Configure Chart.js 0%..100% scale, stacked X slots for clean single-bar-per-semester rendering,
     * and theme-aware legend/grid styling.
     *
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'grid' => [
                        'display' => false,
                    ],
                ],
                'y' => [
                    'stacked' => false,
                    'beginAtZero' => true,
                    'min' => 0,
                    'max' => 100,
                    'ticks' => [
                        'stepSize' => 20,
                    ],
                ],
            ],
        ];
    }
}
