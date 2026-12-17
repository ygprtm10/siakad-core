<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping all 4 SIM Akademik student reference resources
 * under Data Pelengkap > Mahasiswa with left vertical sub-navigation.
 */
class StudentReferenceCluster extends Cluster
{
    protected static ?string $slug = 'student-references';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 4;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.student_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.student_references.cluster_label');
    }
}
