<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\TrackReferences\Pages;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\TrackReferences\TrackReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Admission Track references (Jalur Pendaftaran).
 */
class ManageTrackReferences extends ManageRecords
{
    protected static string $resource = TrackReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.registration_references.tracks.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
