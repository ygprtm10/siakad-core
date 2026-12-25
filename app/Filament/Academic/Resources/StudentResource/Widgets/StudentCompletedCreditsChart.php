<?php

namespace App\Filament\Academic\Resources\StudentResource\Widgets;

use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 pie chart widget comparing Passed Credits (Lulus) vs
 * Remaining Credits (Belum Lulus) toward the graduation SKS requirement.
 */
class StudentCompletedCreditsChart extends ChartWidget
{
    public ?int $studentId = null;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('academic.study_progress.charts.completed_credits.heading');
    }

    protected function getType(): string
    {
        return 'pie';
    }

    /**
     * Build Chart.js pie dataset for Lulus vs Belum Lulus credits.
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
        $completed = $analytics['completed_credits'];

        $passedSks = (int) $completed['passed_sks'];
        $remainingSks = (int) $completed['remaining_sks'];

        return [
            'labels' => [
                __('academic.study_progress.charts.completed_credits.passed', ['credits' => $passedSks]),
                __('academic.study_progress.charts.completed_credits.remaining', ['credits' => $remainingSks]),
            ],
            'datasets' => [
                [
                    'data' => [$passedSks, $remainingSks],
                    'backgroundColor' => ['#16A34A', '#991B1B'],
                    'borderColor' => ['#FFFFFF', '#FFFFFF'],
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
