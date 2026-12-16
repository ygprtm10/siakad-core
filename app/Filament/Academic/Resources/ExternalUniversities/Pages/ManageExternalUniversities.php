<?php

namespace App\Filament\Academic\Resources\ExternalUniversities\Pages;

use App\Filament\Academic\Resources\ExternalUniversities\ExternalUniversityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for external universities (Universitas Luar).
 */
class ManageExternalUniversities extends ManageRecords
{
    protected static string $resource = ExternalUniversityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
