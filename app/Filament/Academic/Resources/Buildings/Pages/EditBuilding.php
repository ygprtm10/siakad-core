<?php

namespace App\Filament\Academic\Resources\Buildings\Pages;

use App\Filament\Academic\Resources\Buildings\BuildingResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for a campus building (Detail Gedung Kampus).
 */
class EditBuilding extends EditRecord
{
    protected static string $resource = BuildingResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.buildings.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
