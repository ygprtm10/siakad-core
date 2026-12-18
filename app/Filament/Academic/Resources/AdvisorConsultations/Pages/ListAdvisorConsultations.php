<?php

namespace App\Filament\Academic\Resources\AdvisorConsultations\Pages;

use App\Filament\Academic\Resources\AdvisorConsultations\AdvisorConsultationResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only list page for SIM Akademik Portal > Konsultasi (Konsultasi Pembimbing / list-konsultasi/1).
 */
class ListAdvisorConsultations extends ListRecords
{
    protected static string $resource = AdvisorConsultationResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.consultations.titles.list');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.consultations.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
