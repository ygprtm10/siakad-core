<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\Religions\Pages;

use App\Filament\Academic\Clusters\BiodataReference\Resources\Religions\ReligionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for religions (Agama) under SIM Akademik Data Pelengkap > Biodata.
 */
class ManageReligions extends ManageRecords
{
    protected static string $resource = ReligionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
