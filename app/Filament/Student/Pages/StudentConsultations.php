<?php

namespace App\Filament\Student\Pages;

use App\Filament\Shared\ConsultationPage;

class StudentConsultations extends ConsultationPage
{
    use HasStudentNavigation;

    protected string $view = 'filament.student.pages.student-consultations';

    protected static ?int $navigationSort = 3;
}
