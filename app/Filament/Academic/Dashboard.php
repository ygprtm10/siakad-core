<?php

namespace App\Filament\Academic;

use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\AcademicAdvisoryPage;
use App\Filament\Academic\Pages\BulkAttendanceBapPage;
use App\Filament\Academic\Pages\ClassGridGradingPage;
use App\Filament\Academic\Pages\GradeAssignments;
use App\Filament\Academic\Pages\LecturerConsultations;
use App\Filament\Academic\Pages\ThesisSupervisionPage;
use App\Models\Reference\AcademicPeriod;
use Filament\Livewire\Concerns\HasUserMenu;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class Dashboard extends BaseDashboard
{
    use HasUserMenu;

    #[Locked]
    public bool $showModules = false;

    public function mount(): void
    {
        $this->showModules = request()->boolean('modules');
    }

    private function lecturerHome(): bool
    {
        $user = auth()->user();

        return ! $this->showModules && $user?->hasRole(UserRole::Lecturer->value)
            && ! $user->hasAnyRole(UserRole::academicStaffRoles()) && $user->lecturer !== null;
    }

    #[Unexposed]
    public function getView(): string
    {
        return $this->lecturerHome() ? 'filament.academic.pages.lecturer-home' : parent::getView();
    }

    #[Unexposed]
    public function getLayout(): string
    {
        return $this->lecturerHome() ? 'filament.student.home-layout' : parent::getLayout();
    }

    #[Computed]
    public function period(): ?AcademicPeriod
    {
        return AcademicPeriod::active()->first();
    }

    #[Computed]
    public function teaching(): Collection
    {
        if (! $this->lecturerHome() || ! $this->period) {
            return collect();
        }

        return auth()->user()->lecturer->courseClasses()
            ->where('academic_period_id', $this->period->id)
            ->where('is_active', true)
            ->with(['course', 'room'])
            ->withCount(['meetings', 'studyPlanItems as participants' => fn ($items) =>
                $items->whereHas('studyPlan', fn ($plans) => $plans->where('status', StudyPlanStatus::Approved->value))])
            ->orderBy('start_time')->get();
    }

    #[Computed]
    public function services(): array
    {
        $links = [];
        foreach ([
            'attendance' => [BulkAttendanceBapPage::class, 'clipboard-document-check'],
            'grades' => [ClassGridGradingPage::class, 'chart-bar'],
            'tasks' => [GradeAssignments::class, 'document-check'],
            'advising' => [AcademicAdvisoryPage::class, 'academic-cap'],
            'consult' => [LecturerConsultations::class, 'chat-bubble-left-right'],
            'thesis' => [ThesisSupervisionPage::class, 'book-open'],
        ] as $key => [$page, $icon]) {
            if ($page::canAccess()) {
                $links[$key] = ['url' => $page::getUrl(panel: 'academic'), 'icon' => 'heroicon-o-'.$icon];
            }
        }

        return $links;
    }
}
