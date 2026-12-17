<?php

namespace App\Filament\Finance\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Native Filament 5 Cluster grouping the 2 SIM Keuangan Payment master reference
 * resources under Referensi -> Pembayaran with left vertical cluster sub-navigation.
 */
class PaymentReferenceCluster extends Cluster
{
    protected static ?string $slug = 'payment-references';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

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
        return __('finance.payment_references.cluster_label');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('finance.payment_references.cluster_label');
    }
}
