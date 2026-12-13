<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\AlmamaterSizes\Pages;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\AlmamaterSizes\AlmamaterSizeReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Almamater Size references (Jas Almamater).
 */
class ManageAlmamaterSizeReferences extends ManageRecords
{
    protected static string $resource = AlmamaterSizeReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
