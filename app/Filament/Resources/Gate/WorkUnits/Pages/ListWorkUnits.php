<?php

namespace App\Filament\Resources\Gate\WorkUnits\Pages;

use App\Filament\Resources\Gate\WorkUnits\WorkUnitResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Read-only list page displaying the synchronized institutional work unit tree.
 */
class ListWorkUnits extends ListRecords
{
    protected static string $resource = WorkUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
