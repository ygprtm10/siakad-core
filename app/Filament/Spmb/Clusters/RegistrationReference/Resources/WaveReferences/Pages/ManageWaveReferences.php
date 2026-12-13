<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\WaveReferences\Pages;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\WaveReferences\WaveReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Admission Wave references (Gelombang).
 */
class ManageWaveReferences extends ManageRecords
{
    protected static string $resource = WaveReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.registration_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
