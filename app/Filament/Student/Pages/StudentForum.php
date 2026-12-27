<?php

namespace App\Filament\Student\Pages;

use App\Enums\UserRole;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use Filament\Pages\Page;
use Livewire\Attributes\Computed;

class StudentForum extends Page
{
    use HasStudentNavigation;

    protected string $view = 'filament.student.pages.student-forum';

    public ?int $lectureId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(UserRole::Student->value) && auth()->user()->student !== null;
    }

    public static function getNavigationLabel(): string
    {
        return __('student_home.forum');
    }

    #[Computed]
    public function classes()
    {
        return LectureClass::withoutUnitScope()->whereHas('enrollments', fn ($q) => $q
            ->where('student_id', auth()->user()->student->id)
            ->where('krs_status', LectureClassEnrollment::KRS_STATUS_APPROVED))
            ->with(['course', 'academicPeriod'])->orderByDesc('ref_academic_period_id')->get();
    }
}
