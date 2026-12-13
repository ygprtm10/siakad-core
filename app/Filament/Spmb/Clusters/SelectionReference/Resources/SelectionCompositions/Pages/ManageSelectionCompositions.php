<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionCompositions\Pages;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionCompositions\SelectionCompositionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Selection Composition references (Komposisi Seleksi).
 */
class ManageSelectionCompositions extends ManageRecords
{
    protected static string $resource = SelectionCompositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.selection_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
