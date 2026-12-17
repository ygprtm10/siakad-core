<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\Transportations\Pages;

use App\Filament\Academic\Clusters\StudentReference\Resources\Transportations\TransportationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for student transportation modes (Transportasi) under SIM Akademik Data Pelengkap > Mahasiswa.
 */
class ManageTransportations extends ManageRecords
{
    protected static string $resource = TransportationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.student_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
