<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page for a new SPMB Registration Period.
 */
class CreateRegistrationPeriod extends CreateRecord
{
    protected static string $resource = RegistrationPeriodResource::class;
}
