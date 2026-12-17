<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\AlmamaterSizes\Pages;

use App\Filament\Academic\Clusters\BiodataReference\Resources\AlmamaterSizes\AlmamaterSizeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for almamater jacket sizes (Jas Almamater) under SIM Akademik Data Pelengkap > Biodata.
 */
class ManageAlmamaterSizes extends ManageRecords
{
    protected static string $resource = AlmamaterSizeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
