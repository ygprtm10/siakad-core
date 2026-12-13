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

    /**
     * Ensure an operational admission_wave_id is linked when creating from relational master references.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['admission_wave_id'] ?? null)) {
            $periodId = isset($this->data['academic_period_id']) && filled($this->data['academic_period_id'])
                ? (int) $this->data['academic_period_id']
                : null;
            $data['admission_wave_id'] = RegistrationPeriodResource::resolveOperationalWaveId($periodId);
        }

        return $data;
    }
}
