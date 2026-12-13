<?php

namespace App\Filament\Spmb\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 Cluster grouping the 6 SPMB Selection master reference
 * resources under Referensi -> Seleksi with left vertical cluster sub-navigation.
 */
class SelectionReferenceCluster extends Cluster
{
    protected static ?string $slug = 'selection-references';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('spmb.selection_references.cluster_label');
    }
}
