<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Countries\Pages;

use App\Filament\Academic\Clusters\RegionReference\Resources\Countries\CountryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for canonical Country references (Daftar Negara).
 */
class ManageCountries extends ManageRecords
{
    protected static string $resource = CountryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
