<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Aktivitas Mahasiswa reporting page.
 */
class StudentNonAcademicActivityReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 13;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::NonAcademicActivity;
    }
}
