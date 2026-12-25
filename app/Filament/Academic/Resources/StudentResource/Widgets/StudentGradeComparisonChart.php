<?php

namespace App\Filament\Academic\Resources\StudentResource\Widgets;

use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 doughnut chart widget breaking down total earned SKS by grade letter
 * (A, B, C, D, E), gracefully falling back to "- : 0 SKS" when no graded courses exist yet.
 */
class StudentGradeComparisonChart extends ChartWidget
{
    public ?int $studentId = null;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('academic.study_progress.charts.grade_comparison.heading');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * Build Chart.js doughnut dataset grouped by grade letter.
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
        $comparison = $analytics['grade_comparison'];

        if (! ($comparison['has_grades'] ?? false)) {
            return [
                'labels' => [__('academic.study_progress.charts.grade_comparison.empty_label')],
                'datasets' => [
                    [
                        'data' => [0],
                        'backgroundColor' => ['#94A3B8'],
                        'borderColor' => ['#FFFFFF'],
                        'borderWidth' => 2,
                    ],
                ],
            ];
        }

        $palette = [
            'A' => '#16A34A',
            'B' => '#0284C7',
            'C' => '#F59E0B',
            'D' => '#EA580C',
            'E' => '#DC2626',
        ];

        $labels = [];
        $values = [];
        $colors = [];

        foreach ($comparison['by_letter'] as $letter => $credits) {
            $labels[] = __('academic.study_progress.charts.grade_comparison.slice_label', [
                'grade' => $letter,
                'credits' => (int) $credits,
            ]);
            $values[] = (int) $credits;
            $colors[] = $palette[$letter] ?? '#64748B';
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'data' => $values,
                    'backgroundColor' => $colors,
                    'borderColor' => array_fill(0, count($values), '#FFFFFF'),
                    'borderWidth' => 2,
                ],
            ],
        ];
    }

    /**
     * Configure Chart.js legend options.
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
        ];
    }
}
