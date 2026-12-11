<?php

namespace App\Filament\Resources\Reference\RegistrationTypes\Pages;

use App\Filament\Resources\Reference\RegistrationTypes\RegistrationTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRegistrationType extends CreateRecord
{
    protected static string $resource = RegistrationTypeResource::class;
}
