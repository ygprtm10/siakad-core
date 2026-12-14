<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Pembimbing reporting page.
 */
class ActivitySupervisorReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 15;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::Supervisor;
    }
}
