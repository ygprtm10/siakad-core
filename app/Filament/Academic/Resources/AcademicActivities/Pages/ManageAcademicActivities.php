<?php

namespace App\Filament\Academic\Resources\AcademicActivities\Pages;

use App\Filament\Academic\Resources\AcademicActivities\AcademicActivityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for master academic activities (Kegiatan Akademik).
 */
class ManageAcademicActivities extends ManageRecords
{
    protected static string $resource = AcademicActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
