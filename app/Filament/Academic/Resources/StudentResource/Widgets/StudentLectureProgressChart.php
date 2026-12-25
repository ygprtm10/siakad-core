<?php

namespace App\Filament\Academic\Resources\StudentResource\Widgets;

use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 full-width area/line chart widget displaying student SKS Ambil
 * progression across semesters 0..15 alongside Warning (8..14) and DO (14..15) zone markers.
 */
class StudentLectureProgressChart extends ChartWidget
{
    public ?int $studentId = null;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('academic.study_progress.charts.lecture_progress.heading');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * Build Chart.js datasets for Perkuliahan Mahasiswa (SKS Ambil + Warning/DO zones).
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
        $lecture = $analytics['lecture_progress'];

        return [
            'labels' => $lecture['labels'],
            'datasets' => [
                [
                    'label' => __('academic.study_progress.charts.lecture_progress.sks_taken'),
                    'data' => $lecture['sks_taken'],
                    'borderColor' => '#0284C7',
                    'backgroundColor' => 'rgba(2, 132, 199, 0.22)',
                    'borderWidth' => 2,
                    'pointRadius' => 4,
                    'pointBackgroundColor' => '#0284C7',
                    'tension' => 0.25,
                    'fill' => true,
                    'spanGaps' => false,
                ],
                [
                    'label' => __('academic.study_progress.charts.lecture_progress.warning_zone'),
                    'data' => $lecture['warning_zone'],
                    'borderColor' => 'rgba(245, 158, 11, 0.55)',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.14)',
                    'borderWidth' => 1,
                    'borderDash' => [4, 4],
                    'pointRadius' => 0,
                    'fill' => true,
                    'spanGaps' => false,
                ],
                [
                    'label' => __('academic.study_progress.charts.lecture_progress.do_zone'),
                    'data' => $lecture['do_zone'],
                    'borderColor' => 'rgba(220, 38, 38, 0.55)',
                    'backgroundColor' => 'rgba(220, 38, 38, 0.16)',
                    'borderWidth' => 1,
                    'borderDash' => [4, 4],
                    'pointRadius' => 0,
                    'fill' => true,
                    'spanGaps' => false,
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
                        'text' => __('academic.study_progress.charts.lecture_progress.x_axis'),
                    ],
                ],
                'y' => [
                    'min' => 0,
                    'max' => 30,
                    'ticks' => [
                        'stepSize' => 5,
                    ],
                    'title' => [
                        'display' => true,
                        'text' => __('academic.study_progress.charts.lecture_progress.y_axis'),
                    ],
                ],
            ],
        ];
    }
}
