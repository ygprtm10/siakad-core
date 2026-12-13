<?php

namespace App\Filament\Resources\Admission\AdmissionFaqs\Pages;

use App\Filament\Resources\Admission\AdmissionFaqs\AdmissionFaqResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page for a dynamic PMB FAQ entry.
 */
class EditAdmissionFaq extends EditRecord
{
    protected static string $resource = AdmissionFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
