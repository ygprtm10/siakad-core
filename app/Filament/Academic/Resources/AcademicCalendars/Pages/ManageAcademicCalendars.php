<?php

namespace App\Filament\Academic\Resources\AcademicCalendars\Pages;

use App\Filament\Academic\Resources\AcademicCalendars\AcademicCalendarResource;
use App\Models\Reference\AcademicPeriod;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for academic calendar schedules (Kalender Akademik / ms-kalender).
 */
class ManageAcademicCalendars extends ManageRecords
{
    protected static string $resource = AcademicCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(function (): array {
                    $selectedPeriodId = data_get($this->tableFilters, 'ref_academic_period_id.value');

                    if (blank($selectedPeriodId)) {
                        $selectedPeriodId = AcademicPeriod::query()
                            ->active()
                            ->orderByDesc('code')
                            ->value('id')
                            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');
                    }

                    return [
                        'ref_academic_period_id' => $selectedPeriodId !== null ? (int) $selectedPeriodId : null,
                        'is_holiday' => false,
                    ];
                }),
        ];
    }
}
