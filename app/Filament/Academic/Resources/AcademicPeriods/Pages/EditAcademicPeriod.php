<?php

namespace App\Filament\Academic\Resources\AcademicPeriods\Pages;

use App\Filament\Academic\Resources\AcademicPeriods\AcademicPeriodResource;
use App\Models\Reference\AcademicPeriod;
use App\Services\Reference\AcademicPeriodService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicPeriod extends EditRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var AcademicPeriod $record */
        $record = $this->record;

        if ($record->is_active) {
            app(AcademicPeriodService::class)->activate($record);
        }
    }
}
