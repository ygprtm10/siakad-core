<!-- Shared logic-free overflow-safe 2-column light-blue summary strip for ThesisProposalResource sub-navigation pages -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.65rem 1.5rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.45rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.nim') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['nim'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.study_program') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.passed_sks') }}</span>
                @if (! empty($summary['is_sks_sufficient']))
                    <span style="font-weight: 700; color: #15803D; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['passed_sks_label'] ?? '0 SKS' }}</span>
                @else
                    <span style="font-weight: 700; color: #DC2626; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['passed_sks_label'] ?? '0 SKS' }}</span>
                @endif
            </div>
        </div>

        <div style="display: grid; gap: 0.45rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.student_name') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['student_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.thesis_type') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['thesis_type'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.submission_date') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['submission_date'] ?? '-' }}</span>
            </div>
        </div>
    </div>

    <div style="margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px solid rgba(14, 165, 233, 0.22); display: grid; grid-template-columns: minmax(7.25rem, 8.75rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
        <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.thesis_proposals.summary.title') }}</span>
        <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['title'] ?? '-' }}</span>
    </div>
</x-filament::section>
