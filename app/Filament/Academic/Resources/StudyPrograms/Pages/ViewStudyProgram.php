<?php

namespace App\Filament\Academic\Resources\StudyPrograms\Pages;

use App\Filament\Academic\Resources\StudyPrograms\StudyProgramResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for a study program record.
 */
class ViewStudyProgram extends ViewRecord
{
    protected static string $resource = StudyProgramResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.study_programs.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
