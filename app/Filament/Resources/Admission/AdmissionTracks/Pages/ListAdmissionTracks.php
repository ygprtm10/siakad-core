<?php

namespace App\Filament\Resources\Admission\AdmissionTracks\Pages;

use App\Filament\Resources\Admission\AdmissionTracks\AdmissionTrackResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAdmissionTracks extends ListRecords
{
    protected static string $resource = AdmissionTrackResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
