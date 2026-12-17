<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Districts\Pages;

use App\Filament\Academic\Clusters\RegionReference\Resources\Districts\DistrictResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for canonical District references (Daftar Kecamatan).
 */
class ManageDistricts extends ManageRecords
{
    protected static string $resource = DistrictResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $regionFilter = $this->tableFilters['region'] ?? [];
                    $defaults = [];

                    if (filled($regionFilter['ref_province_id'] ?? null)) {
                        $defaults['ref_province_id'] = (int) $regionFilter['ref_province_id'];
                    }

                    if (filled($regionFilter['ref_city_id'] ?? null)) {
                        $defaults['ref_city_id'] = (int) $regionFilter['ref_city_id'];
                    }

                    return $defaults;
                }),
        ];
    }
}
