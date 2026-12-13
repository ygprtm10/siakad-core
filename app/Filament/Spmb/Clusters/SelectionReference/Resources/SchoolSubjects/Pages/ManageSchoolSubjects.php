<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SchoolSubjects\Pages;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\SchoolSubjects\SchoolSubjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB School Subject references (Mata Pelajaran).
 */
class ManageSchoolSubjects extends ManageRecords
{
    protected static string $resource = SchoolSubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.selection_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
