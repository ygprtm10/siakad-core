<?php

namespace App\Filament\Resources\Reference\RegistrationTypes\Pages;

use App\Filament\Resources\Reference\RegistrationTypes\RegistrationTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRegistrationType extends EditRecord
{
    protected static string $resource = RegistrationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
