<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\Referrers\Pages;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\Referrers\ReferrerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Admission Referrers (Pemberi Rekomendasi).
 */
class ManageReferrers extends ManageRecords
{
    protected static string $resource = ReferrerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.complementary_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
