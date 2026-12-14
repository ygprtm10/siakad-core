<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Rencana Pembelajaran reporting page.
 */
class LearningPlanReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 7;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::LearningPlan;
    }
}
