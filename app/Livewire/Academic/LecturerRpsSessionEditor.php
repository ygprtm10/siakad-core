<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LecturerRpsSessionEditor extends Component
{
    private const TEXT_FIELDS = ['material_id', 'material_en', 'assessment_indicator', 'assessment_criteria', 'offline_method', 'online_method'];

    #[Locked]
    public int $courseId;

    #[Locked]
    public string $revision = '';

    public ?int $planId = null;

    public array $form = [];

    public array $cpmkIds = [];

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
        $this->course();
    }

    private function course(): Course
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value) && $user->lecturer, 403);

        return Course::withoutUnitScope()->whereHas('rpsDevelopers',
            fn ($query) => $query->where('employee_id', $user->lecturer->id))->findOrFail($this->courseId);
    }

    private function fingerprint($plan): string
    {
        $ids = $plan->cpmks()->pluck('course_cpmks.id')->sort()->values()->all();

        return hash('sha256', json_encode([$plan->only([...self::TEXT_FIELDS, 'assessment_weight']), $ids]));
    }

    public function updatedPlanId(): void
    {
        $this->resetValidation();
        $this->form = [];
        $this->cpmkIds = [];
        $this->revision = '';
        if ($this->planId === null) {
            return;
        }
        $plan = $this->course()->learningPlans()->findOrFail($this->planId);
        foreach (self::TEXT_FIELDS as $field) {
            $this->form[$field] = html_entity_decode(strip_tags(str_ireplace(
                ['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $plan->$field
            )), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $this->form['assessment_weight'] = $plan->assessment_weight;
        $this->cpmkIds = $plan->cpmks()->pluck('course_cpmks.id')->map(fn ($id) => (int) $id)->all();
        $this->revision = $this->fingerprint($plan);
    }

    public function save(): void
    {
        $allowed = $this->course()->cpmks()->pluck('id')->all();
        $rules = [
            'planId' => ['required', 'integer'],
            'form.assessment_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cpmkIds' => ['array'],
            'cpmkIds.*' => ['integer', 'distinct', Rule::in($allowed)],
        ];
        foreach (self::TEXT_FIELDS as $field) {
            $rules['form.'.$field] = ['present', 'nullable', 'string', 'max:20000'];
        }
        $this->validate($rules);

        DB::transaction(function (): void {
            $plan = $this->course()->learningPlans()->lockForUpdate()->findOrFail($this->planId);
            if (! hash_equals($this->revision, $this->fingerprint($plan))) {
                $this->addError('form', __('lecturer_home.rps_conflict'));

                return;
            }
            $values = [];
            foreach (self::TEXT_FIELDS as $field) {
                $plain = html_entity_decode(strip_tags(str_ireplace(
                    ['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $plan->$field
                )), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $input = (string) ($this->form[$field] ?? '');
                if ($input !== $plain) {
                    $values[$field] = $input === '' ? null : str_replace(["\r\n", "\r", "\n"], '<br>', e($input));
                }
            }
            $values['assessment_weight'] = filled($this->form['assessment_weight'] ?? null)
                ? $this->form['assessment_weight'] : null;
            $plan->update($values);
            $plan->cpmks()->sync($this->cpmkIds);
            $this->revision = $this->fingerprint($plan->refresh());
        });
        if (! $this->getErrorBag()->has('form')) {
            $this->dispatch('session-plan-saved');
        }
    }

    public function render()
    {
        $course = $this->course();
        $plans = $course->learningPlans()->get();
        $cpmks = $course->cpmks()->get();

        return view('livewire.academic.lecturer-rps-session-editor', compact('plans', 'cpmks'));
    }
}
