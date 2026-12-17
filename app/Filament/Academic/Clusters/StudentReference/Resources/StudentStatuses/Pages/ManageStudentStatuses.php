<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\StudentStatuses\Pages;

use App\Filament\Academic\Clusters\StudentReference\Resources\StudentStatuses\StudentStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for student statuses (Status Mahasiswa) under SIM Akademik Data Pelengkap > Mahasiswa.
 */
class ManageStudentStatuses extends ManageRecords
{
    protected static string $resource = StudentStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.student_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
