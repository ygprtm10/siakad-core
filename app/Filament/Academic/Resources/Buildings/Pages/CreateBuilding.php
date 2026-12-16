<?php

namespace App\Filament\Academic\Resources\Buildings\Pages;

use App\Filament\Academic\Resources\Buildings\BuildingResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for a campus building (Detail Gedung Kampus).
 */
class CreateBuilding extends CreateRecord
{
    protected static string $resource = BuildingResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.buildings.detail_title');
    }
}
