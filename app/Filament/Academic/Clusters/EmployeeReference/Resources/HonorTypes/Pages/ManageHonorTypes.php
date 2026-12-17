<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorTypes\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorTypes\HonorTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for honorarium types (Jenis Honor) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ManageHonorTypes extends ManageRecords
{
    protected static string $resource = HonorTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
