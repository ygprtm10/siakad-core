<?php

namespace App\Filament\Finance\Clusters;

use Filament\Clusters\Cluster;

/**
 * Groups tariff references in the finance panel.
 */
class TariffReferenceCluster extends Cluster
{
    protected static ?string $slug = 'tariff-references';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string
    {
        return __('finance.navigation.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.tariff_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): string
    {
        return static::getNavigationLabel();
    }
}
