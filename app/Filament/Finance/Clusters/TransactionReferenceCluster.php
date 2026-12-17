<?php

namespace App\Filament\Finance\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 Cluster grouping the 4 SIM Keuangan Transaction master reference
 * resources under Referensi -> Transaksi with left vertical cluster sub-navigation.
 */
class TransactionReferenceCluster extends Cluster
{
    protected static ?string $slug = 'transaction-references';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 1;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('finance.navigation.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.transaction_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('finance.transaction_references.cluster_label');
    }
}
