<?php

namespace App\Filament\Resources\Feeder\FeederSyncLogs\Pages;

use App\Filament\Resources\Feeder\FeederSyncLogs\FeederSyncLogResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * Detail view page for inspecting a single Neo Feeder sync log entry and its raw payloads.
 */
class ViewFeederSyncLog extends ViewRecord
{
    protected static string $resource = FeederSyncLogResource::class;
}
