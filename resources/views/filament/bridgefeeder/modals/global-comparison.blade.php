<!-- Modal showing global SIAKAD vs Neo Feeder comparison across all entities -->
<div style="display: flex; flex-direction: column; gap: 1rem;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem;">
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.siakad_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #2563eb;">
                {{ number_format($comparison['siakad_total']) }}
            </div>
        </x-filament::section>
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.feeder_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #16a34a;">
                {{ number_format($comparison['feeder_total']) }}
            </div>
        </x-filament::section>
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.ready_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #d97706;">
                {{ number_format($comparison['ready_total']) }}
            </div>
        </x-filament::section>
        <x-filament::section compact>
            <div style="font-size: 0.75rem; opacity: 0.72;">{{ __('bridgefeeder.comparison.invalid_count') }}</div>
            <div style="margin-top: 0.25rem; font-size: 1.5rem; font-weight: 700; color: #dc2626;">
                {{ number_format($comparison['invalid_total']) }}
            </div>
        </x-filament::section>
    </div>

    @include('filament.bridgefeeder.modals.process-summary', ['matrix' => $comparison['rows']])
</div>
