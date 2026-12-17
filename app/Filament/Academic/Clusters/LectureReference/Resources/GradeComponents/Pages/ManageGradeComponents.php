<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\GradeComponents\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\GradeComponents\GradeComponentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for grade components (Unsur Nilai).
 */
class ManageGradeComponents extends ManageRecords
{
    protected static string $resource = GradeComponentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
