<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping all 5 SIM Akademik biodata reference resources
 * under Data Pelengkap > Biodata with left vertical sub-navigation.
 */
class BiodataReferenceCluster extends Cluster
{
    protected static ?string $slug = 'biodata-references';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 3;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.biodata_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.biodata_references.cluster_label');
    }
}
