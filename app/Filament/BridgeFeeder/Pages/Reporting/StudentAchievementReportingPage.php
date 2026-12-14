<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Prestasi Mahasiswa reporting page.
 */
class StudentAchievementReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 3;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::Achievement;
    }
}
