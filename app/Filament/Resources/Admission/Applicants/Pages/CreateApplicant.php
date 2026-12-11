<?php

namespace App\Filament\Resources\Admission\Applicants\Pages;

use App\Filament\Resources\Admission\Applicants\ApplicantResource;
use App\Models\Admission\AdmissionWave;
use App\Services\Admission\ApplicantWorkflowService;
use Filament\Resources\Pages\CreateRecord;

class CreateApplicant extends CreateRecord
{
    protected static string $resource = ApplicantResource::class;

    /**
     * Ensure registration number and feeder_region_id are populated before saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $workflow = app(ApplicantWorkflowService::class);

        if (blank($data['registration_number'] ?? null) && filled($data['admission_wave_id'] ?? null)) {
            $wave = AdmissionWave::query()->findOrFail((int) $data['admission_wave_id']);
            $data['registration_number'] = $workflow->generateRegistrationNumber($wave);
        }

        if (filled($data['district_region_id'] ?? null)) {
            $data = array_merge($data, $workflow->resolveRegionHierarchy((int) $data['district_region_id']));
        }

        return $data;
    }
}
