<section class="campus-card service-panel">
    <h2>{{ __('academic.class_data.assignments.grading') }}</h2>
    <div class="service-tools">
        <input type="search" wire:model.live.debounce.400ms="search" maxlength="160" placeholder="{{ __('lecturer_home.search_students') }}">
        <select wire:model.live="status" aria-label="{{ __('academic.fields.status') }}">
            <option value="all">{{ __('lecturer_home.all_statuses') }}</option>
            <option value="pending">{{ __('lecturer_home.pending_tasks') }}</option>
            <option value="graded">{{ __('lecturer_home.graded') }}</option>
        </select>
    </div>
    @forelse ($rows as $row)
        <article class="entry" wire:key="submission-{{ $row->id }}">
            <div class="service-tools">
                <div>
                    <strong>{{ $row->student?->full_name }} · {{ $row->student?->nim }}</strong>
                    <small>{{ $row->assignment?->lectureClass?->course?->name }} · {{ $row->assignment?->title }}</small>
                </div>
                <span>{{ $row->score ?? '—' }}</span>
                <button class="service-button" wire:click="edit({{ $row->id }})">{{ __('academic.class_data.assignments.grade') }}</button>
            </div>
            @if ($editingId === $row->id)
                <form wire:submit="save" style="display:grid;gap:10px">
                    <p>{{ $row->answer }}</p>
                    <label>{{ __('academic.class_data.assignments.score') }}
                        <input type="number" min="0" max="100" step="0.01" wire:model="score" required>
                    </label>
                    @error('score') <small role="alert">{{ $message }}</small> @enderror
                    <label>{{ __('academic.class_data.assignments.feedback') }}
                        <textarea wire:model="feedback" maxlength="5000" rows="4"></textarea>
                    </label>
                    @error('feedback') <small role="alert">{{ $message }}</small> @enderror
                    <div class="service-tools">
                        <button class="service-button primary" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
                        <button type="button" class="service-button" wire:click="cancel">{{ __('academic.actions.cancel') }}</button>
                    </div>
                </form>
            @endif
        </article>
    @empty
        <p>{{ __('lecturer_home.no_tasks') }}</p>
    @endforelse
</section>
