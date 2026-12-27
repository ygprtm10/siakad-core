<!-- Logic-free ViewYudisiumParticipantHistory page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::section :heading="__('yudisium.participants.history.student_summary')" style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem;">
                <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->stripLeft as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>

                <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->stripRight as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </x-filament::section>

        <div style="display: flex; align-items: center; justify-content: flex-end;">
            <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; cursor: pointer;">
                <x-filament::input.checkbox wire:model.live="showAll" />
                <span>{{ __('yudisium.participants.history.show_all') }}</span>
            </label>
        </div>

        <div style="min-width: 0; width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
