<div class="campus-heading">
    <h2>{{ __('lecturer_home.agenda') }}</h2>
    <a href="{{ url('/academic') }}#services">← {{ __('lecturer_home.services') }}</a>
</div>
<section class="campus-card">
    <div class="course-actions">
        <a href="{{ route('academic.lecturer.agenda.export', ['week' => $start->toDateString()]) }}">ICS ↓</a>
    </div>
    <div class="campus-heading">
        <a href="?service=agenda&amp;week={{ $start->copy()->subWeek()->toDateString() }}">← {{ __('lecturer_home.previous') }}</a>
        <strong>{{ $start->format('d/m/Y') }} – {{ $start->copy()->addDays(6)->format('d/m/Y') }}</strong>
        <a href="?service=agenda&amp;week={{ $start->copy()->addWeek()->toDateString() }}">{{ __('lecturer_home.next') }} →</a>
    </div>
    @forelse ($events as $day => $entries)
        <h3 style="margin-top:18px">{{ \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') }}</h3>
        @foreach ($entries as $entry)
            <article class="campus-row">
                <small>{{ $entry['time'] ?: '—' }} · {{ __('lecturer_home.'.$entry['type']) }}</small>
                <div>
                    <strong>{{ $entry['label'] }}</strong>
                    @if ($entry['location']) <p>{{ $entry['location'] }}</p> @endif
                    @if ($entry['url']) <a href="{{ $entry['url'] }}">{{ __('lecturer_home.detail') }} →</a> @endif
                </div>
            </article>
        @endforeach
    @empty
        <p>{{ __('lecturer_home.no_sessions') }}</p>
    @endforelse
</section>
