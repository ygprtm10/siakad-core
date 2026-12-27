<!-- Logic-free Detail SK Yudisium page (100% native Filament 5 components & neutral fi-ta-* surfaces) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::section :heading="__('yudisium.decree.detail.summary_section')" style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem 2rem;">
                <dl style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.55rem 0.75rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->summaryLeft as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>

                <dl style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.55rem 0.75rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->summaryRight as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </x-filament::section>

        <x-filament::section
            :heading="__('yudisium.decree.detail.participants_section', ['count' => count($this->participantRows)])"
            style="min-width: 0; width: 100%;"
        >
            @if (! empty($this->participantRows))
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 58rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                            {{ __('yudisium.decree.detail.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 8.5rem;">
                                            {{ __('yudisium.decree.detail.columns.nim') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                            {{ __('yudisium.decree.detail.columns.student_name') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 12rem;">
                                            {{ __('yudisium.decree.detail.columns.study_program') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="min-width: 7.5rem;">
                                            {{ __('yudisium.decree.detail.columns.entry_period') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 12rem;">
                                            {{ __('yudisium.decree.detail.columns.yudisium_period') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="min-width: 8rem;">
                                            {{ __('yudisium.decree.detail.columns.student_status') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 10rem;">
                                            {{ __('yudisium.decree.detail.columns.sk_number') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 8.5rem;">
                                            {{ __('yudisium.decree.detail.columns.sk_date') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->participantRows as $row)
                                        <tr class="fi-ta-row" wire:key="view-decree-participant-{{ $row['id'] }}">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                {{ $row['no'] }}
                                            </td>
                                            <td style="font-variant-numeric: tabular-nums; font-weight: 500;">
                                                {{ $row['nim'] }}
                                            </td>
                                            <td style="font-weight: 600; white-space: normal;">
                                                {{ $row['student_name'] }}
                                            </td>
                                            <td style="white-space: normal;">
                                                {{ $row['study_program'] }}
                                            </td>
                                            <td style="text-align: center;">
                                                {{ $row['entry_period'] }}
                                            </td>
                                            <td style="white-space: normal;">
                                                {{ $row['yudisium_period'] }}
                                            </td>
                                            <td style="text-align: center;">
                                                <x-filament::badge :color="$row['student_status_color']">
                                                    {{ $row['student_status_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="white-space: normal;">
                                                {{ $row['sk_number'] }}
                                            </td>
                                            <td>
                                                {{ $row['sk_date'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <x-filament::callout
                    color="gray"
                    icon="heroicon-o-users"
                    :description="__('yudisium.decree.detail.empty_participants')"
                />
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
