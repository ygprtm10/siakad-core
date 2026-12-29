<style>
    .lecturer .sections{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,315px),1fr));gap:18px}
    .lecturer .section-card{display:grid;gap:12px;align-content:start;overflow-wrap:anywhere}
    .lecturer .section-card small{color:var(--muted)}
    .lecturer .section-card a,.lecturer .back{color:var(--accent);font-weight:650}
    .lecturer .section-card a:hover,.lecturer .back:hover{text-decoration:underline}
    .lecturer .section-card .campus-row{gap:12px}
    .lecturer .class-tabs{display:flex;gap:8px;flex-wrap:wrap}

</style>
<div class="campus-heading">
    <h2>{{ __('lecturer_home.'.($selected ? 'detail' : 'list')) }}</h2>
    <small>{{ $this->period?->name ?? __('lecturer_home.no_period') }}</small>
</div>
@if ($selected)
    <a class="back" href="?classes=1">← {{ __('lecturer_home.list') }}</a>
    <section class="campus-card section-card" x-data="{ panel: 'overview' }">
        <small>{{ $selected->course?->code }} · {{ $selected->studyProgram?->name }}</small>
        <h2>{{ $selected->course?->name }} · {{ $selected->name }}</h2>
        <div class="class-tabs">
            @foreach (['overview', 'students', 'meetings', 'rps', 'edom'] as $key)
                <button type="button" class="pill" x-on:click="panel = '{{ $key }}'" x-bind:aria-pressed="panel === '{{ $key }}'">
                    {{ __('lecturer_home.'.$key) }}
                    @if ($key === 'students') ({{ $selected->participants }}) @endif
                    @if ($key === 'meetings') ({{ $selected->meetings_count }}) @endif
                </button>
            @endforeach
        </div>
        <div x-show="panel === 'overview'">
            <div class="campus-row">
                <x-heroicon-o-calendar-days width="20" height="20" />
                {{ $selected->schedule_label === '-' ? __('lecturer_home.unset') : $selected->schedule_label }}
                · {{ $selected->room?->name ?? '—' }}
            </div>
            <div class="course-actions">
                @foreach (['attendance', 'grades'] as $key)
                    @isset($this->services[$key])
                        <a href="{{ $this->services[$key]['url'] }}?class={{ $selected->id }}">{{ __('lecturer_home.'.$key) }} →</a>
                    @endisset
                @endforeach
            </div>
        </div>
        <div x-show="panel === 'overview'" class="course-actions">
            <a href="?service=grade_history&amp;section={{ $selected->id }}">{{ __('lecturer_home.grade_history') }} →</a>
            @foreach (['attendance', 'grades', 'blocked'] as $report)
                <a target="_blank" rel="noopener" href="{{ route('academic.lecturer.report', [$selected->id, $report]) }}">{{ __('lecturer_home.report_'.$report) }} ↗</a>
            @endforeach
        </div>
        <div x-cloak x-show="panel === 'edom'">
            @if ($this->evaluationSummary['count'])
                <div class="campus-heading">
                    <h3>{{ __('lecturer_home.edom_mean') }} · {{ number_format($this->evaluationSummary['average'], 2) }} / 5</h3>
                    <small>{{ __('lecturer_home.responses') }} · {{ $this->evaluationSummary['count'] }} / {{ $this->evaluationSummary['participants'] }}</small>
                </div>
                <p>{{ __('lecturer_home.open_responses') }} · {{ $this->evaluationSummary['comments_count'] }}</p>
                @if ($this->evaluationSummary['comments']->isNotEmpty())
                    <details>
                        <summary>{{ __('lecturer_home.open_responses') }}</summary>
                        @foreach ($this->evaluationSummary['comments'] as $comment)
                            <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $comment }}</p>
                        @endforeach
                    </details>
                @elseif ($this->evaluationSummary['comments_count'] > 0)
                    <small>{{ __('lecturer_home.comments_suppressed') }}</small>
                @endif
                @foreach ($this->evaluationSummary['questions'] as $question)
                    <div class="campus-row">
                        <strong>{{ number_format($question['average'], 2) }} / 5</strong>
                        {{ $question['label'] }}
                    </div>
                @endforeach
            @else
                <p>{{ __('lecturer_home.no_edom') }}</p>
            @endif
        </div>
        <div x-cloak x-show="panel === 'rps'">
            @include('filament.academic.pages.lecturer-rps', \App\Filament\Academic\LecturerServices::learningPlan($selected->course))
        </div>
        <div x-cloak x-show="panel === 'students'" x-data="{ search: '' }">
            <div class="course-actions">
                <input type="search" x-model="search" aria-label="{{ __('lecturer_home.search_students') }}"
                    placeholder="{{ __('lecturer_home.search_students') }}" style="padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper);max-width:100%">
                <a target="_blank" rel="noopener" href="{{ route('academic.lecturer.report', [$selected->id, 'students']) }}">{{ __('lecturer_home.print') }} ↗</a>
            </div>
        <ol>
            @forelse ($selected->studyPlanItems->sortBy('studyPlan.student.full_name') as $item)
                <li class="campus-row" x-show="$el.textContent.toLowerCase().includes(search.trim().toLowerCase())">
                    {{ $loop->iteration }}. {{ $item->studyPlan?->student?->full_name ?? '—' }} · {{ $item->studyPlan?->student?->nim }}
                </li>
            @empty
                <li>{{ __('lecturer_home.no_students') }}</li>
            @endforelse
        </ol>
        </div>
        <div x-cloak x-show="panel === 'meetings'" x-data="{ search: '' }">
            <div class="course-actions">
                <input type="search" x-model="search" aria-label="{{ __('lecturer_home.search_sessions') }}"
                    placeholder="{{ __('lecturer_home.search_sessions') }}" style="padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper);max-width:100%">
                <a target="_blank" rel="noopener" href="{{ route('academic.lecturer.report', [$selected->id, 'meetings']) }}">{{ __('lecturer_home.print') }} ↗</a>
                @isset($this->services['attendance'])
                    <a href="{{ $this->services['attendance']['url'] }}?class={{ $selected->id }}">{{ __('lecturer_home.attendance') }} →</a>
                @endisset
            </div>
        <ol>
            @forelse ($selected->meetings as $meeting)
                <li class="campus-row" x-show="$el.textContent.toLowerCase().includes(search.trim().toLowerCase())">
                    <strong>#{{ $meeting->meeting_number }}</strong>
                    <small>{{ $meeting->meeting_date?->format('d/m/Y') }}</small>
                    <details>
                        <summary>{{ $meeting->topic }}</summary>
                        <p>{{ $meeting->notes ?: '—' }}</p>
                    </details>
                </li>
            @empty
                <li>{{ __('lecturer_home.no_meetings') }}</li>
            @endforelse
        </ol>
        </div>
    </section>
@else
    <div class="sections">
        @forelse ($this->teaching as $class)
            <article class="campus-card section-card">
                <small>{{ $class->course?->code }} · {{ $class->name }}</small>
                <h3>{{ $class->course?->name }}</h3>
                <p>{{ $class->schedule_label === '-' ? __('lecturer_home.unset') : $class->schedule_label }} · {{ $class->room?->name ?? '—' }}</p>
                <small>{{ __('lecturer_home.students') }} {{ $class->participants }} · {{ __('lecturer_home.meetings') }} {{ $class->meetings_count }}</small>
                <a href="?section={{ $class->id }}">{{ __('lecturer_home.detail') }} →</a>
            </article>
        @empty
            <p class="campus-card">{{ __('lecturer_home.no_classes') }}</p>
        @endforelse
    </div>
@endif
