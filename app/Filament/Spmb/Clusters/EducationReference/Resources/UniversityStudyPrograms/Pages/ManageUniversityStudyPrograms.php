<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\UniversityStudyPrograms\Pages;

use App\Filament\Spmb\Clusters\EducationReference\Resources\UniversityStudyPrograms\UniversityStudyProgramResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB University Study Program references (Prodi Perguruan Tinggi).
 */
class ManageUniversityStudyPrograms extends ManageRecords
{
    protected static string $resource = UniversityStudyProgramResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.education_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $universityId = $this->tableFilters['ref_university_id']['value'] ?? null;

                    return filled($universityId)
                        ? ['ref_university_id' => (int) $universityId]
                        : [];
                }),
        ];
    }
}
