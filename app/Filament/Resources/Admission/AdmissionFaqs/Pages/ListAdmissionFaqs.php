<?php

namespace App\Filament\Resources\Admission\AdmissionFaqs\Pages;

use App\Filament\Resources\Admission\AdmissionFaqs\AdmissionFaqResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page for dynamic PMB FAQ entries.
 */
class ListAdmissionFaqs extends ListRecords
{
    protected static string $resource = AdmissionFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
