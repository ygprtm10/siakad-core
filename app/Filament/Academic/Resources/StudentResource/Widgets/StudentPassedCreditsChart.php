<?php

namespace App\Filament\Academic\Resources\StudentResource\Widgets;

use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 line chart widget displaying cumulative passed credits (SKS Lulus)
 * per semester against the dashed graduation threshold line (default 145 SKS).
 */
class StudentPassedCreditsChart extends ChartWidget
{
    public ?int $studentId = null;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('academic.study_progress.charts.passed_credits.heading');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * Build Chart.js datasets for cumulative SKS Lulus vs Batas Lulus.
     *
     * @return array<string, mixed>
     */
    #[Unexposed]
    public function getData(): array
    {
        $student = $this->studentId !== null
            ? Student::query()->withoutUnitScope()->find($this->studentId)
            : null;

        if (! $student instanceof Student) {
            return [
                'datasets' => [],
                'labels' => [],
            ];
        }

        $analytics = app(StudentAcademicProgressService::class)->buildProgressAnalytics($student);
        $passed = $analytics['passed_credits'];

        return [
            'labels' => $passed['labels'],
            'datasets' => [
                [
                    'label' => __('academic.study_progress.charts.passed_credits.series'),
                    'data' => $passed['cumulative_passed_sks'],
                    'borderColor' => '#0284C7',
                    'backgroundColor' => 'rgba(2, 132, 199, 0.16)',
                    'borderWidth' => 2,
                    'pointRadius' => 4,
                    'pointBackgroundColor' => '#0284C7',
                    'tension' => 0.2,
                    'fill' => true,
                ],
                [
                    'label' => __('academic.study_progress.charts.passed_credits.threshold', [
                        'credits' => (int) $passed['graduation_threshold'],
                    ]),
                    'data' => $passed['threshold_series'],
                    'borderColor' => '#16A34A',
                    'backgroundColor' => 'transparent',
                    'borderWidth' => 2,
                    'borderDash' => [5, 5],
                    'pointRadius' => 0,
                    'fill' => false,
                ],
            ],
        ];
    }

    /**
     * Configure Chart.js axes and legend options.
     *
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => __('academic.study_progress.charts.passed_credits.x_axis'),
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'suggestedMax' => 160,
                    'title' => [
                        'display' => true,
                        'text' => __('academic.study_progress.charts.passed_credits.y_axis'),
                    ],
                ],
            ],
        ];
    }
}
