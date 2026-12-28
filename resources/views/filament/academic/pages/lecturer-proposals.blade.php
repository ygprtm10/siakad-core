<div class="campus-heading">
    <h2>{{ __('lecturer_home.proposals') }} ({{ $this->proposals->count() }})</h2>
    <a href="{{ $this->services['thesis']['url'] }}">{{ __('lecturer_home.thesis') }} →</a>
</div>
<section class="campus-card" x-data="{ search: '', status: '' }">
    <input type="search" x-model="search" style="width:100%;padding:12px;border:1px solid var(--line);border-radius:10px" placeholder="{{ __('academic.lecturer_portal.advising.search_placeholder') }}">
    <select x-model="status" aria-label="{{ __('academic.fields.status') }}" style="padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper)">
        <option value="">{{ __('lecturer_home.all_statuses') }}</option>
        @foreach (['active','approved','revised','rejected','cancelled'] as $state)
            <option value="{{ $state }}">{{ __('lecturer_home.proposal_status.'.$state) }}</option>
        @endforeach
    </select>
    @forelse ($this->proposals as $proposal)
        <details style="padding:16px 0;border-bottom:1px solid var(--line)" x-show="(!status || status === $el.dataset.status) && $el.textContent.toLowerCase().includes(search.toLowerCase())" data-status="{{ $proposal->status }}">
            <summary style="cursor:pointer">
                <strong>{{ $proposal->student?->full_name }} · {{ $proposal->student?->nim }}</strong>
                · {{ __('lecturer_home.proposal_status.'.$proposal->status) }} · {{ $proposal->submission_date->format('d/m/Y') }}
                <p>{{ $proposal->title }}</p>
            </summary>
            <p>{{ $proposal->startAcademicPeriod?->name }} · {{ $proposal->topic }}</p>
            <p>{{ strip_tags((string) $proposal->abstract) }}</p>
            <h3>{{ __('lecturer_home.history') }} ({{ $proposal->supervisions->count() }})</h3>
            @foreach ($proposal->supervisions as $log)
                <div class="campus-row">{{ $log->supervision_date?->format('d/m/Y') }} · {{ $log->topic }} · {{ strip_tags((string) $log->discussion) }}</div>
            @endforeach
            @foreach ($proposal->exams as $exam)
                <p>{{ __('lecturer_home.exams') }} · {{ $exam->exam_date?->format('d/m/Y') }} {{ $exam->start_time }}</p>
            @endforeach
        </details>
    @empty
        <p>{{ __('lecturer_home.no_proposals') }}</p>
    @endforelse
</section>
