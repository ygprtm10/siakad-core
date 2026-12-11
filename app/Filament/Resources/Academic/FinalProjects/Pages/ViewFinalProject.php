<?php

namespace App\Filament\Resources\Academic\FinalProjects\Pages;

use App\Filament\Resources\Academic\FinalProjects\FinalProjectResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFinalProject extends ViewRecord
{
    protected static string $resource = FinalProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
