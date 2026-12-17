<?php

namespace App\Filament\Finance\Clusters;

use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;

class VoucherReferenceCluster extends Cluster
{
    protected static ?string $slug = 'voucher-references';

    protected static ?int $navigationSort = 6;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('finance.navigation.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('vouchers.label');
    }

    public static function getClusterBreadcrumb(): string
    {
        return static::getNavigationLabel();
    }
}
