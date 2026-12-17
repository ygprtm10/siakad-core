<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\ResidenceTypes\Pages;

use App\Filament\Academic\Clusters\StudentReference\Resources\ResidenceTypes\ResidenceTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for student residence types (Jenis Tinggal) under SIM Akademik Data Pelengkap > Mahasiswa.
 */
class ManageResidenceTypes extends ManageRecords
{
    protected static string $resource = ResidenceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.student_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
