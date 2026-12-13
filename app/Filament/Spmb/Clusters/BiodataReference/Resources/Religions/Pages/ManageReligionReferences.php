<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\Pages;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\ReligionReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Religion references (Agama).
 */
class ManageReligionReferences extends ManageRecords
{
    protected static string $resource = ReligionReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.biodata_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    $data['is_active'] = true;

                    return $data;
                }),
        ];
    }
}
