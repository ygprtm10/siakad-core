<x-filament-panels::page>
    <x-filament::callout color="info" :description="$labels[$publishing ? 'rules_hint' : 'master_hint']" />
    <form wire:submit="save" class="grid gap-6">
        {{ $this->form }}
        @if ($errors->any())
            <x-filament::callout color="danger" :description="$errors->first()" />
        @endif
        <div>
            @if ($publishing)
                <x-filament::button type="submit" wire:loading.attr="disabled" wire:confirm="{{ $labels['confirm'] }}">
                    {{ $labels['publish'] }}
                </x-filament::button>
            @else
                <x-filament::button type="submit" wire:loading.attr="disabled">{{ $labels['save'] }}</x-filament::button>
            @endif
        </div>
    </form>
</x-filament-panels::page>
