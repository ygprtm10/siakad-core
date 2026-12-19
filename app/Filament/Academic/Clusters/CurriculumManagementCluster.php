<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping SIM Akademik (/academic) Perkuliahan > Manajemen Kurikulum.
 *
 * TODO (Deferred Sibling Submenus):
 * - Kurikulum Prodi
 * - Template Evaluasi
 * - Manajemen Capaian
 * - Set Grup MK Wajib Pilihan
 * - Tahun Kurikulum
 */
class CurriculumManagementCluster extends Cluster
{
    protected static ?string $slug = 'curriculum-management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.curriculum_management.cluster_label');
    }
}
