<?php

namespace App\Filament\Academic;

use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Academic\CourseClass;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\LectureClass;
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

    #[Locked]
    public ?int $lectureId = null;

    #[Locked]
    public string $service = '';

    public function mount(): void
    {
        $this->service = request()->string('service')->toString();
        $this->lectureId = request()->has('lecture') ? request()->integer('lecture') : null;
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

        return auth()->user()->lecturer->teachingInPeriod($this->period->id)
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
            'course.rps',
            'course.learningPlans',
            'meetings',
            'studyProgram',
            'studyPlanItems' => fn ($items) => $items
                ->whereHas('studyPlan', fn ($plans) => $plans->where('status', StudyPlanStatus::Approved->value))
                ->with('studyPlan.student'),
        ]);
    }

    #[Computed]
    public function evaluationSummary(): array
    {
        $class = $this->selectedClass;
        abort_unless($class, 404);
        $responses = $class->evaluationResponses()
            ->where('academic_period_id', $class->academic_period_id)
            ->where('lecturer_id', auth()->user()->lecturer->id)
            ->whereNotNull('submitted_at')->get(['answers', 'average_score']);

        $scores = [];
        foreach ($responses as $response) {
            foreach ($response->answers ?? [] as $id => $rating) {
                $scores[$id][] = $rating;
            }
        }

        $questions = EvaluationQuestion::whereKey(array_keys($scores))->orderBy('sort_order')->get()
            ->map(fn ($question) => [
                'label' => $question->getLocalizedText(),
                'average' => collect($scores[$question->id])->avg(),
            ]);

        return ['count' => $responses->count(), 'average' => $responses->avg('average_score'), 'questions' => $questions];
    }

    #[Computed]
    public function services(): array
    {
        return LecturerServices::links() + [
            'exams' => ['url' => '?service=exams', 'icon' => 'heroicon-o-calendar-days'],
            'contract' => ['url' => '?service=contract', 'icon' => 'heroicon-o-document-text'],
        ];
    }

    #[Computed]
    public function assignedLectures(): Collection
    {
        abort_unless($this->lecturerHome(), 403);

        return LectureClass::withoutUnitScope()
            ->whereHas('lecturers', fn ($query) => $query->where('employee_id', auth()->user()->lecturer->id))
            ->with(['course', 'academicPeriod'])
            ->orderByDesc('ref_academic_period_id')->orderBy('name')->get();
    }

    #[Computed]
    public function exams(): Collection
    {
        $lecture = $this->lecture;
        if (! $lecture) {
            return collect();
        }

        return $lecture->exams()->reorder('exam_date')->orderBy('start_time')
            ->with(['room', 'participants' => fn ($query) => $query
                ->whereHas('enrollment', fn ($q) => $q->where('lecture_class_id', $lecture->id))
                ->with('enrollment')])->get();
    }

    #[Computed]
    public function lecture(): ?LectureClass
    {
        if ($this->lectureId === null) {
            return $this->assignedLectures->first();
        }

        $lecture = $this->assignedLectures->find($this->lectureId);
        abort_unless($lecture, 404);

        return $lecture;
    }
}
