<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\HonorRateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

/**
 * List page for honorarium rate schedules (Daftar Tarif Honor) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ListHonorRates extends ListRecords
{
    protected static string $resource = HonorRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
