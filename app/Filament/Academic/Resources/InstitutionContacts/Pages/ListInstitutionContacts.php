<?php

namespace App\Filament\Academic\Resources\InstitutionContacts\Pages;

use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

/**
 * List page for partner institution contact persons (Daftar Contact Person Instansi).
 */
class ListInstitutionContacts extends ListRecords
{
    protected static string $resource = InstitutionContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
