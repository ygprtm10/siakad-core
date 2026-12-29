<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Shared\ConsultationPage;

class LecturerConsultations extends ConsultationPage
{
    use UsesLecturerWorkspace;

    protected const ADVISOR = true;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }
}
