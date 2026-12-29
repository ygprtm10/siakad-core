<div class="campus lecturer" id="home">
    @include('filament.student.home-styles')
    <style>
        .lecturer .campus-hero{background:linear-gradient(115deg,#103553,#12596a 62%,#258480)}
        .lecturer main{display:grid;grid-template-columns:minmax(0,1fr);gap:22px}
        .lecturer .service-groups{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:12px}
        .lecturer .service-groups h3{color:var(--muted);font-size:13px}
        .lecturer .service-groups .campus-links{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .lecturer .service-groups .campus-links a{justify-content:center;padding:10px 6px}
        .lecturer .service-groups .campus-links a:is(:hover,:focus-visible){border-color:var(--accent)}
        @media(max-width:900px){
            .lecturer .service-groups{grid-template-columns:100%}
            .lecturer .service-groups .campus-links{grid-template-columns:repeat(auto-fit,minmax(min(100%,130px),1fr))}
            .lecturer .service-groups .campus-links a{flex-direction:row;text-align:left;justify-content:flex-start;font-size:12px}
            .lecturer .service-groups .campus-links svg{flex:none;width:34px;height:34px;padding:8px;border-radius:10px}
        }
        @media(max-width:420px){
            .lecturer .service-groups .campus-links{grid-template-columns:repeat(2,minmax(0,1fr))}
            .lecturer .service-groups .campus-links a{gap:6px;font-size:11px}
        }
        .lecturer .campus-links a{background:var(--paper);padding:16px 4px;border:1px solid var(--line)}
        .lecturer .teaching{display:grid;gap:18px;align-content:start;min-width:0}
        .lecturer .campus-card h3{font-size:17px;font-weight:700}
        .lecturer .campus-row{flex-wrap:wrap}
        .lecturer button.pill{padding:9px 14px;background:var(--paper);border:1px solid var(--line);border-radius:12px;color:var(--accent);font-weight:650;cursor:pointer}
        .lecturer button.pill[aria-pressed=true]{background:#007467;color:white}
        .lecturer .campus-heading{flex-wrap:wrap}
        .lecturer .course-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
        .lecturer .course-actions a{font-weight:600;color:var(--accent);background:var(--bg);padding:10px 14px;border-radius:10px}
        @media(max-width:760px){.lecturer .campus-stats{grid-template-columns:repeat(3,1fr)}}
    </style>
    @include('filament.academic.pages.lecturer-header', ['inClasses' => $this->showClasses || $this->section, 'links' => $this->services, 'onHome' => ! $this->service && ! $this->showClasses && ! $this->section])
    <main class="campus-width">
        @if ($this->service === 'agenda')
            @include('filament.academic.pages.lecturer-agenda', $this->agenda)
        @elseif ($this->service === 'grade_history')
            @include('filament.academic.pages.lecturer-grade-history')
        @elseif ($this->service === 'workload')
            @include('filament.academic.pages.lecturer-workload', $this->workload)
        @elseif ($this->service === 'rps_edit')
            <h2>{{ __('lecturer_home.rps_edit') }}</h2>
            @forelse ($this->developedCourses as $course)
                <article class="campus-card" wire:key="rps-course-{{ $course->id }}">
                    <h3>{{ $course->code }} · {{ $course->name }}</h3>
                    @livewire(\App\Livewire\Academic\LecturerRpsEditor::class, ['courseId' => $course->id], key('rps-editor-'.$course->id))
                    @livewire(\App\Livewire\Academic\LecturerRpsSessionEditor::class, ['courseId' => $course->id], key('rps-session-editor-'.$course->id))
                </article>
            @empty
                <p>{{ __('lecturer_home.no_rps_developers') }}</p>
            @endforelse
        @elseif ($this->service === 'eligibility')
            @include('filament.academic.pages.lecturer-eligibility')
        @elseif ($this->service === 'activities')
            @include('filament.academic.pages.lecturer-activities')
        @elseif ($this->service === 'proposals')
            @include('filament.academic.pages.lecturer-proposals')
        @elseif ($this->service === 'timetable')
            @include('filament.academic.pages.lecturer-timetable', $this->timetable)
        @elseif ($this->service === 'calendar')
            @include('filament.academic.pages.lecturer-calendar', $this->calendar)
        @elseif (in_array($this->service, ['contract', 'exams', 'forum', 'materials'], true))
            @include('filament.academic.pages.lecturer-records', ['lecture' => $this->lecture])
        @elseif ($this->section || $this->showClasses)
            @include('filament.academic.pages.lecturer-classes', ['selected' => $this->selectedClass])
        @else
        <section class="campus-hero">
            @include('filament.student.campus-art')
            <div class="campus-identity">
                <span class="campus-period"><x-heroicon-o-calendar-days />{{ $this->period?->name ?? __('lecturer_home.no_period') }}</span>
                <h1>{{ auth()->user()->lecturer->display_name }}</h1>
                <p>{{ __('lecturer_home.portal') }}</p>
            </div>
            <dl class="campus-stats">
                <div><dt>{{ __('lecturer_home.classes') }}</dt><dd>{{ $this->teaching->count() }}</dd></div>
                <div><dt>{{ __('lecturer_home.students') }}</dt><dd>{{ $this->teaching->sum('participants') }}</dd></div>
                <div><dt>{{ __('lecturer_home.meetings') }}</dt><dd>{{ $this->teaching->sum('meetings_count') }}</dd></div>
            </dl>
        </section>
        <section class="campus-card" wire:poll.120s.visible aria-live="polite">
            <div class="campus-heading">
                <h2>{{ __('lecturer_home.inbox') }}</h2>
                <button class="pill" wire:click="$refresh">{{ __('lecturer_home.refresh') }}</button>
            </div>
            @forelse ($this->pendingWork as $key => $count)
                <details class="campus-row">
                    <summary style="cursor:pointer"><strong>{{ $count }}</strong> {{ __('lecturer_home.pending_'.$key) }}</summary>
                    @foreach ($this->pendingDetails[$key] ?? [] as $item)
                        <p><a href="{{ $item['url'] }}">{{ $item['label'] }} →</a></p>
                    @endforeach
                    @if ($count > 20)
                        <small>{{ __('lecturer_home.pending_preview', ['count' => 20]) }}</small>
                    @endif
                    <p><a href="{{ $this->services[$key]['url'] }}">{{ __('lecturer_home.view_work') }} →</a></p>
                </details>
            @empty
                <p>{{ __('lecturer_home.inbox_empty') }}</p>
            @endforelse
        </section>
        <section id="services">
            <h2>{{ __('lecturer_home.services') }}</h2>
            <div class="service-groups">
                @foreach (['teaching' => ['attendance', 'grades', 'tasks', 'materials', 'forum', 'contract', 'rps_edit', 'grade_history'], 'guidance' => ['advising', 'consult', 'proposals', 'thesis', 'activities'], 'planning' => ['agenda', 'timetable', 'calendar', 'exams', 'eligibility', 'workload']] as $group => $keys)
                    <section>
                        <h3>{{ __('lecturer_home.'.$group) }}</h3>
                        <div class="campus-links">
                            @foreach ($keys as $key)
                                @isset($this->services[$key])
                                    <a href="{{ $this->services[$key]['url'] }}">
                                        <x-dynamic-component :component="$this->services[$key]['icon']" />
                                        {{ __('lecturer_home.'.($key === 'eligibility' ? 'report_blocked' : $key)) }}
                                    </a>
                                @endisset
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </section>
        <div class="campus-grid">
            <section class="teaching" id="schedule" x-data="{ today: false }">
                <div class="campus-heading">
                    <h2>{{ __('lecturer_home.heading') }}</h2>
                    <button class="pill" type="button" x-on:click="today = !today" x-bind:aria-pressed="today">
                        <span x-show="!today">{{ __('lecturer_home.today') }}</span>
                        <span x-show="today" x-cloak>{{ __('lecturer_home.all') }}</span>
                    </button>
                </div>
                @if ($this->teaching->isNotEmpty() && ! $this->teaching->contains(fn ($class) => $class->day_of_week?->value === now()->isoWeekday()))
                    <p class="campus-card" x-cloak x-show="today">{{ __('lecturer_home.empty') }}</p>
                @endif
                @forelse ($this->teaching->groupBy(fn ($class) => $class->day_of_week?->value ?? 8)->sortKeys() as $day => $classes)
                    <div class="campus-card" x-show="!today || {{ $day }} === {{ now()->isoWeekday() }}">
                        <h3>{{ $day === 8 ? __('lecturer_home.unset') : __('academic.days.'.$day) }}</h3>
                        @foreach ($classes as $class)
                            <article class="campus-row">
                                <time>{{ substr((string) $class->start_time, 0, 5) ?: '—' }}<small>{{ substr((string) $class->end_time, 0, 5) }}</small></time>
                                <div>
                                    <small>{{ $class->course?->code }} · {{ $class->name }} · {{ $class->room?->name ?? '—' }}</small>
                                    {{ $class->course?->name }}
                                    <small>{{ __('lecturer_home.students') }} {{ $class->participants }} · {{ __('lecturer_home.meetings') }} {{ $class->meetings_count }}</small>
                                    <div class="course-actions">
                                        <a href="?section={{ $class->id }}">{{ __('lecturer_home.detail') }}</a>
                                        @foreach (['attendance', 'grades'] as $key)
                                            @isset($this->services[$key])
                                                <a href="{{ $this->services[$key]['url'] }}?class={{ $class->id }}">{{ __('lecturer_home.'.($key === 'eligibility' ? 'report_blocked' : $key)) }} →</a>
                                            @endisset
                                        @endforeach
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @empty
                    <p class="campus-card">{{ __('lecturer_home.no_classes') }}</p>
                @endforelse
            </section>
            <div>@livewire(\App\Filament\Academic\Widgets\AnnouncementFeed::class)</div>
        </div>
        @endif
    </main>
    <x-filament-actions::modals />
</div>
