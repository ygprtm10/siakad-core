<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Penguji reporting page.
 */
class ActivityExaminerReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 16;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::Examiner;
    }
}
