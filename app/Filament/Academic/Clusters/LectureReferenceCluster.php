<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping all 11 SIM Akademik lecture reference resources
 * under Data Pelengkap > Perkuliahan with left vertical sub-navigation.
 */
class LectureReferenceCluster extends Cluster
{
    protected static ?string $slug = 'lecture-references';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 2;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.lecture_references.cluster_label');
    }
}
