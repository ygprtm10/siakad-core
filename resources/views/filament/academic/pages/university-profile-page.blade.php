<x-filament-panels::page>
    <!-- Native Filament 5 University Profile page (/academic/data-universitas) with View and Edit modes -->
    @if ($isEditing)
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-filament::button
                    type="button"
                    color="gray"
                    icon="heroicon-o-x-mark"
                    wire:click="cancelEditing"
                >
                    {{ __('academic.university_profile.actions.cancel') }}
                </x-filament::button>

                <x-filament::button
                    type="submit"
                    color="primary"
                    icon="heroicon-o-check"
                    wire:loading.attr="disabled"
                >
                    {{ __('academic.university_profile.actions.save') }}
                </x-filament::button>
            </div>
        </form>
    @else
        {{ $this->profileInfolist }}
    @endif
</x-filament-panels::page>
