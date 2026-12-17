<?php

namespace App\Filament\Finance\Clusters\ComplementaryReference\Resources\Partners\Pages;

use App\Filament\Finance\Clusters\ComplementaryReference\Resources\Partners\PartnerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Provides modal actions for managing finance partners.
 */
class ManagePartners extends ManageRecords
{
    protected static string $resource = PartnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('finance.complementary_references.partners.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
