<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping the 4 canonical Region master reference
 * resources (Negara, Provinsi, Kota, Kecamatan) under Data Pelengkap > Wilayah.
 */
class RegionReferenceCluster extends Cluster
{
    protected static ?string $slug = 'region-references';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 6;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.region_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.region_references.cluster_label');
    }
}
