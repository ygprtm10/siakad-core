<?php

namespace App\Filament\Academic\Resources\AcademicYears\Pages;

use App\Filament\Academic\Resources\AcademicYears\AcademicYearResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal-driven list page for SIM Akademik Perkuliahan > Data Kelas > Tahun Ajaran
 * (ms-tahunajaran).
 */
class ListAcademicYears extends ManageRecords
{
    protected static string $resource = AcademicYearResource::class;

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.class_data.academic_years.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->modalHeading(__('academic.class_data.academic_years.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->successNotificationTitle(__('academic.class_data.academic_years.notifications.created')),
        ];
    }
}
