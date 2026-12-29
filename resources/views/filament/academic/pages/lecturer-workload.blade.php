<style>
    @media print {
        .campus-nav,.campus-header,.workload-tools{display:none!important}
        .workload-row{break-inside:avoid}
    }
</style>
<div class="campus-heading">
    <h2>{{ __('lecturer_home.workload') }}</h2>
    <div class="workload-tools course-actions">
        <form method="get">
            <input type="hidden" name="service" value="workload">
            <select name="semester" aria-label="{{ __('academic.fields.academic_period') }}" style="padding:10px;background:var(--paper);border:1px solid var(--line);border-radius:10px">
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected($periodId == $period->id)>{{ $period->name }}</option>
                @endforeach
            </select>
            <button class="pill">{{ __('lecturer_home.show') }}</button>
        </form>
        <button type="button" class="pill" onclick="window.print()">{{ __('lecturer_home.print') }}</button>
    </div>
</div>
<section class="campus-card">
    <h3>{{ __('lecturer_home.total_load') }} · {{ number_format($total, 2) }} SKS</h3>
    @forelse ($rows as $row)
        <article class="campus-row workload-row">
            <div>
                <strong>{{ $row['class']->course?->code }} · {{ $row['class']->course?->name }}</strong>
                <p>{{ $row['class']->name }} · {{ $row['class']->academicPeriod?->name }}</p>
                @if ($row['primary']) <small>{{ __('lecturer_home.primary_teacher') }}</small> @endif
            </div>
            <div>
                <strong>{{ number_format($row['load'], 2) }} SKS</strong>
                @if ($row['estimated']) <small>{{ __('lecturer_home.default_load') }}</small> @endif
            </div>
        </article>
    @empty
        <p>{{ __('lecturer_home.no_classes') }}</p>
    @endforelse
</section>
