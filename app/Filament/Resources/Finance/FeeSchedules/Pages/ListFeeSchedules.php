<?php

namespace App\Filament\Resources\Finance\FeeSchedules\Pages;

use App\Filament\Resources\Finance\FeeSchedules\FeeScheduleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeeSchedules extends ListRecords
{
    protected static string $resource = FeeScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
