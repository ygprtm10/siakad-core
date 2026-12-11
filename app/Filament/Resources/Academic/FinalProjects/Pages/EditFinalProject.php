<?php

namespace App\Filament\Resources\Academic\FinalProjects\Pages;

use App\Filament\Resources\Academic\FinalProjects\FinalProjectResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditFinalProject extends EditRecord
{
    protected static string $resource = FinalProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
