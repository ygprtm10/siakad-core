<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\IncomeBrackets\Pages;

use App\Filament\Academic\Clusters\BiodataReference\Resources\IncomeBrackets\IncomeBracketResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for income brackets (Penghasilan) under SIM Akademik Data Pelengkap > Biodata.
 */
class ManageIncomeBrackets extends ManageRecords
{
    protected static string $resource = IncomeBracketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
