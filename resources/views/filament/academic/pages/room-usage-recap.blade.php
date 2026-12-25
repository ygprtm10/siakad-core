<!-- Logic-free weekly room usage recap table for SIM Akademik Perkuliahan > Data Kelas > Rekap Penggunaan Ruang -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Native Filament 5 Periode Filter Card -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- 8-Column Weekly Room Usage Recap Table (Native Filament 5 fi-ta-*) -->
        <div class="fi-ta-ctn">
            <div class="fi-ta-main">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table siakad-ta-table" style="min-width: 680px;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.class_data.room_usage_recap.columns.room') }}
                                </th>
                                @foreach ($this->recap['days'] ?? [] as $dayLabel)
                                    <th class="fi-ta-header-cell fi-align-end">
                                        {{ $dayLabel }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->recap['rows'] ?? [] as $row)
                                <tr class="fi-ta-row">
                                    <td
                                        title="{{ $row['room_title'] }}"
                                        style="text-align: left; font-weight: 600; white-space: nowrap;"
                                    >
                                        {{ $row['room_label'] }}
                                    </td>
                                    @foreach ($row['days'] as $hoursDisplay)
                                        <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $hoursDisplay }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="padding: 1.75rem 1rem; text-align: center; opacity: 0.75;">
                                        {{ __('academic.class_data.room_usage_recap.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
