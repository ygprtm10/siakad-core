<!-- Light-blue 2-column summary box inside Ganti Status Perkuliahan modal, logic-free Blade template -->
<div style="padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(14, 165, 233, 0.30); background: rgba(14, 165, 233, 0.08);">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.5rem 1.25rem; font-size: 0.8125rem;">
        <div style="display: grid; gap: 0.4rem;">
            <div style="display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); gap: 0.4rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.status_modal.class') }}</span>
                <span style="font-weight: 600;">{{ $summary['class_label'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); gap: 0.4rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.status_modal.meeting_type') }}</span>
                <span>{{ $summary['meeting_type'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); gap: 0.4rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.status_modal.study_program') }}</span>
                <span>{{ $summary['study_program'] }}</span>
            </div>
        </div>
        <div style="display: grid; gap: 0.4rem; align-content: start;">
            <div style="display: grid; grid-template-columns: 4.5rem minmax(0, 1fr); gap: 0.4rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.status_modal.time') }}</span>
                <span>{{ $summary['time_range'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 4.5rem minmax(0, 1fr); gap: 0.4rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.lecture_sessions.status_modal.room') }}</span>
                <span>{{ $summary['room'] }}</span>
            </div>
        </div>
    </div>
</div>
