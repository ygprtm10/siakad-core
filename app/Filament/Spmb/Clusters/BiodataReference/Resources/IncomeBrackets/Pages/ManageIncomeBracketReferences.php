<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\IncomeBrackets\Pages;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\IncomeBrackets\IncomeBracketReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Income Bracket references (Penghasilan).
 */
class ManageIncomeBracketReferences extends ManageRecords
{
    protected static string $resource = IncomeBracketReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
