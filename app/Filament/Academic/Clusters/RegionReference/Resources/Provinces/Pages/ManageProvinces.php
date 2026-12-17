<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Provinces\Pages;

use App\Filament\Academic\Clusters\RegionReference\Resources\Provinces\ProvinceResource;
use App\Models\Reference\RefCountry;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for canonical Province references (Daftar Propinsi).
 */
class ManageProvinces extends ManageRecords
{
    protected static string $resource = ProvinceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    if (! filled($data['ref_country_id'] ?? null)) {
                        $defaultCountryId = RefCountry::query()
                            ->where('code', 'IDN')
                            ->value('id');

                        if ($defaultCountryId !== null) {
                            $data['ref_country_id'] = (int) $defaultCountryId;
                        }
                    }

                    return $data;
                }),
        ];
    }
}
