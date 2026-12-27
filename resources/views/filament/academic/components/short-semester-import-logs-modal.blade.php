<!-- Neutral Filament 5 fi-ta-* modal table for Log Import Pengajuan MK dan Pendaftar SP -->
<div class="fi-ta-ctn">
    <div class="fi-ta-main">
        @if (! empty($logs))
            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                <table class="fi-ta-table" style="min-width: 48rem; width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr class="fi-ta-header-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.3);">
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; white-space: nowrap; font-weight: 600;">
                                {{ __('short_semester.courses.import_log.columns.started_at') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 5.5rem; font-weight: 600;">
                                {{ __('short_semester.courses.import_log.columns.total') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 6rem; font-weight: 600;">
                                {{ __('short_semester.courses.import_log.columns.success') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 5.5rem; font-weight: 600;">
                                {{ __('short_semester.courses.import_log.columns.failed') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; min-width: 14rem; font-weight: 600;">
                                {{ __('short_semester.courses.import_log.columns.notes') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 7.5rem; white-space: nowrap; font-weight: 600;">
                                {{ __('short_semester.courses.import_log.columns.duration') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $row)
                            <tr class="fi-ta-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; white-space: nowrap;">
                                    {{ $row['started_at_label'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">
                                    {{ $row['total_rows'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums;">
                                    <x-filament::badge color="success">{{ $row['success_count'] }}</x-filament::badge>
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums;">
                                    <x-filament::badge :color="$row['failed_count'] > 0 ? 'danger' : 'gray'">
                                        {{ $row['failed_count'] }}
                                    </x-filament::badge>
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; white-space: normal;">
                                    <div>{{ $row['notes'] }}</div>
                                    @if (! empty($row['errors_summary']))
                                        <div style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.75;">
                                            {{ $row['errors_summary'] }}
                                        </div>
                                    @endif
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    {{ $row['duration_label'] }}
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
                    :description="__('short_semester.courses.import_log.empty')"
                />
            </div>
        @endif
    </div>
</div>
