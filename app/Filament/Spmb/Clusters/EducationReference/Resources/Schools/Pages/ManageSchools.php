<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\Schools\Pages;

use App\Filament\Spmb\Clusters\EducationReference\Resources\Schools\SchoolResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Origin School references (Sekolah).
 */
class ManageSchools extends ManageRecords
{
    protected static string $resource = SchoolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.education_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->modalHeading(__('spmb.education_references.schools.modal_heading'))
                ->modalWidth('4xl')
                ->fillForm(function (): array {
                    $regionFilter = $this->tableFilters['region'] ?? [];
                    $defaults = ['school_type' => 'SMA'];

                    if (filled($regionFilter['province_id'] ?? null)) {
                        $defaults['province_id'] = (string) $regionFilter['province_id'];
                    }

                    if (filled($regionFilter['regency_id'] ?? null)) {
                        $defaults['regency_id'] = (string) $regionFilter['regency_id'];
                    }

                    return $defaults;
                }),
        ];
    }
}
