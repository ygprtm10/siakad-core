<!-- Logic-free modal content for Riwayat Nilai on ManageLectureClassGrades -->
<div>
    @if (empty($logs))
        <div style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
            {{ __('academic.class_data.class_grades.history_modal.empty') }}
        </div>
    @else
        <div style="width: 100%; overflow-x: auto; border: 1px solid rgba(128, 128, 128, 0.22); border-radius: 0.5rem;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 600; white-space: nowrap;">{{ __('academic.class_data.class_grades.history_modal.columns.time') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 600; white-space: nowrap;">{{ __('academic.class_data.class_grades.history_modal.columns.user') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 600; white-space: nowrap;">{{ __('academic.class_data.class_grades.history_modal.columns.action') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 600;">{{ __('academic.class_data.class_grades.history_modal.columns.description') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.class_data.class_grades.history_modal.columns.count') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="padding: 0.6rem 0.75rem; white-space: nowrap; font-variant-numeric: tabular-nums;">{{ $log['time'] }}</td>
                            <td style="padding: 0.6rem 0.75rem; white-space: nowrap; font-weight: 500;">{{ $log['user_name'] }}</td>
                            <td style="padding: 0.6rem 0.75rem; white-space: nowrap;">
                                <x-filament::badge :color="$log['action_color']" size="sm">
                                    {{ $log['action_label'] }}
                                </x-filament::badge>
                            </td>
                            <td style="padding: 0.6rem 0.75rem;">{{ $log['description'] }}</td>
                            <td style="padding: 0.6rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums;">{{ $log['affected_count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
