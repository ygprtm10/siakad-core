<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\AssignmentSubmission;
use App\Models\Academic\LectureClassLecturer;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LecturerSubmissionGrader extends Component
{
    #[Locked]
    public ?int $classId = null;

    #[Locked]
    public ?int $taskId = null;

    public string $search = '';

    public string $status = 'all';

    public ?int $editingId = null;

    public $score = '';

    public string $feedback = '';

    public function mount(?int $classId = null, ?int $taskId = null): void
    {
        $this->classId = $classId;
        $this->taskId = $taskId;
    }

    private function submissions()
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value) && $user->lecturer, 403);
        $classes = LectureClassLecturer::where('employee_id', $user->lecturer->id)->select('lecture_class_id');

        return AssignmentSubmission::query()
            ->whereHas('assignment', fn ($query) => $query->whereIn('lecture_class_id', $classes)
                ->when($this->classId, fn ($q) => $q->where('lecture_class_id', $this->classId))
                ->when($this->taskId, fn ($q) => $q->whereKey($this->taskId)));
    }

    public function edit(int $id): void
    {
        $row = $this->submissions()->findOrFail($id);
        $this->editingId = $row->id;
        $this->score = $row->score ?? '';
        $this->feedback = $row->feedback ?? '';
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'score', 'feedback');
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate(['score' => 'required|numeric|min:0|max:100', 'feedback' => 'nullable|string|max:5000']);
        DB::transaction(function (): void {
            $row = $this->submissions()->lockForUpdate()->findOrFail($this->editingId);
            $row->forceFill(['score' => $this->score, 'feedback' => $this->feedback ?: null,
                'graded_by' => auth()->user()->lecturer->id, 'graded_at' => now()])->save();
        });
        $this->cancel();
        $this->dispatch('submission-graded');
    }

    public function render()
    {
        $query = $this->submissions()->with(['assignment.lectureClass.course', 'student']);
        if ($this->status === 'pending') {
            $query->whereNull('graded_at');
        } elseif ($this->status === 'graded') {
            $query->whereNotNull('graded_at');
        }
        $term = trim(mb_substr($this->search, 0, 160));
        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->whereHas('student', fn ($s) => $s->where('full_name', 'like', '%'.$term.'%')->orWhere('nim', 'like', '%'.$term.'%'))
                    ->orWhereHas('assignment', fn ($a) => $a->where('title', 'like', '%'.$term.'%'));
            });
        }
        $rows = $query->latest('id')->limit(100)->get();

        return view('livewire.academic.lecturer-submission-grader', compact('rows'));
    }
}
