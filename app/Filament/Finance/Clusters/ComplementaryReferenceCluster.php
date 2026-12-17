<?php

namespace App\Filament\Finance\Clusters;

use Filament\Clusters\Cluster;

/**
 * Groups academic rules and partner references in the finance panel.
 */
class ComplementaryReferenceCluster extends Cluster
{
    protected static ?string $slug = 'complementary-references';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string
    {
        return __('finance.navigation.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.complementary_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): string
    {
        return static::getNavigationLabel();
    }
}
