<?php

namespace App\Filament\Resources\Admission\AdmissionFaqs\Pages;

use App\Filament\Resources\Admission\AdmissionFaqs\AdmissionFaqResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page for a dynamic PMB FAQ entry.
 */
class CreateAdmissionFaq extends CreateRecord
{
    protected static string $resource = AdmissionFaqResource::class;
}
