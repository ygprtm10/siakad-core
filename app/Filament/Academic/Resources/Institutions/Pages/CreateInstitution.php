<?php

namespace App\Filament\Academic\Resources\Institutions\Pages;

use App\Filament\Academic\Resources\Institutions\InstitutionResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for a partner institution.
 */
class CreateInstitution extends CreateRecord
{
    protected static string $resource = InstitutionResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.institutions.detail_title');
    }
}
