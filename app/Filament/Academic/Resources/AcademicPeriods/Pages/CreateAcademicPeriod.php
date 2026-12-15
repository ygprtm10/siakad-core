<?php

namespace App\Filament\Academic\Resources\AcademicPeriods\Pages;

use App\Filament\Academic\Resources\AcademicPeriods\AcademicPeriodResource;
use App\Models\Reference\AcademicPeriod;
use App\Services\Reference\AcademicPeriodService;
use Filament\Resources\Pages\CreateRecord;

class CreateAcademicPeriod extends CreateRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    protected function afterCreate(): void
    {
        /** @var AcademicPeriod $record */
        $record = $this->record;

        if ($record->is_active) {
            app(AcademicPeriodService::class)->activate($record);
        }
    }
}
