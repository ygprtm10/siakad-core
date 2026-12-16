<?php

namespace App\Filament\Academic\Resources\InstitutionContacts\Pages;

use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for a partner institution contact person.
 */
class EditInstitutionContact extends EditRecord
{
    protected static string $resource = InstitutionContactResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.institution_contacts.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
