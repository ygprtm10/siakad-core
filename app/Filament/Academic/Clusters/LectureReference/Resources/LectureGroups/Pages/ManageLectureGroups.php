<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\LectureGroups\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\LectureGroups\LectureGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for lecture groups (Kelompok Perkuliahan).
 */
class ManageLectureGroups extends ManageRecords
{
    protected static string $resource = LectureGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
