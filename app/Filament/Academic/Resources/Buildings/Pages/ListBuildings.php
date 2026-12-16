<?php

namespace App\Filament\Academic\Resources\Buildings\Pages;

use App\Filament\Academic\Resources\Buildings\BuildingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

/**
 * List page for campus buildings (Daftar Gedung Kampus).
 */
class ListBuildings extends ListRecords
{
    protected static string $resource = BuildingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
