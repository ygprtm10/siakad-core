<?php

namespace App\Filament\Resources\Academic\StudyProgramSettings\Pages;

use App\Filament\Resources\Academic\StudyProgramSettings\StudyProgramSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStudyProgramSettings extends ListRecords
{
    protected static string $resource = StudyProgramSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
