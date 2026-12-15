<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\UserRole;
use App\Models\Gate\AdminLoginLog;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 line chart widget visualizing daily user logins over the
 * last 30 days broken down by institutional role category.
 */
class AdminLoginTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('gate.admin_dashboard.chart.heading');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('gate.admin_dashboard.chart.description');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * Aggregate daily login event counts over the past 30 days grouped by role series.
     *
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $endDate = now()->endOfDay();
        $startDate = now()->subDays(29)->startOfDay();

        $dateKeys = [];
        $labels = [];

        for ($dayOffset = 0; $dayOffset < 30; $dayOffset++) {
            $day = $startDate->copy()->addDays($dayOffset);
            $dateKeys[] = $day->format('Y-m-d');
            $labels[] = $day->translatedFormat('d M');
        }

        $seriesKeys = [
            'student',
            'lecturer',
            'super_admin',
            'academic_admin',
            'finance_admin',
            'other',
        ];

        $countsBySeries = [];

        foreach ($seriesKeys as $seriesKey) {
            $countsBySeries[$seriesKey] = array_fill_keys($dateKeys, 0);
        }

        $logs = AdminLoginLog::query()
            ->with(['user.roles'])
            ->where('activity', 'login')
            ->whereBetween('logged_at', [$startDate, $endDate])
            ->get(['id', 'user_id', 'logged_at']);

        foreach ($logs as $log) {
            if ($log->logged_at === null) {
                continue;
            }

            $dayKey = $log->logged_at->format('Y-m-d');

            if (! array_key_exists($dayKey, $countsBySeries['other'])) {
                continue;
            }

            $bucket = $this->resolveRoleBucket($log);
            $countsBySeries[$bucket][$dayKey]++;
        }

        $palette = [
            'student' => '#3b82f6',
            'lecturer' => '#10b981',
            'super_admin' => '#f59e0b',
            'academic_admin' => '#6366f1',
            'finance_admin' => '#ec4899',
            'other' => '#6b7280',
        ];

        $datasets = [];

        foreach ($seriesKeys as $seriesKey) {
            $color = $palette[$seriesKey];

            $datasets[] = [
                'label' => __('gate.admin_dashboard.chart.series.'.$seriesKey),
                'data' => array_values($countsBySeries[$seriesKey]),
                'borderColor' => $color,
                'backgroundColor' => $color,
                'tension' => 0.3,
                'fill' => false,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }

    /**
     * Resolve the primary dashboard chart series bucket for a login log entry.
     */
    protected function resolveRoleBucket(AdminLoginLog $log): string
    {
        $roleNames = $log->user?->roles?->pluck('name')->all() ?? [];

        return match (true) {
            in_array(UserRole::SuperAdmin->value, $roleNames, true) => 'super_admin',
            in_array(UserRole::AcademicAdmin->value, $roleNames, true) => 'academic_admin',
            in_array(UserRole::FinanceAdmin->value, $roleNames, true) => 'finance_admin',
            in_array(UserRole::Lecturer->value, $roleNames, true) => 'lecturer',
            in_array(UserRole::Student->value, $roleNames, true) => 'student',
            default => 'other',
        };
    }
}
