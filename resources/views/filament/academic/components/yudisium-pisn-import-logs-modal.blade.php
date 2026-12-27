<!-- Neutral Filament 5 fi-ta-* modal table for Daftar Proses Impor PISN; logic-free Blade -->
<div class="fi-ta-ctn">
    <div class="fi-ta-main">
        @if (! empty($logs))
            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                <table class="fi-ta-table siakad-ta-table" style="min-width: 52rem; width: 100%;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="white-space: nowrap;">
                                {{ __('yudisium.participants.pisn_status.columns.started_at') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">
                                {{ __('yudisium.participants.pisn_status.columns.total') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 6rem;">
                                {{ __('yudisium.participants.pisn_status.columns.success') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">
                                {{ __('yudisium.participants.pisn_status.columns.failed') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 14rem;">
                                {{ __('yudisium.participants.pisn_status.columns.notes') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem; white-space: nowrap;">
                                {{ __('yudisium.participants.pisn_status.columns.duration') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                {{ __('yudisium.participants.pisn_status.columns.actions') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $row)
                            <tr class="fi-ta-row">
                                <td style="white-space: nowrap;">{{ $row['started_at_label'] }}</td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums; font-weight: 600;">
                                    {{ $row['total_rows'] }}
                                </td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    <x-filament::badge color="success">{{ $row['success_count'] }}</x-filament::badge>
                                </td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    <x-filament::badge :color="$row['failed_count'] > 0 ? 'danger' : 'gray'">
                                        {{ $row['failed_count'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="white-space: normal;">
                                    <div>{{ $row['notes'] }}</div>
                                    @if (! empty($row['errors_summary']))
                                        <div style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.75;">
                                            {{ $row['errors_summary'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    {{ $row['duration_label'] }}
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$row['status_color']">
                                        {{ $row['status_label'] }}
                                    </x-filament::badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="padding: 1rem;">
                <x-filament::callout
                    color="info"
                    icon="heroicon-o-information-circle"
                    :description="__('yudisium.participants.pisn_status.empty')"
                />
            </div>
        @endif
    </div>
</div>
