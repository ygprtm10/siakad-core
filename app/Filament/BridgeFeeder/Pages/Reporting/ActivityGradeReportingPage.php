<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Nilai Aktivitas reporting page.
 */
class ActivityGradeReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 17;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::ActivityGrade;
    }
}
