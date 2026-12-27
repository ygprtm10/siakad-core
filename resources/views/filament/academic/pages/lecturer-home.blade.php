<div class="campus lecturer" id="home">
    @include('filament.student.home-styles')
    <style>
        .lecturer .campus-hero{background:linear-gradient(115deg,#103553,#12596a 62%,#258480)}
        .lecturer .campus-links{grid-template-columns:repeat(6,1fr)}
        .lecturer .campus-links a{background:var(--paper);padding:16px 4px;border:1px solid var(--line)}
        .lecturer .teaching{display:grid;gap:18px;align-content:start;min-width:0}
        .lecturer .campus-card h3{font-size:17px;font-weight:700}
        .lecturer .campus-row{flex-wrap:wrap}
        .lecturer button.pill{padding:9px 14px;background:var(--paper);border:1px solid var(--line);border-radius:12px;color:var(--accent);font-weight:650;cursor:pointer}
        .lecturer button.pill[aria-pressed=true]{background:#007467;color:white}
        .lecturer .campus-heading{flex-wrap:wrap}
        .lecturer .course-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
        .lecturer .course-actions a{font-weight:600;color:var(--accent);background:var(--bg);padding:10px 14px;border-radius:10px}
        @media(max-width:760px){.lecturer .campus-nav{overflow-x:auto;justify-content:safe space-around;gap:2px}.lecturer .campus-nav a{flex-shrink:0}.lecturer .campus-links{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.lecturer .campus-stats{grid-template-columns:repeat(3,1fr)}}
    </style>
    @include('filament.academic.pages.lecturer-header', ['inClasses' => $this->showClasses || $this->section, 'links' => $this->services])
    <main class="campus-width">
        @if ($this->service === 'activities')
            @include('filament.academic.pages.lecturer-activities')
        @elseif ($this->service === 'proposals')
            @include('filament.academic.pages.lecturer-proposals')
        @elseif ($this->service === 'timetable')
            @include('filament.academic.pages.lecturer-timetable')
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
                <a class="campus-row" href="{{ $this->services[$key]['url'] }}">
                    <strong>{{ $count }}</strong>
                    {{ __('lecturer_home.pending_'.$key) }} →
                </a>
            @empty
                <p>{{ __('lecturer_home.inbox_empty') }}</p>
            @endforelse
        </section>
        <section id="services">
            <h2>{{ __('lecturer_home.services') }}</h2>
            <div class="campus-links">
                @foreach ($this->services as $key => $link)
                    <a href="{{ $link['url'] }}">
                        <x-dynamic-component :component="$link['icon']" />{{ __('lecturer_home.'.$key) }}
                    </a>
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
                                                <a href="{{ $this->services[$key]['url'] }}?class={{ $class->id }}">{{ __('lecturer_home.'.$key) }} →</a>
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
