<?php

namespace App\Filament\Academic\Resources\InstitutionContacts\Pages;

use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for a partner institution contact person.
 */
class CreateInstitutionContact extends CreateRecord
{
    protected static string $resource = InstitutionContactResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.institution_contacts.detail_title');
    }
}
