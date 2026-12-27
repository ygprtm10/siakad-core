<div class="campus-heading">
    <h2>{{ __('lecturer_home.calendar') }}</h2>
    <a href="{{ url('/academic') }}#services">← {{ __('lecturer_home.services') }}</a>
</div>
<section class="campus-card">
    <style>
        .lecturer .month-row{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));text-align:center}
        .lecturer .week{border-top:1px solid var(--line);min-height:62px;padding-block:7px}
        .lecturer .month-row a{white-space:nowrap;text-overflow:ellipsis}
        .lecturer .month-row [aria-current]{background:#007467;color:white;border-radius:9px}
        .lecturer .calendar-controls :is(input,select){max-width:100%;background:var(--paper);color:var(--ink);border:1px solid var(--line);border-radius:10px;padding:9px}
        .lecturer .calendar-controls{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    </style>
    <form method="get" class="calendar-controls">
        <input type="hidden" name="service" value="calendar">
        <select name="period" aria-label="{{ __('academic.fields.academic_period') }}" onchange="this.form.elements.month.value='';this.form.requestSubmit()">
            @foreach ($periods as $id => $label)
                <option value="{{ $id }}" @selected($id == $this->calendarPeriod)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="month" name="month" min="1990-01" max="2100-12" aria-label="{{ __('lecturer_home.calendar') }}" value="{{ $date->format('Y-m') }}">
        <button class="pill">{{ __('lecturer_home.show') }}</button>
    </form>
    <div class="campus-heading" style="margin:20px 0">
        <a aria-label="{{ __('lecturer_home.prev_month') }}" href="?service=calendar&amp;period={{ $this->calendarPeriod }}&amp;month={{ $date->copy()->subMonth()->format('Y-m') }}">←</a>
        <h3>{{ $monthTitle }}</h3>
        <a aria-label="{{ __('lecturer_home.next_month') }}" href="?service=calendar&amp;period={{ $this->calendarPeriod }}&amp;month={{ $date->copy()->addMonth()->format('Y-m') }}">→</a>
    </div>
    <div class="month-row">
        @foreach ($weekdays as $day)
            <strong>{{ Str::substr($day, 0, 3) }}</strong>
        @endforeach
    </div>
    @foreach ($weeks as $week)
        <div class="week">
            <div class="month-row">
                @foreach ($week['days'] as $day)
                    <span @if ($day['isToday']) aria-current="date" @endif style="opacity:{{ $day['isCurrentMonth'] ? 1 : 0.4 }}">{{ $day['dayNumber'] }}</span>
                @endforeach
            </div>
            @foreach ($week['lanes'] as $lane)
                <div class="month-row">
                    @foreach ($lane as $bar)
                        @if ($events->contains('id', $bar['id']))
                            <a href="#event-{{ $bar['id'] }}" title="{{ $bar['title'] }}" style="{{ $bar['barStyle'] }}">{{ $bar['label'] }}</a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
    @forelse ($events as $event)
        <article id="event-{{ $event->id }}" class="campus-row">
            <strong>{{ $event->start_date->format('d/m') }} – {{ $event->end_date->format('d/m') }}</strong>
            <div>{{ $event->activity?->name }} {{ $event->is_holiday ? '· '.__('lecturer_home.holiday') : '' }}
                <small>{{ $event->resolved_description }}</small>
            </div>
        </article>
    @empty
        <p>{{ __('lecturer_home.empty_month') }}</p>
    @endforelse
</section>
