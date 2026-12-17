<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping customizable report and official letter
 * templates (starting with Surat Keterangan Aktif) under Data Pelengkap > Template Laporan.
 */
class ReportTemplateCluster extends Cluster
{
    protected static ?string $slug = 'report-templates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 7;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.report_templates.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.report_templates.cluster_label');
    }
}
