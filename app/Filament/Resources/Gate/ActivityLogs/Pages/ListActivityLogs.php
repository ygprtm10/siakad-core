<?php

namespace App\Filament\Resources\Gate\ActivityLogs\Pages;

use App\Filament\Resources\Gate\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;
}
