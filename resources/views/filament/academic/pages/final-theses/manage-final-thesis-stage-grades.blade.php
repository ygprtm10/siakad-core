<x-filament-panels::page>
    @include('filament.academic.components.final-thesis-summary-strip', ['summary' => $summary])
    <form wire:submit="save" class="grid gap-6">
        {{ $this->form }}
        @error('data.scores')
            <x-filament::callout color="danger" :description="$message" />
        @enderror
        <x-filament::section compact>
            <x-slot name="heading">{{ $labels['preview'] }}</x-slot>
            <strong>{{ $preview }}</strong>
            <p>{{ $labels['hint'] }}</p>
        </x-filament::section>
        @if ($this->canManage())
            <div>
                <x-filament::button type="submit" wire:loading.attr="disabled">
                    {{ $labels['save'] }}
                </x-filament::button>
            </div>
        @else
            <p>{{ $labels['locked'] }}</p>
        @endif
    </form>
</x-filament-panels::page>
