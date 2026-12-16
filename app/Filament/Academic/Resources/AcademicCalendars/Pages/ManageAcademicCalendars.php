<?php

namespace App\Filament\Academic\Resources\AcademicCalendars\Pages;

use App\Filament\Academic\Resources\AcademicCalendars\AcademicCalendarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for academic calendar schedules (Kalender Akademik).
 */
class ManageAcademicCalendars extends ManageRecords
{
    protected static string $resource = AcademicCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
