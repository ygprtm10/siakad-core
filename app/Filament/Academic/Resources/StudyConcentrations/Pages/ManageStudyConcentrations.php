<?php

namespace App\Filament\Academic\Resources\StudyConcentrations\Pages;

use App\Filament\Academic\Resources\StudyConcentrations\StudyConcentrationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for study program concentrations (Konsentrasi).
 */
class ManageStudyConcentrations extends ManageRecords
{
    protected static string $resource = StudyConcentrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
