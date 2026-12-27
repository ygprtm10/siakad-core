<?php

namespace App\Filament\Academic;

use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Academic\CourseClass;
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

    #[Locked]
    public bool $showClasses = false;

    #[Locked]
    public ?int $section = null;

    public function mount(): void
    {
        $this->showModules = request()->boolean('modules');
        $this->showClasses = request()->boolean('classes');
        if (request()->has('section')) {
            abort_unless(request()->integer('section') > 0, 404);
            $this->section = request()->integer('section');
        }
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
    public function selectedClass(): ?CourseClass
    {
        if ($this->section === null) {
            return null;
        }

        $class = $this->teaching->firstWhere('id', $this->section);
        abort_unless($class, 404);

        return $class->load([
            'meetings',
            'studyProgram',
            'studyPlanItems' => fn ($items) => $items
                ->whereHas('studyPlan', fn ($plans) => $plans->where('status', StudyPlanStatus::Approved->value))
                ->with('studyPlan.student'),
        ]);
    }

    #[Computed]
    public function services(): array
    {
        return LecturerServices::links();
    }
}
