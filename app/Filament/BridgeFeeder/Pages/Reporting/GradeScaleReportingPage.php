<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Skala Nilai reporting page.
 */
class GradeScaleReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 10;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::GradeScale;
    }
}
