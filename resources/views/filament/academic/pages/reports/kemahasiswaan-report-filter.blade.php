<x-filament-panels::page>
    <!-- Shared parameter filter card for SIM Akademik Kemahasiswaan > Laporan filter pages; logic-free Blade template -->
    <div
        x-data
        x-on:open-report-tab.window="if ($event.detail && $event.detail.url) { window.open($event.detail.url, '_blank', 'noopener,noreferrer'); }"
    >
        <form wire:submit="showReport">
            <x-filament::section>
                {{ $this->form }}

                <x-slot name="footer">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 0.75rem;">
                        <x-filament::button
                            type="submit"
                            color="primary"
                            icon="heroicon-o-eye"
                        >
                            {{ __('kemahasiswaan_reports.actions.show') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="primary"
                            icon="heroicon-o-arrow-top-right-on-square"
                            wire:click="openInNewTab"
                        >
                            {{ __('kemahasiswaan_reports.actions.open_new_tab') }}
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
