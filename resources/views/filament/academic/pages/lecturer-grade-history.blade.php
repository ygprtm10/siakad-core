<div class="campus-heading">
    <h2>{{ __('lecturer_home.grade_history') }}</h2>
    @if ($this->selectedClass)
        <a href="?service=grade_history">← {{ __('lecturer_home.classes') }}</a>
    @endif
</div>
@if ($this->selectedClass)
    <section class="campus-card" x-data="{ search: '' }">
        <h3>{{ $this->selectedClass->course?->name }} · {{ $this->selectedClass->name }}</h3>
        <small>{{ __('lecturer_home.grade_history_limit') }}</small>
        <input type="search" x-model="search" placeholder="{{ __('lecturer_home.search_students') }}"
            style="width:100%;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper)">
        @forelse ($this->gradeHistory as $entry)
            <article class="campus-row" x-show="$el.textContent.toLowerCase().includes(search.trim().toLowerCase())">
                <div>
                    <strong>{{ $entry['student'] ?? '—' }}</strong>
                    <small>{{ $entry['date']?->format('d/m/Y H:i') }}</small>
                </div>
                <div>
                    @foreach ($entry['new'] + $entry['old'] as $field => $value)
                        <p>{{ __('academic.grades.fields.'.$field) }} ·
                            {{ isset($entry['old'][$field]) ? (is_bool($entry['old'][$field]) ? (int) $entry['old'][$field] : $entry['old'][$field]) : '—' }}
                            → {{ isset($entry['new'][$field]) ? (is_bool($entry['new'][$field]) ? (int) $entry['new'][$field] : $entry['new'][$field]) : '—' }}
                        </p>
                    @endforeach
                </div>
            </article>
        @empty
            <p>{{ __('lecturer_home.no_grade_history') }}</p>
        @endforelse
    </section>
@else
    @forelse ($this->teaching as $class)
        <article class="campus-card">
            <a href="?service=grade_history&amp;section={{ $class->id }}">{{ $class->course?->name }} · {{ $class->name }} →</a>
        </article>
    @empty
        <p>{{ __('lecturer_home.no_classes') }}</p>
    @endforelse
@endif
