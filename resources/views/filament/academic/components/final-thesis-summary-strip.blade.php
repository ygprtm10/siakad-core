<!-- Shared logic-free overflow-safe 2-column TA summary strip for Bimbingan pages -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.65rem 1.5rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.45rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.nim') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word;">{{ $summary['nim'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.study_program') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.start_period') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['start_period'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.start_date') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['start_date'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.stage') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word;">{{ $summary['stage_display'] ?? '-' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.45rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.student_name') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word;">{{ $summary['student_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.thesis_type') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['thesis_type'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.passed_sks') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word;">{{ $summary['passed_sks_label'] ?? '0 SKS' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.title') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['title'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('academic.final_theses.summary.status') }}</span>
                <div>
                    <x-filament::badge :color="$summary['status_color'] ?? 'gray'" size="sm">
                        {{ $summary['status_label'] ?? '-' }}
                    </x-filament::badge>
                </div>
            </div>
        </div>
    </div>
</x-filament::section>
