<!-- Native Filament 5 Neo Feeder Connection settings form page -->
<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        <div style="display: flex; justify-content: flex-end;">
            <x-filament::button type="submit" color="primary" icon="heroicon-o-check">
                {{ __('bridgefeeder.settings.connection.actions.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
