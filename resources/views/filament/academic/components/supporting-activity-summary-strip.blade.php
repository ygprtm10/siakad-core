<!-- Shared logic-free 2-column Activity Summary Strip for Peserta, Pembimbing, and Rincian Kegiatan -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.65rem 1.5rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.45rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('supporting_activity.summary.academic_period') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word;">{{ $summary['academic_period'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('supporting_activity.summary.activity_type') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['activity_type'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('supporting_activity.summary.name') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word;">{{ $summary['name'] ?? '-' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.45rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('supporting_activity.summary.unit') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['unit'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('supporting_activity.summary.institution') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['institution'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word;">{{ __('supporting_activity.summary.group_name') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $summary['group_name'] ?? '-' }}</span>
            </div>
        </div>
    </div>
</x-filament::section>
