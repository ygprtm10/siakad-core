<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ReferralWebsites\Pages;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ReferralWebsites\ReferralWebsiteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Referral Websites (Referensi Website).
 */
class ManageReferralWebsites extends ManageRecords
{
    protected static string $resource = ReferralWebsiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.complementary_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
