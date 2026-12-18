<?php

namespace App\Filament\Academic\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Cluster grouping the 3 SIM Akademik service questionnaire resources
 * under Setting > Kuesioner Layanan with left vertical sub-navigation.
 */
class ServiceQuestionnaireCluster extends Cluster
{
    protected static ?string $slug = 'service-questionnaires';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 3;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.setting');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.service_questionnaires.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('academic.service_questionnaires.cluster_label');
    }
}
