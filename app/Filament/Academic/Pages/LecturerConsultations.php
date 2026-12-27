<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Shared\ConsultationPage;

class LecturerConsultations extends ConsultationPage
{
    use UsesLecturerWorkspace;

    protected const ADVISOR = true;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.navigation.lecturer_workspace');
    }
}
