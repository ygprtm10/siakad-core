<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Cities\Pages;

use App\Filament\Academic\Clusters\RegionReference\Resources\Cities\CityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for canonical City/Regency references (Daftar Kota).
 */
class ManageCities extends ManageRecords
{
    protected static string $resource = CityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $provinceFilter = $this->tableFilters['ref_province_id']['value'] ?? null;

                    if (filled($provinceFilter)) {
                        return [
                            'ref_province_id' => (int) $provinceFilter,
                        ];
                    }

                    return [];
                }),
        ];
    }
}
