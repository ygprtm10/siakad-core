<?php

namespace App\Filament\BridgeFeeder\Resources\SyncLogs\Pages;

use App\Filament\BridgeFeeder\Resources\SyncLogs\SyncLogResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * Detail view page for inspecting a single synchronization log entry and raw payloads.
 */
class ViewSyncLog extends ViewRecord
{
    protected static string $resource = SyncLogResource::class;
}
