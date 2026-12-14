<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Kurikulum reporting page.
 */
class CurriculumReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 6;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::Curriculum;
    }
}
