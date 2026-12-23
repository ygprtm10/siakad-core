<!-- Reusable read-only attendance table for Presensi Dosen Pengajar & Presensi Mahasiswa on ViewLectureSession, logic-free Blade template -->
<div style="overflow-x: auto;">
    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                    {{ __('academic.class_data.lecture_sessions.attendance_columns.no') }}
                </th>
                <th class="fi-ta-header-cell" style="width: 11rem; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                    {{ $identifierLabel }}
                </th>
                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                    {{ $nameLabel }}
                </th>
                <th class="fi-ta-header-cell" style="width: 8.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                    {{ __('academic.class_data.lecture_sessions.attendance_columns.status') }}
                </th>
                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                    {{ __('academic.class_data.lecture_sessions.attendance_columns.notes') }}
                </th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                    <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                        {{ $row['no'] }}
                    </td>
                    <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                        {{ $row[$identifierKey] }}
                    </td>
                    <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 500;">
                        {{ $row['name'] }}
                    </td>
                    <td style="text-align: center; padding: 0.6rem 0.75rem;">
                        @if (filled($row['status']))
                            <x-filament::badge :color="$row['status_color']" size="sm">
                                {{ $row['status_label'] }}
                            </x-filament::badge>
                        @else
                            <span style="font-size: 0.875rem; opacity: 0.55;">-</span>
                        @endif
                    </td>
                    <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                        {{ $row['notes'] !== '' ? $row['notes'] : '-' }}
                    </td>
                </tr>
            @empty
                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                    <td colspan="5" style="padding: 1rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                        {{ $emptyMessage }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
