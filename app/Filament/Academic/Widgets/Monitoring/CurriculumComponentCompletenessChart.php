<?php

namespace App\Filament\Academic\Widgets\Monitoring;

use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Reactive;

/**
 * Native Filament 5 horizontal bar ChartWidget displaying overall OBE component
 * completeness across all courses inside the Detail Kurikulum modal (Tab 2).
 */
class CurriculumComponentCompletenessChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    /**
     * Component labels (['MK ke CPL', 'CPMK', 'CPMK ke CPL', 'RPS', 'Rencana Evaluasi']).
     *
     * @var list<string>
     */
    #[Reactive]
    public array $labels = [];

    /**
     * Component completion percentages (0..100).
     *
     * @var list<float|int>
     */
    #[Reactive]
    public array $values = [];

    public function getHeading(): string|Htmlable|null
    {
        return __('curriculum_obe.modal.per_semester.charts.component_heading');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * Build horizontal bar dataset for the 5 curriculum-wide OBE components.
     *
     * @return array<string, mixed>
     */
    #[Unexposed]
    public function getData(): array
    {
        $labels = $this->labels !== []
            ? array_values($this->labels)
            : [
                __('curriculum_obe.modal.per_semester.components.mk_to_cpl'),
                __('curriculum_obe.modal.per_semester.components.cpmk'),
                __('curriculum_obe.modal.per_semester.components.cpmk_to_cpl'),
                __('curriculum_obe.modal.per_semester.components.rps'),
                __('curriculum_obe.modal.per_semester.components.eval_plan'),
            ];

        $values = $this->values !== []
            ? array_values($this->values)
            : array_fill(0, count($labels), 0);

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => __('curriculum_obe.modal.per_semester.charts.completeness_label'),
                    'data' => $values,
                    'backgroundColor' => '#2563EB',
                    'borderColor' => '#1D4ED8',
                    'borderWidth' => 1,
                    'borderRadius' => 4,
                    'barThickness' => 18,
                ],
            ],
        ];
    }

    /**
     * Configure horizontal bar layout (indexAxis: 'y') with 0..100% X-axis.
     *
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'min' => 0,
                    'max' => 100,
                    'ticks' => [
                        'stepSize' => 20,
                    ],
                ],
                'y' => [
                    'grid' => [
                        'display' => false,
                    ],
                ],
            ],
        ];
    }
}
