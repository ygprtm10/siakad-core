<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes\Pages;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes\SelectionTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Selection Type references (Jenis Seleksi).
 */
class ManageSelectionTypes extends ManageRecords
{
    protected static string $resource = SelectionTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.selection_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
