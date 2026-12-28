<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Course;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LecturerRpsEditor extends Component
{
    private const FIELDS = ['description_id', 'description_en', 'objectives', 'learning_materials', 'primary_references', 'secondary_references', 'software_media', 'hardware_media'];

    #[Locked]
    public int $courseId;

    #[Locked]
    public string $revision = '';

    public array $form = [];

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
        $rps = $this->authorizedCourse()->rps;
        foreach (self::FIELDS as $field) {
            $this->form[$field] = html_entity_decode(strip_tags(str_ireplace(
                ['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $rps?->$field
            )), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $this->revision = $this->fingerprint($rps);
    }

    private function authorizedCourse(): Course
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value) && $user->lecturer, 403);

        return Course::withoutUnitScope()->whereHas('rpsDevelopers',
            fn ($query) => $query->where('employee_id', $user->lecturer->id))
            ->findOrFail($this->courseId);
    }

    private function fingerprint($rps): string
    {
        return hash('sha256', json_encode(array_map(fn ($field) => $rps?->$field, self::FIELDS)));
    }

    public function save(): void
    {
        $rules = [];
        foreach (self::FIELDS as $field) {
            $rules['form.'.$field] = ['present', 'nullable', 'string', 'max:20000'];
        }
        $this->validate($rules);

        DB::transaction(function (): void {
            $course = $this->authorizedCourse();
            Course::withoutUnitScope()->whereKey($course->id)->lockForUpdate()->firstOrFail();
            $rps = $course->rps()->lockForUpdate()->first();
            if (! hash_equals($this->revision, $this->fingerprint($rps))) {
                $this->addError('form', __('lecturer_home.rps_conflict'));

                return;
            }

            $values = [];
            foreach (self::FIELDS as $field) {
                $original = (string) $rps?->$field;
                $plain = html_entity_decode(strip_tags(str_ireplace(
                    ['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", $original
                )), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $input = (string) ($this->form[$field] ?? '');
                if ($input !== $plain) {
                    $values[$field] = $input === '' ? null : str_replace(["\r\n", "\r", "\n"], '<br>', e($input));
                }
            }
            $rps = $course->rps()->updateOrCreate([], $values);
            $this->revision = $this->fingerprint($rps);
        });

        if (! $this->getErrorBag()->has('form')) {
            $this->dispatch('rps-saved');
        }
    }

    public function render()
    {
        $this->authorizedCourse();

        return view('livewire.academic.lecturer-rps-editor');
    }
}
