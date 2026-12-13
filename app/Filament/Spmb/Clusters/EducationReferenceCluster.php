<?php

namespace App\Filament\Spmb\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 Cluster grouping the 4 SPMB Education master reference
 * resources under Referensi -> Pendidikan with left vertical cluster sub-navigation.
 */
class EducationReferenceCluster extends Cluster
{
    protected static ?string $slug = 'education-references';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 3;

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
        return __('spmb.education_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('spmb.education_references.cluster_label');
    }
}
