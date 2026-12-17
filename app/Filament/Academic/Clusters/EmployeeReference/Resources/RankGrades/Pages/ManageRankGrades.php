<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\RankGrades\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\RankGrades\RankGradeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for employee rank grades (Golongan/Pangkat) under SIM Akademik Data Pelengkap > Pegawai.
 */
class ManageRankGrades extends ManageRecords
{
    protected static string $resource = RankGradeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
