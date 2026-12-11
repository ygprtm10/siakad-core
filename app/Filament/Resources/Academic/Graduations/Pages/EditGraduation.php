<?php

namespace App\Filament\Resources\Academic\Graduations\Pages;

use App\Filament\Resources\Academic\Graduations\GraduationResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditGraduation extends EditRecord
{
    protected static string $resource = GraduationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
