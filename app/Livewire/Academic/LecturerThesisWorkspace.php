<?php

namespace App\Livewire\Academic;

use App\Enums\FinalProjectStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalProjectLog;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\FinalProjectService;
use Livewire\Component;

class LecturerThesisWorkspace extends Component
{
    public string $search = '';

    public string $status = 'all';

    public ?int $periodId = null;

    public ?int $selectedId = null;

    public string $mode = '';

    public string $date = '';

    public string $notes = '';

    public $score = '';

    private function lecturer()
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value) && $user->lecturer, 403);

        return $user->lecturer;
    }

    private function projects()
    {
        $id = $this->lecturer()->id;

        return FinalProject::query()->where(function ($q) use ($id): void {
            $q->where('first_supervisor_id', $id)->orWhere('second_supervisor_id', $id)
                ->orWhere('first_examiner_id', $id)->orWhere('second_examiner_id', $id);
        });
    }

    public function open(int $id, string $mode): void
    {
        $project = $this->projects()->findOrFail($id);
        abort_unless(in_array($mode, ['history', 'log', 'grade'], true), 422);
        abort_if($mode === 'log' && ! $project->isSupervisor($this->lecturer()), 403);
        $this->selectedId = $id;
        $this->mode = $mode;
        $this->date = $mode === 'grade' ? ($project->defense_date?->toDateString() ?? today()->toDateString()) : today()->toDateString();
        $this->notes = '';
        $this->score = $project->final_score ?? '';
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->reset('selectedId', 'mode', 'notes', 'score');
        $this->resetValidation();
    }

    public function save(): void
    {
        $project = $this->projects()->findOrFail($this->selectedId);
        $service = app(FinalProjectService::class);
        try {
            if ($this->mode === 'log') {
                $this->validate(['date' => 'required|date', 'notes' => 'required|string|max:10000']);
                abort_unless($project->isSupervisor($this->lecturer()), 403);
                $service->recordSupervisionLog($project, $this->lecturer(), $this->date, $this->notes, true);
            } elseif ($this->mode === 'grade') {
                $this->validate(['date' => 'required|date', 'score' => 'required|numeric|min:0|max:100']);
                $service->recordDefenseGrade($project, (float) $this->score, $this->date, $this->lecturer());
            } else {
                abort(403);
            }
        } catch (AcademicException $exception) {
            $this->addError('action', $exception->getMessage());

            return;
        }
        $this->close();
        $this->dispatch('thesis-saved');
    }

    public function render()
    {
        $query = $this->projects()->with(['student', 'academicPeriod', 'logs']);
        $periods = AcademicPeriod::query()
            ->whereIn('id', $this->projects()->select('academic_period_id')->distinct())
            ->orderByDesc('id')->get();
        abort_if($this->periodId && ! $periods->contains('id', $this->periodId), 404);
        $summaryProjects = $this->projects()->when($this->periodId, fn ($q) => $q->where('academic_period_id', $this->periodId));
        $summary = [
            'projects' => (clone $summaryProjects)->count(),
            'supervised' => (clone $summaryProjects)->where(fn ($q) => $q
                ->where('first_supervisor_id', $this->lecturer()->id)
                ->orWhere('second_supervisor_id', $this->lecturer()->id))->count(),
            'logs' => FinalProjectLog::query()->where('lecturer_id', $this->lecturer()->id)
                ->whereIn('final_project_id', (clone $summaryProjects)->select('id'))->count(),
        ];
        $lecturerId = $this->lecturer()->id;
        $projectCounts = $this->projects()->selectRaw('academic_period_id, COUNT(*) as total')
            ->groupBy('academic_period_id')->pluck('total', 'academic_period_id');
        $logCounts = FinalProjectLog::query()
            ->join('academic_final_projects as projects', 'projects.id', '=', 'academic_final_project_logs.final_project_id')
            ->where('academic_final_project_logs.lecturer_id', $lecturerId)
            ->whereIn('projects.id', $this->projects()->select('id'))
            ->selectRaw('projects.academic_period_id as period_id, COUNT(*) as total')
            ->groupBy('projects.academic_period_id')->pluck('total', 'period_id');
        $breakdown = $periods->map(fn ($period) => [
            'name' => $period->name,
            'projects' => $projectCounts->get($period->id, 0),
            'logs' => $logCounts->get($period->id, 0),
        ]);
        $query->when($this->periodId, fn ($q) => $q->where('academic_period_id', $this->periodId));
        if ($this->status !== 'all' && FinalProjectStatus::tryFrom($this->status)) {
            $query->where('status', $this->status);
        }
        $term = trim(mb_substr($this->search, 0, 160));
        if ($term !== '') {
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$term.'%')
                ->orWhereHas('student', fn ($s) => $s->where('full_name', 'like', '%'.$term.'%')->orWhere('nim', 'like', '%'.$term.'%')));
        }

        return view('livewire.academic.lecturer-thesis-workspace', [
            'projects' => $query->latest('id')->limit(100)->get(),
            'lecturer' => $this->lecturer(),
            'periods' => $periods,
            'summary' => $summary,
            'breakdown' => $breakdown,
            'selected' => $this->selectedId ? $this->projects()->with('logs')->findOrFail($this->selectedId) : null,
        ]);
    }
}
