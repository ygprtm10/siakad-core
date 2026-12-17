<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\FunctionalPositions\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\FunctionalPositions\FunctionalPositionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for functional positions (Jabatan Fungsional) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ManageFunctionalPositions extends ManageRecords
{
    protected static string $resource = FunctionalPositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(fn (): array => [
                    'ref_employee_type_id' => filled($this->tableFilters['ref_employee_type_id']['value'] ?? null)
                        ? (int) $this->tableFilters['ref_employee_type_id']['value']
                        : null,
                    'max_credits' => 0,
                ]),
        ];
    }
}
