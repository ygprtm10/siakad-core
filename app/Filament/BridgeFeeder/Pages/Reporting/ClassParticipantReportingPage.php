<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Peserta Kelas reporting page.
 */
class ClassParticipantReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 9;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::ClassParticipant;
    }
}
