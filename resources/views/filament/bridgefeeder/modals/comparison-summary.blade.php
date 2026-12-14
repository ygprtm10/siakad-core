<!-- Modal content displaying SIAKAD vs Neo Feeder comparison summary and discrepancies -->
<div style="display: flex; flex-direction: column; gap: 1rem;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem;">
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.siakad_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #2563eb;">
                {{ number_format($comparison['siakad_count']) }}
            </div>
        </x-filament::section>
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.feeder_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #16a34a;">
                {{ number_format($comparison['feeder_count']) }}
            </div>
        </x-filament::section>
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.synced_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700;">
                {{ number_format($comparison['synced_count']) }}
            </div>
        </x-filament::section>
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.diff_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #d97706;">
                {{ number_format($comparison['diff_count']) }}
            </div>
        </x-filament::section>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
        <x-filament::badge color="warning">
            {{ __('bridgefeeder.comparison.ready_count') }}: {{ number_format($comparison['ready_count']) }}
        </x-filament::badge>
        <x-filament::badge color="danger">
            {{ __('bridgefeeder.comparison.invalid_count') }}: {{ number_format($comparison['invalid_count']) }}
        </x-filament::badge>
        <x-filament::badge color="info">
            {{ __('bridgefeeder.comparison.feeder_only_count') }}: {{ number_format($comparison['feeder_only_count']) }}
        </x-filament::badge>
    </div>

    <x-filament::section :heading="__('bridgefeeder.comparison.discrepancy_heading')" compact>
        @if (empty($comparison['discrepancies']))
            <p style="font-size: 0.875rem; opacity: 0.75;">
                {{ __('bridgefeeder.comparison.no_discrepancies') }}
            </p>
        @else
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.25); text-align: left;">
                            <th style="padding: 0.5rem;">{{ __('bridgefeeder.table.columns.record_code') }}</th>
                            <th style="padding: 0.5rem;">{{ __('bridgefeeder.table.columns.record_title') }}</th>
                            <th style="padding: 0.5rem;">{{ __('bridgefeeder.table.columns.sync_status') }}</th>
                            <th style="padding: 0.5rem;">{{ __('bridgefeeder.table.columns.validation_message') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparison['discrepancies'] as $item)
                            <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.15);">
                                <td style="padding: 0.5rem; font-weight: 600;">{{ $item['record_code'] }}</td>
                                <td style="padding: 0.5rem;">{{ $item['record_title'] }}</td>
                                <td style="padding: 0.5rem;">
                                    <x-filament::badge :color="$item['status_color']">
                                        {{ $item['status'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="padding: 0.5rem; opacity: 0.8;">{{ $item['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</div>
