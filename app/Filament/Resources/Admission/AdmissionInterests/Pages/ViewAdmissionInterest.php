<?php

namespace App\Filament\Resources\Admission\AdmissionInterests\Pages;

use App\Filament\Resources\Admission\AdmissionInterests\AdmissionInterestResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * Read-only detail view page for a prospective student interest lead.
 */
class ViewAdmissionInterest extends ViewRecord
{
    protected static string $resource = AdmissionInterestResource::class;
}
