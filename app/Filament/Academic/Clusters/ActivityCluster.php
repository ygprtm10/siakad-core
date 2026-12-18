<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping SIM Akademik (/academic) Portal > Kegiatan
 * (Kegiatan Akademik, Kalender Akademik, and Monitoring Kalender Akad.).
 */
class ActivityCluster extends Cluster
{
    protected static ?string $slug = 'activities';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 6;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.activities.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.activities.cluster_label');
    }
}
