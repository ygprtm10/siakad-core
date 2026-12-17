<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\Frequencies\Pages;

use App\Filament\Finance\Clusters\TransactionReference\Resources\Frequencies\FrequencyResource;
use Filament\Resources\Pages\ManageRecords;

/**
 * Read-only management page for finance billing frequencies (Frekuensi).
 */
class ManageFrequencies extends ManageRecords
{
    protected static string $resource = FrequencyResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
