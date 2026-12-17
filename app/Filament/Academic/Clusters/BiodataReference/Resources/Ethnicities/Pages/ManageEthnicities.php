<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\Ethnicities\Pages;

use App\Filament\Academic\Clusters\BiodataReference\Resources\Ethnicities\EthnicityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for ethnicities (Suku) under SIM Akademik Data Pelengkap > Biodata.
 */
class ManageEthnicities extends ManageRecords
{
    protected static string $resource = EthnicityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
