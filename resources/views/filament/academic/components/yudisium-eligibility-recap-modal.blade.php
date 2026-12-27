<!-- Neutral Filament 5 fi-ta-* recapitulation table for Rekapitulasi Mahasiswa Eligible Yudisium modal; logic-free Blade -->
<div class="fi-ta-ctn">
    <div class="fi-ta-main">
        @if (! empty($recap['rows']))
            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                <table class="fi-ta-table siakad-ta-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell">
                                {{ __('yudisium.eligibility.recap_modal.columns.study_program') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 11rem;">
                                {{ __('yudisium.eligibility.recap_modal.columns.entry_period') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 10rem;">
                                {{ __('yudisium.eligibility.recap_modal.columns.eligible_count') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recap['rows'] as $row)
                            <tr class="fi-ta-row">
                                <td style="font-weight: 500;">{{ $row['study_program_label'] }}</td>
                                <td style="text-align: center; white-space: nowrap;">{{ $row['entry_period_code'] }}</td>
                                <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">
                                    {{ $row['eligible_count'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fi-ta-row">
                            <td colspan="2" style="font-weight: 700; text-align: right;">
                                {{ __('yudisium.eligibility.recap_modal.total_label') }}
                            </td>
                            <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                {{ $recap['total_eligible'] ?? 0 }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div style="padding: 1rem;">
                <x-filament::callout
                    color="info"
                    icon="heroicon-o-information-circle"
                    :description="__('yudisium.eligibility.recap_modal.empty')"
                />
            </div>
        @endif
    </div>
</div>
