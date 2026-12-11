<?php

namespace App\Filament\Resources\Reference\RegistrationTypes\Pages;

use App\Filament\Resources\Reference\RegistrationTypes\RegistrationTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRegistrationTypes extends ListRecords
{
    protected static string $resource = RegistrationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
