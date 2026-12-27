<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ClassForum extends Component
{
    #[Locked]
    public int $lectureId;

    public string $title = '';

    public string $body = '';

    public array $replies = [];

    private function authorizeClass(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ! $user->isExpired(), 403);
        $class = LectureClass::withoutUnitScope()->whereKey($this->lectureId);
        $teaches = $user->hasRole(UserRole::Lecturer->value) && $user->lecturer
            && (clone $class)->whereHas('lecturers', fn ($q) => $q->where('employee_id', $user->lecturer->id))->exists();
        $enrolled = $user->hasRole(UserRole::Student->value) && $user->student
            && $class->whereHas('enrollments', fn ($q) => $q->where('student_id', $user->student->id)
                ->where('krs_status', LectureClassEnrollment::KRS_STATUS_APPROVED))->exists();
        abort_unless($teaches || $enrolled, 403);
    }

    public function post(?int $parent = null): void
    {
        $this->authorizeClass();
        if ($parent !== null) {
            abort_unless(DB::table('class_forum_posts')->where('lecture_class_id', $this->lectureId)
                ->whereNull('parent_id')->where('id', $parent)->exists(), 404);
            $this->validate(["replies.$parent" => 'required|string|max:4000']);
        } else {
            $this->validate(['title' => 'required|string|max:160', 'body' => 'required|string|max:4000']);
        }

        DB::table('class_forum_posts')->insert([
            'lecture_class_id' => $this->lectureId, 'user_id' => auth()->id(), 'parent_id' => $parent,
            'title' => $parent === null ? trim($this->title) : null,
            'body' => trim($parent === null ? $this->body : $this->replies[$parent]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($parent === null) {
            $this->reset('title', 'body');
        } else {
            unset($this->replies[$parent]);
        }
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeClass();
        $posts = DB::table('class_forum_posts as p')->join('users as u', 'p.user_id', '=', 'u.id')
            ->where('p.lecture_class_id', $this->lectureId)->orderBy('p.id')->get(['p.*', 'u.name']);
        $threads = $posts->whereNull('parent_id')->reverse();
        $answers = $posts->whereNotNull('parent_id')->groupBy('parent_id');

        return view('livewire.academic.class-forum', compact('threads', 'answers'));
    }
}
