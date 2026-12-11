<?php

namespace App\Filament\Resources\Academic\FinalProjects\Pages;

use App\Filament\Resources\Academic\FinalProjects\FinalProjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFinalProjects extends ListRecords
{
    protected static string $resource = FinalProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
