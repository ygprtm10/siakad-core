<?php

namespace App\Filament\Resources\Admission\AdmissionInterests\Pages;

use App\Filament\Resources\Admission\AdmissionInterests\AdmissionInterestResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Read-only list page for prospective student interest leads.
 */
class ListAdmissionInterests extends ListRecords
{
    protected static string $resource = AdmissionInterestResource::class;
}
