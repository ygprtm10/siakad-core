<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\LectureClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class LecturerMaterialsEditor extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $lectureId;

    public ?int $sessionId = null;

    public $file;

    public string $url = '';

    public function mount(int $lectureId): void
    {
        $this->lectureId = $lectureId;
        $this->authorizedClass();
    }

    private function authorizedClass(): LectureClass
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value) && $user->lecturer, 403);

        return LectureClass::withoutUnitScope()
            ->whereHas('lecturers', fn ($query) => $query->where('employee_id', $user->lecturer->id))
            ->findOrFail($this->lectureId);
    }

    public function save(): void
    {
        $class = $this->authorizedClass();
        $this->validate([
            'sessionId' => ['required', 'integer'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,doc,docx', 'max:10240'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);
        if (! $this->file && blank($this->url)) {
            $this->addError('file', __('lecturer_home.material_required'));

            return;
        }

        $class->sessions()->whereKey($this->sessionId)->firstOrFail();
        $path = $this->file?->store('lecture-materials/'.$class->id, 'public');
        if ($this->file && ! $path) {
            $this->addError('file', __('lecturer_home.material_failed'));

            return;
        }

        try {
            DB::transaction(function () use ($class, $path): void {
                $session = $class->sessions()->whereKey($this->sessionId)->lockForUpdate()->firstOrFail();
                $updates = [];
                if ($path) {
                    $updates['material_attachments'] = [...($session->material_attachments ?? []), $path];
                }
                if (filled($this->url)) {
                    $updates['material_url'] = trim($this->url);
                }
                $session->update($updates);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        $this->reset('file', 'url', 'sessionId');
        $this->dispatch('materials-updated');
    }

    public function render()
    {
        $sessions = $this->authorizedClass()->sessions()->orderBy('session_number')->get();

        return view('livewire.academic.lecturer-materials-editor', compact('sessions'));
    }
}
