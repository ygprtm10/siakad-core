<?php

namespace App\Filament\Resources\Admission\AdmissionAnnouncements\Pages;

use App\Filament\Resources\Admission\AdmissionAnnouncements\AdmissionAnnouncementResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page for a dynamic PMB Information & News announcement.
 */
class CreateAdmissionAnnouncement extends CreateRecord
{
    protected static string $resource = AdmissionAnnouncementResource::class;
}
