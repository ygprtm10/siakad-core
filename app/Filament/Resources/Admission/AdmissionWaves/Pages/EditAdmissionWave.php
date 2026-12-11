<?php

namespace App\Filament\Resources\Admission\AdmissionWaves\Pages;

use App\Filament\Resources\Admission\AdmissionWaves\AdmissionWaveResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdmissionWave extends EditRecord
{
    protected static string $resource = AdmissionWaveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
