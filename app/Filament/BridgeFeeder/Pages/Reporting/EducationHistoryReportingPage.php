<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Riwayat Pendidikan reporting page.
 */
class EducationHistoryReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 2;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::EducationHistory;
    }
}
