<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\Occupations\Pages;

use App\Filament\Academic\Clusters\BiodataReference\Resources\Occupations\OccupationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for occupations (Pekerjaan) under SIM Akademik Data Pelengkap > Biodata.
 */
class ManageOccupations extends ManageRecords
{
    protected static string $resource = OccupationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
