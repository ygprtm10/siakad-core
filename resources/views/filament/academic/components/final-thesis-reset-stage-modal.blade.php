<!-- Logic-free Konfirmasi Reset Tahap simulation modal comparing Sebelum Reset vs Sesudah Reset -->
<div style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
    <x-filament::callout
        :color="! empty($simulation['has_changes']) ? 'warning' : 'info'"
        icon="heroicon-o-information-circle"
        :description="$simulation['summary_message']"
    />

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; min-width: 0;">
        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="font-size: 0.875rem; font-weight: 700;">
                {{ __('academic.final_theses.reset_stage.before_heading') }}
            </div>

            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3rem;">
                                        {{ __('academic.final_theses.reset_stage.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.reset_stage.columns.stage') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.reset_stage.columns.type') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($simulation['before_rows'] as $row)
                                    <tr class="fi-ta-row">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                            {{ $row['order'] }}
                                        </td>
                                        <td>
                                            <div style="font-weight: {{ $row['is_current'] ? '700' : '500' }};">
                                                {{ $row['name'] }}
                                            </div>
                                            @if ($row['is_current'])
                                                <div style="margin-top: 0.2rem;">
                                                    <x-filament::badge color="info" size="sm">
                                                        {{ __('academic.final_theses.stage_progress.status_current') }}
                                                    </x-filament::badge>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">
                                            {{ $row['stage_type_label'] }}
                                            <div>{{ $row['weight_label'] }}</div>
                                            @if ($row['element_summary'])
                                                <div>{{ $row['element_summary'] }}</div>
                                            @endif
                                            @if ($row['requirement_summary'])
                                                <div>{{ $row['requirement_summary'] }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div style="font-size: 0.8125rem; opacity: 0.82;">
                <strong>{{ __('academic.final_theses.reset_stage.current_stage_label') }}:</strong>
                {{ $simulation['before_current_stage'] }}
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="font-size: 0.875rem; font-weight: 700;">
                {{ __('academic.final_theses.reset_stage.after_heading') }}
            </div>

            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3rem;">
                                        {{ __('academic.final_theses.reset_stage.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.reset_stage.columns.stage') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.reset_stage.columns.type') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($simulation['after_rows'] as $row)
                                    <tr class="fi-ta-row">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                            {{ $row['order'] }}
                                        </td>
                                        <td>
                                            <div style="font-weight: {{ $row['is_current'] ? '700' : '500' }};">
                                                {{ $row['name'] }}
                                            </div>
                                            @if ($row['is_current'])
                                                <div style="margin-top: 0.2rem;">
                                                    <x-filament::badge color="info" size="sm">
                                                        {{ __('academic.final_theses.stage_progress.status_current') }}
                                                    </x-filament::badge>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">
                                            {{ $row['stage_type_label'] }}
                                            <div>{{ $row['weight_label'] }}</div>
                                            @if ($row['element_summary'])
                                                <div>{{ $row['element_summary'] }}</div>
                                            @endif
                                            @if ($row['requirement_summary'])
                                                <div>{{ $row['requirement_summary'] }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div style="font-size: 0.8125rem; opacity: 0.82;">
                <strong>{{ __('academic.final_theses.reset_stage.current_stage_label') }}:</strong>
                {{ $simulation['after_current_stage'] }}
            </div>
            <div style="font-size: 0.8125rem; opacity: 0.76;">
                {{ $simulation['after_stage_note'] }}
            </div>
        </div>
    </div>

    <x-filament::callout
        color="danger"
        icon="heroicon-o-exclamation-triangle"
        :heading="__('academic.final_theses.reset_stage.irreversible_warning')"
        :description="__('academic.final_theses.reset_stage.irreversible_description')"
    />
</div>
