<div class="campus">
    @include('filament.student.navigation', ['active' => 'evaluation'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <section class="campus-card">
            <div class="campus-heading">
                <div>
                    <small>{{ __('student_home.evaluated') }}</small>
                    <h2>{{ $this->evaluations['done'] }} / {{ $this->evaluations['total'] }}</h2>
                </div>
                <div class="tools">
                    <select class="field" wire:model.live="period" aria-label="{{ __('academic.fields.academic_period') }}">
                        <option value="">{{ __('student_home.all_periods') }}</option>
                        @foreach ($this->periods as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <a class="action light" href="{{ $this->shortcuts['khs']['url'] }}">{{ __('student_home.khs') }} →</a>
                </div>
            </div>
            @if ($this->evaluations['total'])
                <progress value="{{ $this->evaluations['done'] }}" max="{{ $this->evaluations['total'] }}" aria-label="{{ __('student_home.evaluated') }}"></progress>
            @endif
        </section>
        @forelse ($this->evaluations['rows'] as $row)
            <article class="campus-card" wire:key="{{ $this->getId() }}.table.records.{{ $row['item']->id }}">
                <div class="campus-heading">
                    <div>
                        <small>{{ $row['item']->studyPlan->academicPeriod?->name }} · {{ $row['item']->course?->code }} · {{ $row['item']->courseClass?->name }}</small>
                        <h2>{{ $row['item']->course?->name }}</h2>
                        <p>{{ $row['item']->courseClass?->lecturers->first()?->display_name ?? '—' }}</p>
                    </div>
                    <span @class(['pill', 'warn' => ! $row['response']])>{{ $row['response'] ? __('academic.edom.status_submitted') : __('academic.edom.status_pending') }}</span>
                </div>
                @if ($row['response'])
                    <div class="entry">
                        <strong>{{ __('academic.edom.fields.average_score') }} · {{ number_format($row['response']->average_score, 2) }} / 5</strong>
                        @if (filled($row['response']->comment))
                            {{ (clone $this->getTable()->getAction('view_comment'))->record($row['item']) }}
                        @endif
                    </div>
                @else
                    {{ (clone $this->getTable()->getAction('submit_edom'))->record($row['item']) }}
                @endif
            </article>
        @empty
            <p class="campus-card">{{ __('student_home.no_eval') }}</p>
        @endforelse
    </main>
    <x-filament-actions::modals />
</div>
