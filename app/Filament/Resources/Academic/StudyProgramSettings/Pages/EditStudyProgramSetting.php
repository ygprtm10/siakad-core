<?php

namespace App\Filament\Resources\Academic\StudyProgramSettings\Pages;

use App\Filament\Resources\Academic\StudyProgramSettings\StudyProgramSettingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudyProgramSetting extends EditRecord
{
    protected static string $resource = StudyProgramSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
