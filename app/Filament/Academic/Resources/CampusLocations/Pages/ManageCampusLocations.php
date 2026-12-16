<?php

namespace App\Filament\Academic\Resources\CampusLocations\Pages;

use App\Filament\Academic\Resources\CampusLocations\CampusLocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for master campus locations (Lokasi Kampus).
 */
class ManageCampusLocations extends ManageRecords
{
    protected static string $resource = CampusLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
