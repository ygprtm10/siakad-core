<?php

namespace App\Filament\Academic\Resources\StudyPrograms\Pages;

use App\Filament\Academic\Resources\StudyPrograms\StudyProgramResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for a study program record.
 */
class EditStudyProgram extends EditRecord
{
    protected static string $resource = StudyProgramResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.study_programs.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
