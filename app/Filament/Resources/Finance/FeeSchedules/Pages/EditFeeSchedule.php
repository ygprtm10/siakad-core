<?php

namespace App\Filament\Resources\Finance\FeeSchedules\Pages;

use App\Filament\Resources\Finance\FeeSchedules\FeeScheduleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFeeSchedule extends EditRecord
{
    protected static string $resource = FeeScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
