<!-- Logic-free Read-Only Modal Content for Kesan Perkuliahan Dari Sisi Mahasiswa -->
<div style="display: grid; gap: 1rem; font-size: 0.875rem; min-width: 0; width: 100%;">
    <!-- Light-Blue Session Info Strip -->
    <div style="padding: 0.85rem 1rem; border-radius: 0.5rem; background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.28); display: grid; gap: 0.45rem;">
        <div style="display: grid; grid-template-columns: minmax(6.5rem, 8rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline;">
            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_impressions.modal.course') }}</span>
            <span style="font-weight: 600; overflow-wrap: break-word;">{{ $payload['course_label'] ?? '-' }}</span>
        </div>
        <div style="display: grid; grid-template-columns: minmax(6.5rem, 8rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline;">
            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_impressions.modal.schedule') }}</span>
            <span style="overflow-wrap: break-word;">{{ $payload['schedule_label'] ?? '-' }}</span>
        </div>
        <div style="display: grid; grid-template-columns: minmax(6.5rem, 8rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline;">
            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_impressions.modal.group') }}</span>
            <span>{{ $payload['group_label'] ?? '-' }}</span>
        </div>
    </div>

    <!-- Scrollable Student Impressions Table -->
    <div style="width: 100%; max-height: 24rem; overflow: auto; border: 1px solid rgba(128, 128, 128, 0.22); border-radius: 0.5rem;">
        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
            <thead>
                <tr>
                    <th class="fi-ta-header-cell" style="width: 3rem; text-align: center; padding: 0.6rem 0.75rem; font-weight: 600; white-space: nowrap;">
                        {{ __('academic.class_data.class_impressions.modal.columns.no') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 8rem; text-align: left; padding: 0.6rem 0.75rem; font-weight: 600; white-space: nowrap;">
                        {{ __('academic.class_data.class_impressions.modal.columns.nim') }}
                    </th>
                    <th class="fi-ta-header-cell" style="min-width: 11rem; text-align: left; padding: 0.6rem 0.75rem; font-weight: 600; white-space: nowrap;">
                        {{ __('academic.class_data.class_impressions.modal.columns.student_name') }}
                    </th>
                    <th class="fi-ta-header-cell" style="min-width: 14rem; text-align: left; padding: 0.6rem 0.75rem; font-weight: 600;">
                        {{ __('academic.class_data.class_impressions.modal.columns.impression') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payload['rows'] ?? [] as $row)
                    <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                        <td style="text-align: center; padding: 0.6rem 0.75rem; font-variant-numeric: tabular-nums;">
                            {{ $row['no'] }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-family: monospace; font-weight: 600; white-space: nowrap;">
                            {{ $row['nim'] }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 500;">
                            {{ $row['name'] }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; white-space: normal; overflow-wrap: break-word; {{ ! $row['has_impression'] ? 'opacity: 0.55;' : '' }}">
                            {{ $row['impression'] }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 1.5rem 0.75rem; opacity: 0.7;">
                            {{ __('academic.class_data.class_impressions.modal.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
