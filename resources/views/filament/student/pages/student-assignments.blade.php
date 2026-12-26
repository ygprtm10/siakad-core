<div class="campus">
    @include('filament.student.navigation', ['active' => 'tasks'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <div class="tools">
            @foreach (['all', 'pending', 'sent', 'graded', 'late'] as $filter)
                <button type="button" wire:click="$set('status', '{{ $filter }}')" aria-pressed="{{ $status === $filter ? 'true' : 'false' }}" @class(['action', 'light' => $status !== $filter])>
                    {{ __('student_home.'.($filter === 'all' ? 'all_tasks' : $filter)) }}
                </button>
            @endforeach
        </div>
        @forelse ($this->tasks as $entry)
            <article class="campus-card" wire:key="{{ $this->getId() }}.table.records.{{ $entry['task']->id }}">
                <div class="campus-heading">
                    <div>
                        <small>{{ $entry['task']->lectureClass?->course?->name }} · {{ $entry['task']->lectureClass?->name }}</small>
                        <h2>{{ $entry['task']->title }}</h2>
                    </div>
                    <span @class(['pill', 'warn' => $entry['state'] === 'late'])>{{ __('student_home.'.$entry['state']) }}</span>
                </div>
                <p>{{ __('academic.class_data.assignments.due') }} · {{ $entry['task']->due_at->translatedFormat('d M Y, H:i') }}</p>
                <div class="entry">
                    <div>
                        @if ($entry['submission'])
                            <small>{{ __('student_home.sent') }} · {{ $entry['submission']->created_at->translatedFormat('d M Y, H:i') }}</small>
                            @if ($entry['state'] === 'graded')
                                <h3>{{ __('academic.class_data.assignments.score') }} · {{ $entry['submission']->score }}/100</h3>
                                @if (filled($entry['submission']->feedback))
                                    <p>{{ __('academic.class_data.assignments.feedback') }} · {{ $entry['submission']->feedback }}</p>
                                @endif
                            @endif
                        @else
                            <p>{{ Str::limit($entry['task']->instructions, 160) }}</p>
                        @endif
                    </div>
                    <div class="tools">
                        {{ (clone $this->getTable()->getAction('details'))->record($entry['task']) }}
                        @if ($entry['state'] === 'pending')
                            {{ (clone $this->getTable()->getAction('submit'))->record($entry['task']) }}
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="campus-card">{{ __('student_home.no_tasks') }}</div>
        @endforelse
    </main>
    <x-filament-actions::modals />
</div>
