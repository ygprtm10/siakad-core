<!-- Neutral Filament 5 fi-ta-* modal table for Detail Syarat Yudisium {Unit}; logic-free Blade -->
<div class="fi-ta-ctn">
    <div class="fi-ta-main">
        @if (! empty($detail['items']))
            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                <table class="fi-ta-table siakad-ta-table" style="min-width: 42rem; width: 100%;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                {{ __('yudisium.period_requirements.columns.requirement_name') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 14rem;">
                                {{ __('yudisium.period_requirements.columns.description') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 8.5rem;">
                                {{ __('yudisium.period_requirements.columns.is_required') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center" style="width: 7rem;">
                                {{ __('yudisium.period_requirements.columns.upload_question') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fi-ta-row">
                            <td colspan="4" style="font-weight: 700; opacity: 0.85;">
                                {{ __('yudisium.period_requirements.modals.group_subheader', ['unit' => $detail['unit_label'] ?? '-']) }}
                            </td>
                        </tr>
                        @foreach ($detail['items'] as $item)
                            <tr class="fi-ta-row">
                                <td style="white-space: normal; font-weight: 500;">{{ $item['name'] }}</td>
                                <td style="white-space: normal;">{{ $item['description'] }}</td>
                                <td style="text-align: center;">
                                    @if ($item['is_required'])
                                        <span style="display: inline-flex; justify-content: center; color: #16a34a;">
                                            <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                                        </span>
                                    @else
                                        <span style="display: inline-flex; justify-content: center; color: #dc2626;">
                                            <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem;" />
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: center;">
                                    @if ($item['requires_upload'])
                                        <span style="display: inline-flex; justify-content: center; color: #16a34a;">
                                            <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                                        </span>
                                    @else
                                        <span style="display: inline-flex; justify-content: center; color: #dc2626;">
                                            <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem;" />
                                        </span>
                                    @endif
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
                    :description="__('yudisium.period_requirements.empty_items')"
                />
            </div>
        @endif
    </div>
</div>
