<?php

namespace App\Filament\Academic\Resources\StudentResource\Widgets;

use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 line chart widget displaying IPS, IPK, and IPK Lulus trends
 * per semester against the horizontal minimum GPA threshold line (default 2,00).
 */
class StudentGpaProgressChart extends ChartWidget
{
    public ?int $studentId = null;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('academic.study_progress.charts.gpa_progress.heading');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * Build Chart.js datasets for IPS, IPK, IPK Lulus, and IP Min threshold line.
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
        $gpa = $analytics['gpa_progress'];
        $minGpaLabel = number_format((float) $gpa['min_gpa'], 2, ',', '.');

        return [
            'labels' => $gpa['labels'],
            'datasets' => [
                [
                    'label' => __('academic.study_progress.charts.gpa_progress.ips'),
                    'data' => $gpa['ips'],
                    'borderColor' => '#0284C7',
                    'backgroundColor' => '#0284C7',
                    'borderWidth' => 2,
                    'pointRadius' => 4,
                    'tension' => 0.2,
                    'fill' => false,
                ],
                [
                    'label' => __('academic.study_progress.charts.gpa_progress.ipk'),
                    'data' => $gpa['ipk'],
                    'borderColor' => '#16A34A',
                    'backgroundColor' => '#16A34A',
                    'borderWidth' => 2,
                    'pointRadius' => 4,
                    'tension' => 0.2,
                    'fill' => false,
                ],
                [
                    'label' => __('academic.study_progress.charts.gpa_progress.ipk_lulus'),
                    'data' => $gpa['ipk_lulus'],
                    'borderColor' => '#D97706',
                    'backgroundColor' => '#D97706',
                    'borderWidth' => 2,
                    'pointRadius' => 3,
                    'tension' => 0.2,
                    'fill' => false,
                ],
                [
                    'label' => __('academic.study_progress.charts.gpa_progress.min_gpa', ['gpa' => $minGpaLabel]),
                    'data' => $gpa['min_gpa_series'],
                    'borderColor' => '#DC2626',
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
     * Configure Chart.js 0..4 GPA scale and legend options.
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
                        'text' => __('academic.study_progress.charts.gpa_progress.x_axis'),
                    ],
                ],
                'y' => [
                    'min' => 0,
                    'max' => 4,
                    'ticks' => [
                        'stepSize' => 0.5,
                    ],
                    'title' => [
                        'display' => true,
                        'text' => __('academic.study_progress.charts.gpa_progress.y_axis'),
                    ],
                ],
            ],
        ];
    }
}
