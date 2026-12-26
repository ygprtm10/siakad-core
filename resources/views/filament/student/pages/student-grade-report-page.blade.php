<div class="campus">
    @include('filament.student.navigation', ['active' => 'khs'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <section class="campus-card">
            <div class="campus-heading">
                <select class="field" wire:model.live="selectedPeriodId" aria-label="{{ __('academic.fields.academic_period') }}">
                    @foreach ($this->periodOptions as $opt)
                        <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
                <div class="tools">
                    <a class="action light" href="{{ $this->shortcuts['transcript']['url'] }}">{{ __('student_home.transcript') }}</a>
                    @foreach (['khs', 'transcript'] as $doc)
                        @if ($this->gradeSummary[$doc.'_pdf_url'])
                            <a class="action" href="{{ $this->gradeSummary[$doc.'_pdf_url'] }}" target="_blank" rel="noopener">{{ __('academic.actions.print_'.$doc.'_pdf') }}</a>
                        @endif
                    @endforeach
                </div>
            </div>
            @if ($this->gradeSummary['is_unlocked'])
                <div class="facts">
                    <div><small>{{ __('student_home.term') }}</small><strong>{{ $this->gradeSummary['semester_gpa'] }}</strong></div>
                    <div><small>{{ __('student_home.gpa') }}</small><strong>{{ $this->gradeSummary['cumulative_gpa'] }}</strong></div>
                    <div><small>{{ __('student_home.credits') }}</small><strong>{{ $this->gradeSummary['earned_credits'] }}</strong></div>
                    <span class="pill">{{ __('academic.student_portal.khs.unlocked') }}</span>
                </div>
            @else
                <span class="pill warn">{{ __('academic.student_portal.khs.locked_badge', ['completed' => $this->gradeSummary['completed_classes'], 'total' => $this->gradeSummary['total_classes']]) }}</span>
            @endif
        </section>
        @if (! $this->gradeSummary['is_unlocked'])
            <div class="notice">
                <h2>{{ __('academic.student_portal.khs.locked_heading') }}</h2>
                <p>{{ __('academic.errors.khs_locked_pending_edom', ['pending' => $this->gradeSummary['pending_count'], 'total' => $this->gradeSummary['total_classes']]) }}</p>
            </div>
            @foreach ($this->pendingEdomCards as $card)
                <form class="campus-card" wire:key="edom-{{ $card['class_id'] }}" wire:submit="submitInlineEdom({{ $card['class_id'] }})">
                    <h3>{{ $card['course_code'] }} · {{ $card['course_name'] }} ({{ $card['class_name'] }})</h3>
                    <p>{{ $card['lecturer_name'] }}</p>
                    @foreach ($this->evaluationQuestions as $question)
                        <fieldset class="facts">
                            <legend>{{ $question['order'] }}. {{ $question['text'] }}</legend>
                            @foreach ($this->likertOptions as $likert)
                                <label><input required type="radio" name="rating_{{ $card['class_id'] }}_{{ $question['id'] }}" value="{{ $likert['value'] }}" wire:model="edomAnswers.{{ $card['class_id'] }}.{{ $question['id'] }}"> {{ $likert['label'] }}</label>
                            @endforeach
                        </fieldset>
                    @endforeach
                    <div class="tools">
                        <textarea class="field" aria-label="{{ __('academic.edom.fields.comment') }}" placeholder="{{ __('academic.edom.fields.comment') }}" wire:model="edomComments.{{ $card['class_id'] }}"></textarea>
                        <button type="submit" class="action" wire:loading.attr="disabled">{{ __('academic.actions.fill_edom') }}</button>
                    </div>
                </form>
            @endforeach
        @else
            <section class="campus-card">
                <div class="campus-heading"><h2>{{ __('academic.student_portal.khs.title') }}</h2></div>
                @forelse ($this->gradeRows as $row)
                    <article class="entry">
                        <div>
                            <small>{{ $row['course_code'] }} · {{ $row['class_name'] }} · {{ $row['credits'] }} SKS</small>
                            <h3>{{ $row['course_name'] }}</h3>
                            <p>{{ __('academic.grades.fields.numeric_score') }} {{ $row['numeric_score'] }} · {{ __('academic.grades.fields.grade_point') }} {{ $row['grade_point'] }}</p>
                        </div>
                        <span @class(['pill', 'warn' => ! $row['is_passing']])>{{ $row['grade_letter'] }}</span>
                    </article>
                @empty
                    <p>{{ __('academic.student_portal.khs.empty_description') }}</p>
                @endforelse
            </section>
        @endif
    </main>
    <x-filament-actions::modals />
</div>
