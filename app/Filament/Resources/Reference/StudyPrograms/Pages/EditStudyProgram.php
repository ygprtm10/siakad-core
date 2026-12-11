<?php

namespace App\Filament\Resources\Reference\StudyPrograms\Pages;

use App\Filament\Resources\Reference\StudyPrograms\StudyProgramResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudyProgram extends EditRecord
{
    protected static string $resource = StudyProgramResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
