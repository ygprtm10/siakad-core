<?php

namespace App\Filament\Resources\Admission\AdmissionTracks\Pages;

use App\Filament\Resources\Admission\AdmissionTracks\AdmissionTrackResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdmissionTrack extends EditRecord
{
    protected static string $resource = AdmissionTrackResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
