<?php

namespace App\Filament\Academic\Resources\EducationLevels\Pages;

use App\Filament\Academic\Resources\EducationLevels\EducationLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for master education levels (Tingkat Pendidikan).
 */
class ManageEducationLevels extends ManageRecords
{
    protected static string $resource = EducationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
