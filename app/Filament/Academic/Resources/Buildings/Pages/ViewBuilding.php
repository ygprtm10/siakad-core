<?php

namespace App\Filament\Academic\Resources\Buildings\Pages;

use App\Filament\Academic\Resources\Buildings\BuildingResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for a campus building (Detail Gedung Kampus).
 */
class ViewBuilding extends ViewRecord
{
    protected static string $resource = BuildingResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.buildings.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
