<!-- Shared logic-free Top Light-Blue Summary Strip for Kelas Kuliah sub-navigation pages -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.5rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.study_program') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.course') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['course'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.curriculum') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['curriculum'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.capacity') }}</span>
                <span style="font-weight: 500; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['capacity'] ?? '0' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.period') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['period'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.class_name') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['class_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.lecture_system') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['lecture_system'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.class_data.class_grades.summary.enrolled') }}</span>
                <span style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; font-weight: 500; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">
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
