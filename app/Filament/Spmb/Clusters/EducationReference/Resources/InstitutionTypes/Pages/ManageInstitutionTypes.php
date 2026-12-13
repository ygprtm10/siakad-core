<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\InstitutionTypes\Pages;

use App\Filament\Spmb\Clusters\EducationReference\Resources\InstitutionTypes\InstitutionTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Institution Type references (Jenis Institusi).
 */
class ManageInstitutionTypes extends ManageRecords
{
    protected static string $resource = InstitutionTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.education_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $levelId = $this->tableFilters['ref_education_level_id']['value'] ?? null;

                    return filled($levelId)
                        ? ['ref_education_level_id' => (int) $levelId]
                        : [];
                }),
        ];
    }
}
