<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Kelas Kuliah reporting page.
 */
class CourseClassReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 8;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::CourseClass;
    }
}
