<div class="campus-heading">
    <h2>{{ __('lecturer_home.'.$this->service) }}</h2>
    <a href="{{ url('/academic') }}#services">← {{ __('lecturer_home.services') }}</a>
</div>
@if ($lecture)
    <section class="campus-card">
        <form class="campus-heading" method="get" action="{{ url('/academic') }}">
            <input type="hidden" name="service" value="{{ $this->service }}">
            <select name="lecture" aria-label="{{ __('lecturer_home.classes') }}" style="max-width:100%;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper)">
                @foreach ($this->assignedLectures as $option)
                    <option value="{{ $option->id }}" @selected($option->is($lecture))>{{ $option->academicPeriod?->name }} · {{ $option->course?->name }} · {{ $option->name }}</option>
                @endforeach
            </select>
            <button class="pill">{{ __('lecturer_home.show') }}</button>
        </form>
        <h3>{{ $lecture->course?->name }} · {{ $lecture->name }}</h3>
        @if ($this->service === 'forum')
            @include('filament.academic.pages.lecturer-forum')
        @elseif ($this->service === 'materials')
            @include('filament.academic.pages.lecturer-materials')
        @elseif ($this->service === 'contract')
            <h4>{{ __('lecturer_home.teachers') }}</h4>
            @foreach ($lecture->lecturers()->with('employee')->get() as $teacher)
                <div class="campus-row">
                    <strong>{{ $teacher->employee?->full_name_with_titles ?? '—' }}</strong>
                    @if ($teacher->is_primary) · {{ __('lecturer_home.primary_teacher') }} @endif
                    · {{ $teacher->sks_load }} SKS
                </div>
            @endforeach
            <div style="white-space:pre-line;margin-block:16px">{{ html_entity_decode(strip_tags(str_ireplace(['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $lecture->contract_content))) }}</div>
            @if ($url = $lecture->contract_document_url)
                <div class="course-actions"><a href="{{ $url }}" target="_blank" rel="noopener">{{ $lecture->contract_document_filename }} ↗</a></div>
            @elseif (blank($lecture->contract_content))
                <p>{{ __('lecturer_home.no_contract') }}</p>
            @endif
        @else
            @forelse ($this->exams as $exam)
                <details style="border-top:1px solid var(--line);padding:16px 0">
                    <summary style="cursor:pointer">
                        <strong>{{ strtoupper($exam->exam_type) }} · {{ __('lecturer_home.group') }} {{ $exam->group_number }}</strong>
                        · {{ $exam->exam_date->format('d/m/Y') }} · {{ $exam->time_range }}
                        · {{ $exam->room_display_label }} · {{ __('lecturer_home.exam_students') }} ({{ $exam->participants->count() }})
                    </summary>
                    @forelse ($exam->participants as $participant)
                        <div class="campus-row">
                            <strong>{{ __('lecturer_home.seat') }} {{ $participant->seat_number }}</strong>
                            {{ $participant->enrollment->student_nim }} · {{ $participant->enrollment->student_name }}
                        </div>
                    @empty
                        <p>{{ __('lecturer_home.no_exam_students') }}</p>
                    @endforelse
                </details>
            @empty
                <p>{{ __('lecturer_home.no_exams') }}</p>
            @endforelse
        @endif
    </section>
@else
    <p class="campus-card">{{ __('lecturer_home.no_lectures') }}</p>
@endif
