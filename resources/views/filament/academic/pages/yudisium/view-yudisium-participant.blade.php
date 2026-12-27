<!-- Logic-free ViewYudisiumParticipant page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :heading="__('yudisium.participants.form.info_callout_title')"
        >
            <p>{{ __('yudisium.participants.form.info_callout_intro') }}</p>
            @if (! empty($this->infoBullets))
                <ul style="margin-top: 0.35rem; list-style-type: disc; padding-left: 1.25rem;">
                    @foreach ($this->infoBullets as $bullet)
                        <li>{{ $bullet }}</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::callout>

        <x-filament::callout
            color="warning"
            icon="heroicon-o-exclamation-triangle"
            :heading="__('yudisium.participants.form.warning_callout_title')"
            :description="__('yudisium.participants.form.warning_callout_body')"
        />

        <x-filament::section :heading="__('yudisium.participants.form.section_title')" style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem 2.25rem;">
                <dl style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.65rem 0.85rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->summaryLeft as $item)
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

                <dl style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.65rem 0.85rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->summaryRight as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if ($item['boolean'] !== null)
                                @if ($item['boolean'])
                                    <span style="display: inline-flex; align-items: center; gap: 0.35rem; color: #16a34a; font-weight: 600;">
                                        <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                                        <span>{{ $item['value'] }}</span>
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 0.35rem; color: #dc2626; font-weight: 600;">
                                        <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem;" />
                                        <span>{{ $item['value'] }}</span>
                                    </span>
                                @endif
                            @elseif (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
