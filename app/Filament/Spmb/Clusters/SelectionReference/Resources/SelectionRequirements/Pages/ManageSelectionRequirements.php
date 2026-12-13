<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\Pages;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\SelectionRequirementResource;
use App\Models\Reference\RefSelectionRequirement;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Selection Requirement references (Syarat Seleksi).
 */
class ManageSelectionRequirements extends ManageRecords
{
    protected static string $resource = SelectionRequirementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.selection_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->using(static fn (array $data): RefSelectionRequirement => SelectionRequirementResource::createWithStageMappings($data)),
        ];
    }
}
