<!-- SEVIMA ProFeeder 4-box color-coded reporting summary cards using native Filament sections and badges -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
    <div style="border-top: 4px solid #16a34a; border-radius: 0.75rem; overflow: hidden;">
        <x-filament::section compact>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span style="font-size: 0.875rem; font-weight: 600;">{{ __('bridgefeeder.summary_cards.feeder_data') }}</span>
                <x-filament::badge color="success">{{ __('bridgefeeder.statuses.synced') }}</x-filament::badge>
            </div>
            <div style="margin-top: 0.5rem; font-size: 1.875rem; font-weight: 700; color: #16a34a;">
                {{ number_format($counts['synced'] ?? 0) }}
            </div>
            <p style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.72;">
                {{ __('bridgefeeder.summary_cards.feeder_data_desc') }}
            </p>
        </x-filament::section>
    </div>

    <div style="border-top: 4px solid #d97706; border-radius: 0.75rem; overflow: hidden;">
        <x-filament::section compact>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span style="font-size: 0.875rem; font-weight: 600;">{{ __('bridgefeeder.summary_cards.ready_to_send') }}</span>
                <x-filament::badge color="warning">{{ __('bridgefeeder.statuses.ready') }}</x-filament::badge>
            </div>
            <div style="margin-top: 0.5rem; font-size: 1.875rem; font-weight: 700; color: #d97706;">
                {{ number_format($counts['ready'] ?? 0) }}
            </div>
            <p style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.72;">
                {{ __('bridgefeeder.summary_cards.ready_to_send_desc') }}
            </p>
        </x-filament::section>
    </div>

    <div style="border-top: 4px solid #dc2626; border-radius: 0.75rem; overflow: hidden;">
        <x-filament::section compact>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span style="font-size: 0.875rem; font-weight: 600;">{{ __('bridgefeeder.summary_cards.invalid') }}</span>
                <x-filament::badge color="danger">{{ __('bridgefeeder.statuses.invalid') }}</x-filament::badge>
            </div>
            <div style="margin-top: 0.5rem; font-size: 1.875rem; font-weight: 700; color: #dc2626;">
                {{ number_format($counts['invalid'] ?? 0) }}
            </div>
            <p style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.72;">
                {{ __('bridgefeeder.summary_cards.invalid_desc') }}
            </p>
        </x-filament::section>
    </div>

    <div style="border-top: 4px solid #2563eb; border-radius: 0.75rem; overflow: hidden;">
        <x-filament::section compact>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span style="font-size: 0.875rem; font-weight: 600;">{{ __('bridgefeeder.summary_cards.siakad_data') }}</span>
                <x-filament::badge color="info">SIAKAD</x-filament::badge>
            </div>
            <div style="margin-top: 0.5rem; font-size: 1.875rem; font-weight: 700; color: #2563eb;">
                {{ number_format($counts['siakad_total'] ?? 0) }}
            </div>
            <p style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.72;">
                {{ __('bridgefeeder.summary_cards.siakad_data_desc') }}
            </p>
        </x-filament::section>
    </div>
</div>
