<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Provinces\Pages;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Provinces\ProvinceReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Province references (Provinsi).
 */
class ManageProvinceReferences extends ManageRecords
{
    protected static string $resource = ProvinceReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    $data['level'] = RegionLevel::Province->value;
                    $data['parent_id'] = null;
                    $data['country_code'] = 'IDN';

                    return $data;
                }),
        ];
    }
}
