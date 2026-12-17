<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping all 8 SIM Akademik employee reference resources
 * under Data Pelengkap > Pegawai with left vertical sub-navigation.
 */
class EmployeeReferenceCluster extends Cluster
{
    protected static ?string $slug = 'employee-references';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 5;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.employee_references.cluster_label');
    }
}
