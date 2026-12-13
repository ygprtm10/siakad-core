<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\Occupations\Pages;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\Occupations\OccupationReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Occupation references (Pekerjaan).
 */
class ManageOccupationReferences extends ManageRecords
{
    protected static string $resource = OccupationReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
