<div class="campus" id="home">
    @include('filament.student.home-styles')
    <header class="campus-top">
        <div class="campus-width">
            <a href="#home" class="campus-brand">
                <x-heroicon-s-academic-cap />
                <span>SIAKAD<small>{{ __('student_home.portal') }}</small></span>
            </a>
            <nav class="campus-nav" aria-label="{{ __('student_home.portal') }}">
                <a href="#home" aria-current="page"><x-heroicon-o-home />{{ __('student_home.home') }}</a>
                @foreach (['schedule', 'tasks', 'billing'] as $key)
                    @isset($this->shortcuts[$key])
                        <a href="{{ $this->shortcuts[$key]['url'] }}">
                            <x-dynamic-component :component="$this->shortcuts[$key]['icon']" />
                            {{ __('student_home.'.$key) }}
                        </a>
                    @endisset
                @endforeach
                <a href="#services"><x-heroicon-o-squares-2x2 />{{ __('student_home.more') }}</a>
            </nav>
            <div class="campus-user"><x-filament-panels::user-menu /></div>
        </div>
    </header>
    <main class="campus-width">
        <section class="campus-hero">
            @include('filament.student.campus-art')
            <div class="campus-identity">
                <span class="campus-period"><x-heroicon-o-calendar-days />{{ $this->metrics['period_name'] }}</span>
                <h1>{{ __('student_home.hello') }}, {{ $this->student?->full_name ?? auth()->user()->name }}!</h1>
                <p>{{ $this->getSubheading() }}</p>
            </div>
            @if ($this->student)
                <dl class="campus-stats">
                    @foreach (['gpa' => 'cumulative_gpa', 'term' => 'semester_gpa', 'credits' => 'earned_credits', 'krs' => 'krs_status_label'] as $key => $metric)
                        <div><dt>{{ __('student_home.'.$key) }}</dt><dd>{{ $this->metrics[$metric] }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </section>
        <section id="services">
            <h2>{{ __('student_home.services') }}</h2>
            <div class="campus-links">
                @foreach ($this->shortcuts as $key => $link)
                    <a href="{{ $link['url'] }}">
                        <x-dynamic-component :component="$link['icon']" />
                        {{ __('student_home.'.$key) }}
                    </a>
                @endforeach
            </div>
        </section>
        <div class="campus-grid">
            <div>
                <section class="campus-card">
                    <div class="campus-heading">
                        <h2>{{ __('student_home.today') }}</h2>
                        <a href="{{ $this->shortcuts['schedule']['url'] }}">{{ __('student_home.all') }} →</a>
                    </div>
                    <p>{{ now()->translatedFormat('l, j F Y') }}</p>
                    @forelse ($this->todayClasses as $class)
                        <div class="campus-row">
                            <time>{{ substr($class->start_time, 0, 5) }}<small>{{ substr($class->end_time, 0, 5) }}</small></time>
                            <div>{{ $class->course?->name }}<small>{{ $class->name }} · {{ $class->room?->name ?? '—' }}</small></div>
                        </div>
                    @empty
                        <div class="campus-empty"><x-heroicon-o-calendar-days />{{ __('student_home.empty') }}</div>
                    @endforelse
                </section>
                @isset($this->shortcuts['tasks'])
                    <section class="campus-card">
                        <div class="campus-heading">
                            <h2>{{ __('student_home.due') }}</h2>
                            <a href="{{ $this->shortcuts['tasks']['url'] }}">{{ __('student_home.all') }} →</a>
                        </div>
                        @forelse ($this->deadlines as $task)
                            <a class="campus-row" href="{{ $this->shortcuts['tasks']['url'] }}">
                                <time>{{ $task->due_at->translatedFormat('d M') }}<small>{{ $task->due_at->format('H:i') }}</small></time>
                                <div>{{ $task->title }}<small>{{ $task->lectureClass?->course?->name }}</small></div>
                            </a>
                        @empty
                            <div class="campus-empty"><x-heroicon-o-check-circle />{{ __('student_home.clear') }}</div>
                        @endforelse
                    </section>
                @endisset
            </div>
            <div>
                @if ($this->student)
                    <section class="campus-card">
                        <div class="campus-heading">
                            <h2>{{ __('student_home.balance') }}</h2>
                            <a href="{{ $this->shortcuts['billing']['url'] }}">{{ __('student_home.billing') }} →</a>
                        </div>
                        <strong class="campus-money">{{ $this->metrics['outstanding_label'] }}</strong>
                        <div class="campus-access">
                            @foreach (['krs_eligible' => 'KRS', 'exam_eligible' => __('academic.student_portal.dashboard.exam_short')] as $key => $label)
                                <span @class(['restricted' => ! $this->metrics[$key]])>{{ $label }} · {{ $this->metrics[$key] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}</span>
                            @endforeach
                        </div>
                    </section>
                @endif
                @livewire(\App\Filament\Academic\Widgets\AnnouncementFeed::class)
            </div>
        </div>
    </main>
    <x-filament-actions::modals />
</div>
