@php
    ['sessions' => $sessions, 'start' => $start, 'periods' => $periods, 'period' => $period] = $this->timetable;
@endphp
<div class="campus-heading">
    <h2>{{ __('lecturer_home.timetable') }}</h2>
    <a href="{{ url('/academic') }}#schedule">{{ __('lecturer_home.heading') }} →</a>
</div>
<section class="campus-card">
    <form class="campus-heading">
        <input type="hidden" name="service" value="timetable">
        <select style="max-width:100%;background:var(--paper)" name="semester" aria-label="{{ __('academic.fields.academic_period') }}">
            @foreach ($periods as $id => $name)
                <option value="{{ $id }}" @selected($period == $id)>{{ $name }}</option>
            @endforeach
        </select>
        <input type="date" name="week" value="{{ $start->toDateString() }}" aria-label="{{ __('lecturer_home.week') }}">
        <button class="pill">{{ __('lecturer_home.week') }}</button>
        <button class="pill" name="week" value="semester">{{ __('lecturer_home.semester') }}</button>
    </form>
    @if ($this->week !== 'semester')
        <div class="campus-heading" style="margin:18px 0">
            <a href="?service=timetable&amp;semester={{ $period }}&amp;week={{ $start->copy()->subWeek()->toDateString() }}">← {{ __('lecturer_home.previous') }}</a>
            <strong>{{ $start->format('d/m/Y') }} – {{ $start->copy()->addDays(6)->format('d/m/Y') }}</strong>
            <a href="?service=timetable&amp;semester={{ $period }}&amp;week={{ $start->copy()->addWeek()->toDateString() }}">{{ __('lecturer_home.next') }} →</a>
        </div>
    @endif
    @forelse ($sessions->groupBy('formatted_session_date') as $day => $entries)
        <h3 style="margin-top:18px">{{ $day }}</h3>
        @foreach ($entries as $entry)
            <div class="campus-row">
                <time>{{ $entry->time_range }}</time>
                <div>{{ $entry->lectureClass->course?->name }} · {{ $entry->lectureClass->name }} · #{{ $entry->session_number }}
                    <small>{{ $entry->room_display_label ?: $entry->location }} · {{ html_entity_decode(strip_tags((string) ($entry->actual_topic ?: $entry->planned_topic))) }}</small>
                </div>
            </div>
        @endforeach
    @empty
        <p>{{ __('lecturer_home.no_sessions') }}</p>
    @endforelse
</section>
