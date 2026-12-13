<?php

namespace App\Filament\Resources\Admission\AdmissionAnnouncements\Pages;

use App\Filament\Resources\Admission\AdmissionAnnouncements\AdmissionAnnouncementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page for a dynamic PMB Information & News announcement.
 */
class EditAdmissionAnnouncement extends EditRecord
{
    protected static string $resource = AdmissionAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
