<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Periode Perkuliahan reporting page.
 */
class LecturePeriodReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 4;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::LecturePeriod;
    }
}
