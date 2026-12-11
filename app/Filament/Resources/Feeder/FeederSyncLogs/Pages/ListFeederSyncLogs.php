<?php

namespace App\Filament\Resources\Feeder\FeederSyncLogs\Pages;

use App\Filament\Resources\Feeder\FeederSyncLogs\FeederSyncLogResource;
use Filament\Resources\Pages\ListRecords;

/**
 * List page for inspecting Neo Feeder synchronization logs.
 */
class ListFeederSyncLogs extends ListRecords
{
    protected static string $resource = FeederSyncLogResource::class;
}
