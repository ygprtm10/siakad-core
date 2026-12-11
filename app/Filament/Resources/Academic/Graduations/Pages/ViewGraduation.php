<?php

namespace App\Filament\Resources\Academic\Graduations\Pages;

use App\Filament\Resources\Academic\Graduations\GraduationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewGraduation extends ViewRecord
{
    protected static string $resource = GraduationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
