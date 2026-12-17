<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeTypes\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeTypes\EmployeeTypeResource;
use App\Models\Reference\RefEmployeeType;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for employee types (Jenis Pegawai) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ManageEmployeeTypes extends ManageRecords
{
    protected static string $resource = EmployeeTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(fn (): array => [
                    'position_type' => filled($this->tableFilters['position_type']['value'] ?? null)
                        ? (string) $this->tableFilters['position_type']['value']
                        : RefEmployeeType::POSITION_TYPE_LECTURER,
                ]),
        ];
    }
}
