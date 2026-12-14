<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;

/**
 * Pelaporan > Biodata Mahasiswa reporting page.
 */
class BiodataReportingPage extends BaseReportingPage
{
    protected static ?int $navigationSort = 1;

    public static function getEntityType(): BridgefeederEntityType
    {
        return BridgefeederEntityType::Biodata;
    }
}
