<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Course;
use App\Models\Reference\RefMeetingType;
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

    public bool $creating = false;

    public ?int $sessionNumber = null;

    public ?int $meetingTypeId = null;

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

        return hash('sha256', json_encode([$plan->only([...self::TEXT_FIELDS, 'assessment_weight', 'session_number', 'meeting_type_id']), $ids]));
    }

    public function updatedPlanId(): void
    {
        $this->creating = false;
        $this->resetValidation();
        $this->form = [];
        $this->cpmkIds = [];
        $this->reset('sessionNumber', 'meetingTypeId');
        $this->revision = '';
        if ($this->planId === null) {
            return;
        }
        $plan = $this->course()->learningPlans()->findOrFail($this->planId);
        $this->sessionNumber = $plan->session_number;
        $this->meetingTypeId = $plan->meeting_type_id;
        foreach (self::TEXT_FIELDS as $field) {
            $this->form[$field] = html_entity_decode(strip_tags(str_ireplace(
                ['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $plan->$field
            )), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $this->form['assessment_weight'] = $plan->assessment_weight;
        $this->cpmkIds = $plan->cpmks()->pluck('course_cpmks.id')->map(fn ($id) => (int) $id)->all();
        $this->revision = $this->fingerprint($plan);
    }

    public function newPlan(): void
    {
        $this->course();
        $this->resetValidation();
        $this->reset('planId', 'cpmkIds', 'meetingTypeId');
        $this->sessionNumber = (int) $this->course()->learningPlans()->max('session_number') + 1;
        $this->form = array_fill_keys([...self::TEXT_FIELDS, 'assessment_weight'], null);
        $this->creating = true;
    }

    public function createPlan(): void
    {
        abort_unless($this->creating, 403);
        $course = $this->course();
        $rules = [
            'sessionNumber' => ['required', 'integer', 'min:1', 'max:65535'],
            'meetingTypeId' => ['required', 'integer', Rule::exists('ref_meeting_types', 'id')],
            'form.material_id' => ['required', 'string', 'max:20000'],
            'form.assessment_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cpmkIds' => ['array'],
            'cpmkIds.*' => ['integer', 'distinct', Rule::in($course->cpmks()->pluck('id')->all())],
        ];
        foreach (array_diff(self::TEXT_FIELDS, ['material_id']) as $field) {
            $rules['form.'.$field] = ['nullable', 'string', 'max:20000'];
        }
        $this->validate($rules);

        $id = DB::transaction(function (): ?int {
            $course = $this->course();
            Course::withoutUnitScope()->whereKey($course->id)->lockForUpdate()->firstOrFail();
            if ($course->learningPlans()->where('session_number', $this->sessionNumber)->exists()) {
                $this->addError('sessionNumber', __('lecturer_home.session_exists'));

                return null;
            }
            $values = [];
            foreach (self::TEXT_FIELDS as $field) {
                $input = (string) ($this->form[$field] ?? '');
                $values[$field] = $input === '' ? null : str_replace(["\r\n", "\r", "\n"], '<br>', e($input));
            }
            $values['assessment_weight'] = filled($this->form['assessment_weight'] ?? null) ? $this->form['assessment_weight'] : null;
            $plan = $course->learningPlans()->create($values + [
                'session_number' => $this->sessionNumber,
                'meeting_type_id' => $this->meetingTypeId,
            ]);
            $plan->cpmks()->sync($this->cpmkIds);

            return $plan->id;
        });
        if ($id !== null) {
            $this->creating = false;
            $this->planId = $id;
            $this->updatedPlanId();
            $this->dispatch('session-plan-saved');
        }
    }

    public function save(): void
    {
        $allowed = $this->course()->cpmks()->pluck('id')->all();
        $rules = [
            'planId' => ['required', 'integer'],
            'sessionNumber' => ['required', 'integer', 'min:1', 'max:65535'],
            'meetingTypeId' => ['required', 'integer', Rule::exists('ref_meeting_types', 'id')],
            'form.assessment_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cpmkIds' => ['array'],
            'cpmkIds.*' => ['integer', 'distinct', Rule::in($allowed)],
        ];
        foreach (self::TEXT_FIELDS as $field) {
            $rules['form.'.$field] = ['present', 'nullable', 'string', 'max:20000'];
        }
        $this->validate($rules);

        DB::transaction(function (): void {
            $course = $this->course();
            Course::withoutUnitScope()->whereKey($course->id)->lockForUpdate()->firstOrFail();
            $plan = $course->learningPlans()->lockForUpdate()->findOrFail($this->planId);
            if (! hash_equals($this->revision, $this->fingerprint($plan))) {
                $this->addError('form', __('lecturer_home.rps_conflict'));

                return;
            }
            if ($course->learningPlans()->where('session_number', $this->sessionNumber)->whereKeyNot($plan->id)->exists()) {
                $this->addError('sessionNumber', __('lecturer_home.session_exists'));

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
            $values['session_number'] = $this->sessionNumber;
            $values['meeting_type_id'] = $this->meetingTypeId;
            $plan->update($values);
            $plan->cpmks()->sync($this->cpmkIds);
            $this->revision = $this->fingerprint($plan->refresh());
        });
        if (! $this->getErrorBag()->hasAny(['form', 'sessionNumber'])) {
            $this->dispatch('session-plan-saved');
        }
    }

    public function render()
    {
        $course = $this->course();
        $plans = $course->learningPlans()->get();
        $cpmks = $course->cpmks()->get();

        $meetingTypes = RefMeetingType::query()->orderBy('name')->get();

        return view('livewire.academic.lecturer-rps-session-editor', compact('plans', 'cpmks', 'meetingTypes'));
    }
}
