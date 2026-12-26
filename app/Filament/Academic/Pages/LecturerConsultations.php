<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Shared\ConsultationPage;

class LecturerConsultations extends ConsultationPage
{
    protected const ADVISOR = true;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.navigation.lecturer_workspace');
    }
}
