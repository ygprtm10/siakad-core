<?php

namespace App\Filament\Resources\Admission\Applicants\Pages;

use App\Filament\Resources\Admission\AdmissionInterests\AdmissionInterestResource;
use App\Filament\Resources\Admission\Applicants\ApplicantResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

/**
 * List page for admission applicants with quick shortcut to Prospective Leads (Calon Peminat).
 */
class ListApplicants extends ListRecords
{
    protected static string $resource = ApplicantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('prospective_leads')
                ->label(__('spmb.applicants.prospective_leads_button'))
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('info')
                ->outlined()
                ->url(static fn (): string => AdmissionInterestResource::getUrl('index')),
            CreateAction::make(),
        ];
    }
}
