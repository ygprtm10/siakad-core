<?php

namespace App\Filament\BridgeFeeder\Resources\SyncLogs\Pages;

use App\Filament\BridgeFeeder\Resources\SyncLogs\SyncLogResource;
use Filament\Resources\Pages\ListRecords;

/**
 * List page for inspecting BridgeFeeder & Neo Feeder synchronization logs.
 */
class ListSyncLogs extends ListRecords
{
    protected static string $resource = SyncLogResource::class;
}
