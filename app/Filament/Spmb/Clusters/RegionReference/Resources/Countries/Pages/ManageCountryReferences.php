<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Countries\Pages;

use App\Filament\Spmb\Clusters\RegionReference\Resources\Countries\CountryReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Country references (Negara).
 */
class ManageCountryReferences extends ManageRecords
{
    protected static string $resource = CountryReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
