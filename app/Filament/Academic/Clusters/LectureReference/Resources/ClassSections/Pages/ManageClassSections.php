<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\ClassSections\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\ClassSections\ClassSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for class sections (Kelas Perkuliahan).
 */
class ManageClassSections extends ManageRecords
{
    protected static string $resource = ClassSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
