<?php

namespace App\Filament\Resources\Reference\Religions\Pages;

use App\Filament\Resources\Reference\Religions\ReligionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReligion extends EditRecord
{
    protected static string $resource = ReligionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
