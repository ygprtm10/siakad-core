<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Services\Academic\AcademicDashboardService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Pending academic status blockers ("Tanggungan Status Akademik") widget
 * for the right column of SIM Akademik Beranda (/academic).
 */
class AcademicActionItemsWidget extends Widget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 6,
    ];

    protected string $view = 'filament.academic.widgets.dashboard.action-items-widget';

    /**
     * Pre-compute all view data so the Blade template stays 100% logic-free (zero @php).
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $items = app(AcademicDashboardService::class)->getAcademicActionItems($this->pageFilters ?? []);
        $primaryItems = array_slice($items, 0, 3);
        $extraItems = array_slice($items, 3);
        $totalPending = array_sum(array_map(static fn (array $item): int => (int) ($item['count'] ?? 0), $items));

        return [
            'heading' => __('academic_dashboard.action_items.heading'),
            'subheading' => __('academic_dashboard.action_items.subheading'),
            'primaryItems' => $primaryItems,
            'extraItems' => $extraItems,
            'extraCount' => count($extraItems),
            'hasExtra' => count($extraItems) > 0,
            'totalPending' => $totalPending,
            'showMoreLabel' => __('academic_dashboard.action_items.show_more', ['count' => count($extraItems)]),
            'showLessLabel' => __('academic_dashboard.action_items.show_less'),
            'allClearLabel' => __('academic_dashboard.action_items.all_clear'),
        ];
    }
}
