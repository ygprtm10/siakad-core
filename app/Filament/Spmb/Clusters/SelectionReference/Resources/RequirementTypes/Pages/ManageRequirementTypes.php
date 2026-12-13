<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\RequirementTypes\Pages;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\RequirementTypes\RequirementTypeResource;
use Filament\Resources\Pages\ManageRecords;

/**
 * Modal management page for system-locked SPMB Requirement Type constants (Jenis Syarat).
 */
class ManageRequirementTypes extends ManageRecords
{
    protected static string $resource = RequirementTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
