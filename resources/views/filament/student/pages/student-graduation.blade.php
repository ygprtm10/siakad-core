<div class="campus">
    @include('filament.student.navigation', ['active' => 'graduation'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        @if (! auth()->user()->student)
            <p class="notice">{{ __('finance.student_portal.widget.no_student_profile') }}</p>
        @else
            <div class="split">
                <section class="campus-card">
                    <div class="campus-heading">
                        <h2>{{ __('academic.student_portal.graduation.status_section') }}</h2>
                        <span class="pill">{{ $this->graduation?->status?->getLabel() ?? __('academic.student_portal.graduation.not_applied') }}</span>
                    </div>
                    @if ($this->graduation)
                        <p>{{ $this->graduation->academicPeriod?->name }}</p>
                        @foreach (['decree_number', 'national_diploma_number', 'graduation_date', 'notes'] as $field)
                            <div class="entry">
                                <div>
                                    <small>{{ __('academic.graduations.fields.'.$field) }}</small>
                                    <h3>{{ $field === 'graduation_date' ? ($this->graduation->graduation_date?->translatedFormat('d F Y') ?? '—') : ($this->graduation->{$field} ?: '—') }}</h3>
                                </div>
                            </div>
                        @endforeach
                    @endif
                    @foreach ($this->getCachedHeaderActions() as $action)
                        @if ($action->isVisible())
                            {{ $action }}
                        @endif
                    @endforeach
                </section>
                <section class="campus-card">
                    <div class="campus-heading">
                        <h2>{{ __('academic.student_portal.graduation.checklist_section') }}</h2>
                        <span class="pill">{{ $this->checklist['done'] }} / {{ count($this->checklist['rows']) }}</span>
                    </div>
                    <progress max="{{ count($this->checklist['rows']) }}" value="{{ $this->checklist['done'] }}" aria-label="{{ __('academic.student_portal.graduation.checklist_section') }}"></progress>
                    @foreach ($this->checklist['rows'] as $key => $row)
                        <div class="entry">
                            <div>
                                <h3>{{ __('academic.graduations.checklist.'.$key) }}</h3>
                                @if ($row['link'] && isset($this->shortcuts[$row['link']]))
                                    <a class="muted" href="{{ $this->shortcuts[$row['link']]['url'] }}">{{ __('student_home.'.$row['link']) }} →</a>
                                @endif
                            </div>
                            <span @class(['pill', 'warn' => ! $row['met']])>
                                @if ($key === 'credits' || $key === 'gpa')
                                    {{ $row['met'] ? __('student_home.complete') : __('student_home.incomplete') }} ·
                                @endif
                                {{ $row['value'] }}
                            </span>
                        </div>
                    @endforeach
                </section>
            </div>
            @if ($this->checklist['missing'])
                <section class="notice">
                    <h2>{{ __('student_home.missing_requirements') }}</h2>
                    <ul>
                        @foreach ($this->checklist['missing'] as $reason)
                            <li>• {{ $reason }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </main>
    <x-filament-actions::modals />
</div>
