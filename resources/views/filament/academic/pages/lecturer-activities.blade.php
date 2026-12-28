<style>
    @media print {
        .campus-nav,.campus-header,.field-form,.activity-controls,.campus-heading form{display:none!important}
        .campus-card{break-inside:avoid}
    }
</style>
<div x-data="{ search: '', kind: '' }">
<div class="campus-heading">
    <h2>{{ __('lecturer_home.activities') }}</h2>
    <form>
        <input type="hidden" name="service" value="activities">
        <select name="semester" style="background:var(--paper)" aria-label="{{ __('academic.fields.academic_period') }}">
            @foreach (app(\App\Services\Academic\AcademicCalendarGridService::class)->periodOptions() as $id => $label)
                <option value="{{ $id }}" @selected($id == ($this->semester ?? $this->period?->id))>{{ $label }}</option>
            @endforeach
        </select>
        <button class="pill">{{ __('lecturer_home.show') }}</button>
    </form>
</div>
<style>
    .field-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;margin:16px 0;align-items:end}
    .field-form :is(input,select,textarea){display:block;width:100%;border:1px solid var(--line);border-radius:8px;background:var(--paper);padding:10px}
</style>
@if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
@if ($this->period && (!$this->semester || $this->semester === $this->period->id) && $this->advisees->isNotEmpty())
    <details class="campus-card">
        <summary style="cursor:pointer">+ {{ __('lecturer_home.add_activity') }}</summary>
        <form class="field-form" wire:submit="addActivity">
            <label>{{ __('academic.class_data.assignments.student') }}
                <select wire:model="activity.student_id" required>
                    <option value="">—</option>
                    @foreach ($this->advisees as $student)
                        <option value="{{ $student->id }}">{{ $student->nim }} · {{ $student->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('lecturer_home.kind') }}
                <select wire:model="activity.kind" required>
                    <option value="">—</option><option>KKN</option><option value="other">{{ __('lecturer_home.other') }}</option>
                </select>
            </label>
            @foreach (['title','location','starts_on','ends_on'] as $key)
                <label>{{ __('lecturer_home.'.$key) }}<input required type="{{ str_ends_with($key, '_on') ? 'date' : 'text' }}" wire:model="activity.{{ $key }}"></label>
            @endforeach
            <button class="pill" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
        </form>
    </details>
@endif
<div class="activity-controls field-form">
    <label>{{ __('lecturer_home.search_activities') }}<input type="search" x-model="search"></label>
    <label>{{ __('lecturer_home.kind') }}
        <select x-model="kind">
            <option value="">{{ __('lecturer_home.all_statuses') }}</option>
            <option value="KKN">KKN</option>
            <option value="other">{{ __('lecturer_home.other') }}</option>
        </select>
    </label>
    <button type="button" class="pill" x-on:click="window.print()">{{ __('lecturer_home.print_activities') }}</button>
</div>
@forelse ($this->activities as $row)
    <article class="campus-card" wire:key="field-{{ $row->id }}" data-kind="{{ $row->kind }}"
        x-show="(!kind || kind === $el.dataset.kind) && $el.textContent.toLowerCase().includes(search.toLowerCase())">
        <small>{{ $this->advisees->find($row->student_id)->full_name }} · {{ $row->kind === 'KKN' ? 'KKN' : __('lecturer_home.other') }}</small>
        <h3>{{ $row->title }} · {{ $row->progress }}%</h3>
        <p>{{ $row->location }} · {{ $row->starts_on }} – {{ $row->ends_on }}</p>
        <form class="field-form" x-data x-on:submit.prevent="$wire.recordProgress({{ $row->id }}, Number($refs.percent.value), $refs.notes.value)">
            <label>{{ __('lecturer_home.progress') }}<input type="number" x-ref="percent" required min="0" max="100" value="{{ $row->progress }}"></label>
            <label>{{ __('academic.attendance.fields.notes') }}<textarea maxlength="2000" x-ref="notes">{{ $row->notes }}</textarea></label>
            <button class="pill" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
        </form>
    </article>
@empty
    <p class="campus-card">{{ __('lecturer_home.empty_activities') }}</p>
@endforelse
</div>
