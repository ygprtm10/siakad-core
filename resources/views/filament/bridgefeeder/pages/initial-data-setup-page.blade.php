<!-- Native Filament 5 Initial Data Pull (Unduh Data Awal) settings page -->
<x-filament-panels::page>
    <x-filament::section :heading="__('bridgefeeder.settings.initial_setup.connection_card_heading')" compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div>
                <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.settings.initial_setup.endpoint') }}</div>
                <div style="margin-top: 0.25rem; font-size: 0.875rem; font-weight: 600;">{{ $this->connectionTelemetry['endpoint_url'] }}</div>
            </div>
            <div>
                <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.settings.initial_setup.mode') }}</div>
                <div style="margin-top: 0.25rem;">
                    <x-filament::badge :color="$this->connectionTelemetry['mode'] === 'live' ? 'danger' : 'warning'">
                        {{ $this->connectionTelemetry['mode'] === 'live' ? __('bridgefeeder.dashboard.mode_live') : __('bridgefeeder.dashboard.mode_sandbox') }}
                    </x-filament::badge>
                </div>
            </div>
            <div>
                <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.settings.initial_setup.last_tested') }}</div>
                <div style="margin-top: 0.25rem; font-size: 0.875rem; font-weight: 600;">{{ $this->connectionTelemetry['last_tested_at'] }}</div>
            </div>
            <div>
                <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.settings.initial_setup.latency') }}</div>
                <div style="margin-top: 0.25rem;">
                    <x-filament::badge color="info">{{ $this->connectionTelemetry['latency_label'] }}</x-filament::badge>
                </div>
            </div>
        </div>
    </x-filament::section>

    @include('filament.bridgefeeder.components.summary-cards', ['counts' => $this->globalCounts])
</x-filament-panels::page>
