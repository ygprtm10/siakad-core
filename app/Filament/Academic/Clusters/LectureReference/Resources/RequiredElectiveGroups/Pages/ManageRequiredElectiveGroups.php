<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\RequiredElectiveGroups\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\RequiredElectiveGroups\RequiredElectiveGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for required elective course groups (Grup MK Wajib Pilihan).
 */
class ManageRequiredElectiveGroups extends ManageRecords
{
    protected static string $resource = RequiredElectiveGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
