<div class="campus">
    @include('filament.student.navigation', ['active' => 'project'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <section class="campus-card">
            <div class="campus-heading">
                <h2>{{ __('academic.student_portal.final_project.summary_section') }}</h2>
                @foreach ($this->getCachedHeaderActions() as $action)
                    @if ($action->isVisible())
                        {{ $action }}
                    @endif
                @endforeach
            </div>
            @if ($this->project)
                <div class="entry">
                    <h3>{{ $this->project->title }}</h3>
                    <x-filament::badge :color="$this->project->status?->getColor() ?? 'gray'">{{ $this->project->status?->getLabel() }}</x-filament::badge>
                </div>
                @if (filled($this->project->rejection_note))
                    <div class="notice">
                        <strong>{{ __('academic.final_projects.fields.rejection_note') }}</strong>
                        <p>{{ $this->project->rejection_note }}</p>
                    </div>
                @endif
                @if (filled($this->project->abstract))
                    <details>
                        <summary>{{ __('academic.final_projects.fields.abstract') }}</summary>
                        <p class="whitespace-pre-wrap">{{ $this->project->abstract }}</p>
                    </details>
                @endif
            @else
                <p>{{ __('academic.student_portal.final_project.not_submitted') }}</p>
            @endif
        </section>
        @if ($this->project)
            <div class="split">
                <section class="campus-card">
                    @foreach (['firstSupervisor' => 'first_supervisor', 'secondSupervisor' => 'second_supervisor'] as $relation => $field)
                        <div class="entry">
                            <div><small>{{ __('academic.final_projects.fields.'.$field) }}</small>
                            <h3>{{ $this->project->{$relation}?->display_name ?? '—' }}</h3></div>
                        </div>
                    @endforeach
                    <div class="entry">
                        <div>
                            <small>{{ __('academic.final_projects.fields.examiners') }}</small>
                            <h3>{{ implode(', ', array_filter([$this->project->firstExaminer?->display_name, $this->project->secondExaminer?->display_name])) ?: '—' }}</h3>
                        </div>
                    </div>
                    <div class="facts">
                        <div><small>{{ __('academic.final_projects.fields.defense_date') }}</small>
                            <strong>{{ $this->project->defense_date?->translatedFormat('d M Y') ?? '—' }}</strong></div>
                        <div><small>{{ __('academic.final_projects.fields.final_score') }}</small>
                            <strong>{{ $this->project->final_score === null ? '—' : number_format($this->project->final_score, 2).' ('.($this->project->grade_letter ?? '—').')' }}</strong></div>
                    </div>
                </section>
                <section class="campus-card">
                    <div class="campus-heading">
                        <h2>{{ __('academic.final_projects.relations.logs') }}</h2>
                        <span class="pill">{{ $this->project->logs->count() }}</span>
                    </div>
                    @forelse ($this->project->logs as $log)
                        <article class="entry">
                            <div>
                                <small>{{ $log->guidance_date?->translatedFormat('d M Y') }} · {{ $log->lecturer?->full_name }}</small>
                                <p class="whitespace-pre-wrap">{{ $log->notes }}</p>
                            </div>
                            <span @class(['pill', 'warn' => ! $log->is_verified])>{{ $log->is_verified ? __('student_home.verified') : __('student_home.waiting') }}</span>
                        </article>
                    @empty
                        <p>{{ __('student_home.no_logs') }}</p>
                    @endforelse
                </section>
            </div>
        @endif
    </main>
    <x-filament-actions::modals />
</div>
