<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\StructuralPositions\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\StructuralPositions\StructuralPositionResource;
use App\Models\Reference\RefStructuralPosition;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for structural positions (Jabatan Struktural) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ManageStructuralPositions extends ManageRecords
{
    protected static string $resource = StructuralPositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    $data['sort_order'] = RefStructuralPosition::nextSortOrder();

                    return $data;
                }),
        ];
    }
}
