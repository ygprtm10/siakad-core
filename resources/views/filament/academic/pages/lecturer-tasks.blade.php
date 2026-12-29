<section class="campus-card service-panel">
    <div class="service-tools">
        <h2>{{ __('academic.class_data.assignments.label') }}</h2>
        <select wire:model.live="taskClassId" aria-label="{{ __('academic.course_classes.label') }}">
            <option value="">{{ __('lecturer_home.all_sections') }}</option>
            @foreach ($this->taskClasses as $section)
                <option value="{{ $section->id }}">{{ $section->academicPeriod?->code }} · {{ $section->course?->name }} · {{ $section->name }}</option>
            @endforeach
        </select>
    </div>
    @if ($this->taskClass)
        <div class="service-tools">
            <button class="service-button" wire:click="$set('taskId', null)">{{ __('lecturer_home.all_answers') }}</button>
            @can('update', $this->taskClass)
                <button class="service-button primary" wire:click="editTask">+ {{ __('lecturer_home.new_task') }}</button>
            @endcan
        </div>
        @if ($editingTask)
            <form wire:submit="saveTask" class="entry" style="display:grid;gap:12px">
                <label>{{ __('academic.class_data.assignments.title') }}
                    <input wire:model="taskForm.title" required maxlength="255">
                </label>
                @error('taskForm.title') <small role="alert">{{ $message }}</small> @enderror
                <label>{{ __('academic.class_data.assignments.instructions') }}
                    <textarea wire:model="taskForm.instructions" required rows="5" maxlength="10000"></textarea>
                </label>
                @error('taskForm.instructions') <small role="alert">{{ $message }}</small> @enderror
                <label>{{ __('academic.class_data.assignments.due') }}
                    <input type="datetime-local" wire:model="taskForm.due_at" required>
                </label>
                @error('taskForm.due_at') <small role="alert">{{ $message }}</small> @enderror
                <div class="service-tools">
                    <button class="service-button primary" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
                    <button type="button" class="service-button" wire:click="cancelTask">{{ __('academic.actions.cancel') }}</button>
                </div>
            </form>
        @endif
        @forelse ($this->tasks as $task)
            <article class="entry" wire:key="assignment-{{ $task->id }}">
                <div class="service-tools">
                    <strong>{{ $task->title }}</strong>
                    <small>{{ __('academic.class_data.assignments.due') }} · {{ $task->due_at->format('d/m/Y H:i') }}</small>
                </div>
                <p>{{ $task->instructions }}</p>
                <div class="service-tools">
                    <button class="service-button {{ $taskId === $task->id ? 'primary' : '' }}" wire:click="$set('taskId', {{ $task->id }})">{{ __('academic.class_data.assignments.answer') }} ({{ $task->submissions_count }})</button>
                    @can('update', $this->taskClass)
                        <button class="service-button" wire:click="editTask({{ $task->id }})">{{ __('lecturer_home.edit_task') }}</button>
                    @endcan
                </div>
            </article>
        @empty
            <p>{{ __('lecturer_home.no_tasks') }}</p>
        @endforelse
    @else
        <p>{{ __('lecturer_home.pick_section') }}</p>
    @endif
</section>
