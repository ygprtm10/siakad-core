<div class="campus-heading">
    <h2>{{ __('lecturer_home.report_blocked') }}</h2>
    <small>{{ $this->period?->name }}</small>
</div>
@forelse ($this->eligibilityClasses as $class)
    <article class="campus-card">
        <h3>{{ $class->course?->code }} · {{ $class->course?->name }} · {{ $class->name }}</h3>
        <p>{{ __('lecturer_home.students') }} · {{ $class->participants }}</p>
        <div class="course-actions">
            <a href="{{ route('academic.lecturer.report', [$class->id, 'blocked']) }}" target="_blank" rel="noopener">{{ __('lecturer_home.report_blocked') }} ↗</a>
        </div>
    </article>
@empty
    <p class="campus-card">{{ __('lecturer_home.no_classes') }}</p>
@endforelse
