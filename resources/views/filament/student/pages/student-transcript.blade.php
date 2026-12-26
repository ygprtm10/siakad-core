<div class="campus">
    @include('filament.student.navigation', ['active' => 'transcript'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <section class="campus-card">
            <div class="campus-heading">
                <h2>{{ __('academic.student_portal.transcript.summary_section') }}</h2>
                <div class="tools">
                    <a class="action light" href="{{ $this->shortcuts['khs']['url'] }}">{{ __('student_home.khs') }}</a>
                    @if ($this->transcript['pdf_url'])
                        <a class="action" href="{{ $this->transcript['pdf_url'] }}" target="_blank" rel="noopener">{{ __('academic.actions.print_transcript_pdf') }}</a>
                    @endif
                </div>
            </div>
            <div class="facts">
                <div><small>{{ __('student_home.gpa') }}</small><strong>{{ number_format($this->transcript['cumulative_gpa'], 2) }}</strong></div>
                <div><small>{{ __('student_home.credits') }}</small><strong>{{ $this->transcript['earned_credits'] }}</strong></div>
                <div><small>{{ __('academic.student_portal.transcript.total_attempted_credits') }}</small><strong>{{ $this->transcript['total_credits'] }}</strong></div>
            </div>
            <p>{{ __('academic.settings.fields.repeat_course_grade_policy') }} · {{ $this->transcript['policy_label'] }}</p>
        </section>
        @forelse ($this->transcript['transcript_items']->groupBy('studyPlan.academicPeriod.code')->sortKeysDesc() as $period => $items)
            <section class="campus-card">
                <div class="campus-heading"><h2>{{ $items->first()->studyPlan->academicPeriod?->name ?? $period }}</h2></div>
                @foreach ($items as $item)
                    <article class="entry">
                        <div>
                            <small>{{ $item->course?->code }} · {{ $item->credits }} SKS</small>
                            <h3>{{ $item->course?->name }}</h3>
                            <p>{{ __('academic.grades.fields.numeric_score') }} {{ number_format($item->numeric_score, 2) }} · {{ __('academic.grades.fields.grade_point') }} {{ number_format($item->grade_point, 2) }} · {{ __('academic.grades.fields.quality_points') }} {{ number_format($item->credits * $item->grade_point, 2) }}</p>
                        </div>
                        <span @class(['pill', 'warn' => ! $item->is_passing])>{{ $item->grade_letter }} · {{ $item->is_passing ? __('student_home.passed') : __('student_home.failed') }}</span>
                    </article>
                @endforeach
            </section>
        @empty
            <p class="campus-card">{{ __('student_home.no_grades') }}</p>
        @endforelse
    </main>
    <x-filament-actions::modals />
</div>
