<!-- Top read-only light-blue summary strip shared across ViewLectureSession and EditLectureSession, logic-free Blade template -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30);">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.75rem;">
        <div style="display: grid; gap: 0.5rem;">
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.study_program') }}</span>
                <span style="font-weight: 500;">{{ $summary['study_program'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.course') }}</span>
                <span style="font-weight: 600;">{{ $summary['course'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.curriculum') }}</span>
                <span style="font-weight: 500;">{{ $summary['curriculum'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.capacity') }}</span>
                <span style="font-weight: 500; font-variant-numeric: tabular-nums;">{{ $summary['capacity'] }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem;">
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.period') }}</span>
                <span style="font-weight: 500;">{{ $summary['period'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.class_name') }}</span>
                <span style="font-weight: 600;">{{ $summary['class_name'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.lecture_system') }}</span>
                <span style="font-weight: 500;">{{ $summary['lecture_system'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 9.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.summary.is_impactful_campus') }}</span>
                <span style="display: inline-flex; align-items: center;">
                    @if ($summary['is_impactful_campus'])
                        <x-filament::icon icon="heroicon-o-check-circle" style="width: 1.25rem; height: 1.25rem; color: #16A34A;" />
                    @else
                        <x-filament::icon icon="heroicon-o-x-circle" style="width: 1.25rem; height: 1.25rem; color: #DC2626;" />
                    @endif
                </span>
            </div>
        </div>
    </div>
</x-filament::section>
