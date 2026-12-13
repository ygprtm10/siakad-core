<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Districts\Pages;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Districts\DistrictReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB District references (Kecamatan).
 */
class ManageDistrictReferences extends ManageRecords
{
    protected static string $resource = DistrictReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $regionFilter = $this->tableFilters['region'] ?? [];
                    $defaults = [];

                    if (filled($regionFilter['province_id'] ?? null)) {
                        $defaults['province_id'] = (int) $regionFilter['province_id'];
                    }

                    if (filled($regionFilter['parent_id'] ?? null)) {
                        $defaults['parent_id'] = (int) $regionFilter['parent_id'];
                    }

                    return $defaults;
                })
                ->mutateDataUsing(static function (array $data): array {
                    $data['level'] = RegionLevel::District->value;
                    $data['country_code'] = 'IDN';

                    return $data;
                }),
        ];
    }
}
