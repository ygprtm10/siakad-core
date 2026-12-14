<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Aktivitas Kuliah (AKM) reporting page.
 */
class StudentActivityReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 11;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::StudentActivity;
    }
}
