<!-- Native Filament 5 BridgeFeeder Dashboard page with connection status, filters, 4-box stats, and entity matrix -->
<x-filament-panels::page>
    <x-filament::section :heading="__('bridgefeeder.dashboard.connection_heading')" compact>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                <x-filament::badge :color="$this->connectionStatus['is_active'] ? 'success' : 'danger'">
                    {{ $this->connectionStatus['is_active'] ? __('bridgefeeder.dashboard.connection_active') : __('bridgefeeder.dashboard.connection_inactive') }}
                </x-filament::badge>
                <x-filament::badge :color="$this->connectionStatus['mode'] === 'live' ? 'danger' : 'warning'">
                    {{ $this->connectionStatus['mode'] === 'live' ? __('bridgefeeder.dashboard.mode_live') : __('bridgefeeder.dashboard.mode_sandbox') }}
                </x-filament::badge>
                <span style="font-size: 0.875rem; font-weight: 600;">
                    {{ $this->connectionStatus['name'] }}
                </span>
                <span style="font-size: 0.8125rem; opacity: 0.72;">
                    ({{ $this->connectionStatus['endpoint_url'] }})
                </span>
            </div>
            <x-filament::badge color="gray">
                @if ($this->connectionStatus['latency_ms'] !== null)
                    {{ __('bridgefeeder.dashboard.latency_label', ['ms' => $this->connectionStatus['latency_ms']]) }}
                @else
                    {{ __('bridgefeeder.dashboard.not_tested') }}
                @endif
            </x-filament::badge>
        </div>
    </x-filament::section>

    {{ $this->filterForm }}

    @include('filament.bridgefeeder.components.summary-cards', ['counts' => $this->globalSummary])

    <x-filament::section
        :heading="__('bridgefeeder.dashboard.progress_heading')"
        :description="__('bridgefeeder.dashboard.progress_description')"
    >
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.25); text-align: left;">
                        <th style="padding: 0.75rem 0.5rem;">{{ __('bridgefeeder.dashboard.columns.entity') }}</th>
                        <th style="padding: 0.75rem 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.feeder_data') }}</th>
                        <th style="padding: 0.75rem 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.ready') }}</th>
                        <th style="padding: 0.75rem 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.invalid') }}</th>
                        <th style="padding: 0.75rem 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.siakad_total') }}</th>
                        <th style="padding: 0.75rem 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.progress') }}</th>
                        <th style="padding: 0.75rem 0.5rem; text-align: right;">{{ __('bridgefeeder.dashboard.columns.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->entityMatrix as $row)
                        <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.15);">
                            <td style="padding: 0.75rem 0.5rem; font-weight: 600;">{{ $row['label'] }}</td>
                            <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                <x-filament::badge color="success">{{ number_format($row['synced']) }}</x-filament::badge>
                            </td>
                            <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                <x-filament::badge color="warning">{{ number_format($row['ready']) }}</x-filament::badge>
                            </td>
                            <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                <x-filament::badge color="danger">{{ number_format($row['invalid']) }}</x-filament::badge>
                            </td>
                            <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                <x-filament::badge color="info">{{ number_format($row['siakad_total']) }}</x-filament::badge>
                            </td>
                            <td style="padding: 0.75rem 0.5rem; text-align: center; font-weight: 600;">
                                {{ $row['progress_percent'] }}%
                            </td>
                            <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                <x-filament::button
                                    tag="a"
                                    :href="$row['url']"
                                    size="sm"
                                    color="info"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                    :tooltip="__('bridgefeeder.dashboard.open_reporting')"
                                    label-sr-only
                                >
                                    {{ __('bridgefeeder.dashboard.open_reporting') }}
                                </x-filament::button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
