<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Lulusan / DO reporting page.
 */
class GraduationDropOutReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 12;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::GraduationDropOut;
    }
}
