<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Services\Academic\AcademicDashboardService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Native Filament 5 2x2 KPI StatsOverviewWidget for SIM Akademik Beranda (/academic).
 */
class AcademicStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 6,
    ];

    public function getSectionContentComponent(): \Filament\Schemas\Components\Component
    {
        return parent::getSectionContentComponent()
            ->extraAttributes(['class' => 'beranda-kpi-widget']);
    }

    /**
     * Render the 4 KPI cards in a balanced 2x2 grid inside the left half of the top row.
     *
     * @return int|array<string, ?int>|null
     */
    protected function getColumns(): int|array|null
    {
        return [
            'default' => 1,
            'sm' => 2,
        ];
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $summary = app(AcademicDashboardService::class)->getKpiSummary($this->pageFilters ?? []);

        return [
            $this->buildStatCard($summary['active_students'], Heroicon::OutlinedUsers, 'primary'),
            $this->buildStatCard($summary['avg_ips'], Heroicon::OutlinedChartBarSquare, 'info'),
            $this->buildStatCard($summary['new_students'], Heroicon::OutlinedUserPlus, 'success'),
            $this->buildStatCard($summary['graduates'], Heroicon::OutlinedAcademicCap, 'warning'),
        ];
    }

    /**
     * @param  array<string, mixed>  $kpi
     */
    private function buildStatCard(array $kpi, Heroicon $icon, string $fallbackColor): Stat
    {
        $direction = (string) ($kpi['direction'] ?? 'flat');
        $descriptionIcon = match ($direction) {
            'up' => Heroicon::OutlinedArrowTrendingUp,
            'down' => Heroicon::OutlinedArrowTrendingDown,
            default => Heroicon::OutlinedMinus,
        };
        $color = match ($direction) {
            'up' => 'success',
            'down' => 'danger',
            default => $fallbackColor,
        };

        return Stat::make((string) ($kpi['label'] ?? '-'), (string) ($kpi['formatted_value'] ?? '0'))
            ->icon($icon)
            ->description((string) ($kpi['comparison_text'] ?? ''))
            ->descriptionIcon($descriptionIcon)
            ->color($color);
    }
}
