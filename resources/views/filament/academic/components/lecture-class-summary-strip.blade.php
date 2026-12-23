<!-- Shared logic-free Top Light-Blue Summary Strip for Kelas Kuliah sub-navigation pages -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30);">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.75rem;">
        <div style="display: grid; gap: 0.5rem;">
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.study_program') }}</span>
                <span style="font-weight: 500;">{{ $summary['study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.course') }}</span>
                <span style="font-weight: 600;">{{ $summary['course'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.curriculum') }}</span>
                <span style="font-weight: 500;">{{ $summary['curriculum'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.capacity') }}</span>
                <span style="font-weight: 500; font-variant-numeric: tabular-nums;">{{ $summary['capacity'] ?? '0' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem;">
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.period') }}</span>
                <span style="font-weight: 500;">{{ $summary['period'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.class_name') }}</span>
                <span style="font-weight: 600;">{{ $summary['class_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.lecture_system') }}</span>
                <span style="font-weight: 500;">{{ $summary['lecture_system'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.summary.enrolled') }}</span>
                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 500; font-variant-numeric: tabular-nums;">
                    @if (! empty($showParticipantsRatio))
                        <span>{{ $summary['participants_ratio'] ?? '0 / 0' }}</span>
                        <span
                            title="{{ __('academic.class_data.class_participants.summary.participants_tooltip') }}"
                            style="display: inline-flex; align-items: center; cursor: help; color: #0284C7;"
                        >
                            <x-filament::icon icon="heroicon-o-information-circle" style="width: 1rem; height: 1rem;" />
                        </span>
                    @else
                        <span>{{ $summary['enrolled_count'] ?? '0' }}</span>
                    @endif
                </span>
            </div>
        </div>
    </div>
</x-filament::section>
