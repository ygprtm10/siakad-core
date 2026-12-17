<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\ScienceFields\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\ScienceFields\ScienceFieldResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for science fields (Bidang Ilmu).
 */
class ManageScienceFields extends ManageRecords
{
    protected static string $resource = ScienceFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
