<?php

namespace App\Filament\Academic\Resources\InstitutionContacts\Pages;

use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for a partner institution contact person.
 */
class ViewInstitutionContact extends ViewRecord
{
    protected static string $resource = InstitutionContactResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.institution_contacts.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
