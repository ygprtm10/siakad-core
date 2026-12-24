<!-- Logic-free weekly room usage recap table for SIM Akademik Perkuliahan > Data Kelas > Rekap Penggunaan Ruang -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Native Filament 5 Periode Filter Card -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- 8-Column Weekly Room Usage Recap Table -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.5rem;">
                <table style="width: 100%; min-width: 680px; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="background-color: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.7rem 0.9rem; text-align: left; font-weight: 700; white-space: nowrap; border-bottom: 1px solid rgba(255, 255, 255, 0.18);">
                                {{ __('academic.class_data.room_usage_recap.columns.room') }}
                            </th>
                            @foreach ($this->recap['days'] ?? [] as $dayLabel)
                                <th style="padding: 0.7rem 0.9rem; text-align: right; font-weight: 700; white-space: nowrap; border-left: 1px solid rgba(255, 255, 255, 0.14); border-bottom: 1px solid rgba(255, 255, 255, 0.18);">
                                    {{ $dayLabel }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->recap['rows'] ?? [] as $row)
                            <tr style="border-top: 1px solid rgba(148, 163, 184, 0.22);">
                                <td
                                    title="{{ $row['room_title'] }}"
                                    style="padding: 0.65rem 0.9rem; text-align: left; font-weight: 600; white-space: nowrap;"
                                >
                                    {{ $row['room_label'] }}
                                </td>
                                @foreach ($row['days'] as $hoursDisplay)
                                    <td style="padding: 0.65rem 0.9rem; text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; border-left: 1px solid rgba(148, 163, 184, 0.16);">
                                        {{ $hoursDisplay }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 1.5rem 1rem; text-align: center; opacity: 0.75;">
                                    {{ __('academic.class_data.room_usage_recap.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
