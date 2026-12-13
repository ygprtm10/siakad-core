<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\Universities\Pages;

use App\Filament\Spmb\Clusters\EducationReference\Resources\Universities\UniversityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB University references (Perguruan Tinggi).
 */
class ManageUniversities extends ManageRecords
{
    protected static string $resource = UniversityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.education_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
