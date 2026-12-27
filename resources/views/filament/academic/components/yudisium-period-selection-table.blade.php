<!-- Neutral Filament 5 fi-ta-* period overview table inside Tambah Mahasiswa ke Yudisium modal; logic-free Blade -->
<div class="fi-ta-ctn">
    <div class="fi-ta-main">
        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
            <table class="fi-ta-table siakad-ta-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell">
                            {{ __('yudisium.eligibility.single_add_modal.period_table.name') }}
                        </th>
                        <th class="fi-ta-header-cell fi-align-center">
                            {{ __('yudisium.eligibility.single_add_modal.period_table.status') }}
                        </th>
                        <th class="fi-ta-header-cell fi-align-center">
                            {{ __('yudisium.eligibility.single_add_modal.period_table.start_date') }}
                        </th>
                        <th class="fi-ta-header-cell fi-align-center">
                            {{ __('yudisium.eligibility.single_add_modal.period_table.end_date') }}
                        </th>
                        <th class="fi-ta-header-cell fi-align-center">
                            {{ __('yudisium.eligibility.single_add_modal.period_table.eligibility') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($periods as $period)
                        <tr class="fi-ta-row">
                            <td style="font-weight: 600;">{{ $period['name'] }}</td>
                            <td style="text-align: center; white-space: nowrap;">
                                <x-filament::badge :color="$period['is_ongoing'] ? 'info' : 'gray'">
                                    {{ $period['status_label'] }}
                                </x-filament::badge>
                            </td>
                            <td style="text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $period['start_date_formatted'] }}
                            </td>
                            <td style="text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $period['end_date_formatted'] }}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <x-filament::badge :color="$period['is_eligible'] ? 'success' : 'danger'">
                                    {{ $period['eligibility_label'] }}
                                </x-filament::badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
