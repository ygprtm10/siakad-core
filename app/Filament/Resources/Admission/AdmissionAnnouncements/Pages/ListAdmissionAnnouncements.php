<?php

namespace App\Filament\Resources\Admission\AdmissionAnnouncements\Pages;

use App\Filament\Resources\Admission\AdmissionAnnouncements\AdmissionAnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page for dynamic PMB Information & News announcements.
 */
class ListAdmissionAnnouncements extends ListRecords
{
    protected static string $resource = AdmissionAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
