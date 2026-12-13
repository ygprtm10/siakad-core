<?php

namespace App\Filament\Spmb\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 Cluster grouping the 4 SPMB Registration master reference
 * resources under Referensi -> Pendaftaran with left vertical cluster sub-navigation.
 */
class RegistrationReferenceCluster extends Cluster
{
    protected static ?string $slug = 'registration-references';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 1;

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
        return __('spmb.registration_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('spmb.registration_references.cluster_label');
    }
}
