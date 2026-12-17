<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeActiveStatuses\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeActiveStatuses\EmployeeActiveStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for employee active statuses (Status Keaktifan) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ManageEmployeeActiveStatuses extends ManageRecords
{
    protected static string $resource = EmployeeActiveStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
