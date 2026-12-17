<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\CourseGroups\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\CourseGroups\CourseGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for course groups (Kelompok Mata Kuliah).
 */
class ManageCourseGroups extends ManageRecords
{
    protected static string $resource = CourseGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
