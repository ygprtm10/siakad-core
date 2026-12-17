<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\CourseTypes\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\CourseTypes\CourseTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for course types (Jenis Mata Kuliah).
 */
class ManageCourseTypes extends ManageRecords
{
    protected static string $resource = CourseTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    $data['is_system'] = false;

                    return $data;
                }),
        ];
    }
}
