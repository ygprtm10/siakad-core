<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Keanggotaan Kegiatan reporting page.
 */
class ActivityMemberReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 14;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::ActivityMember;
    }
}
