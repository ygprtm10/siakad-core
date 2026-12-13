<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Regencies\Pages;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Regencies\RegencyReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB City/Regency references (Kota/Kabupaten).
 */
class ManageRegencyReferences extends ManageRecords
{
    protected static string $resource = RegencyReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.region_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $provinceId = $this->tableFilters['parent_id']['value'] ?? null;

                    return filled($provinceId)
                        ? ['parent_id' => (int) $provinceId, 'is_dtpk' => false]
                        : ['is_dtpk' => false];
                })
                ->mutateDataUsing(static function (array $data): array {
                    $data['level'] = RegionLevel::Regency->value;
                    $data['country_code'] = 'IDN';
                    $data['is_dtpk'] = (bool) ($data['is_dtpk'] ?? false);

                    return $data;
                }),
        ];
    }
}
