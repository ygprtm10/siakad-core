<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Mata Kuliah reporting page.
 */
class CourseReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 5;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::Course;
    }
}
