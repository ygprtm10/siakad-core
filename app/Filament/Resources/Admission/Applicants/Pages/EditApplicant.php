<?php

namespace App\Filament\Resources\Admission\Applicants\Pages;

use App\Filament\Resources\Admission\Applicants\ApplicantResource;
use App\Services\Admission\ApplicantWorkflowService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditApplicant extends EditRecord
{
    protected static string $resource = ApplicantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * Synchronize region hierarchy and feeder_region_id when district changes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($data['district_region_id'] ?? null)) {
            $data = array_merge(
                $data,
                app(ApplicantWorkflowService::class)->resolveRegionHierarchy((int) $data['district_region_id']),
            );
        }

        return $data;
    }
}
