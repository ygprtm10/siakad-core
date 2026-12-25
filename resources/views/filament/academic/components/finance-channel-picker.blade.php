<!-- Native clickable Midtrans payment channel card picker for Generate Virtual Account modal (logic-free Blade template) -->
<div
    x-data="{ selected: @js($selectedChannel ?? 'qris') }"
    style="display: grid; gap: 0.75rem; min-width: 0; width: 100%;"
>
    <div style="font-size: 0.875rem; font-weight: 600;">
        {{ __('academic.student_finance.modal.select_channel') }}
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; min-width: 0; width: 100%;">
        @foreach ($channels ?? [] as $channel)
            <button
                type="button"
                wire:key="channel-card-{{ $channel['code'] }}"
                x-on:click="selected = '{{ $channel['code'] }}'; $wire.set('mountedActions.0.data.channel_code', '{{ $channel['code'] }}')"
                x-bind:style="selected === '{{ $channel['code'] }}'
                    ? 'border: 2px solid var(--primary-600); background: rgba(59, 130, 246, 0.08);'
                    : 'border: 1px solid rgba(148, 163, 184, 0.35); background: transparent;'"
                style="display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.85rem; border-radius: 0.5rem; text-align: left; cursor: pointer; width: 100%; min-width: 0; box-sizing: border-box;"
            >
                <div style="flex-shrink: 0; width: 3rem; height: 2.25rem; border-radius: 0.375rem; background: {{ $channel['badge_bg'] }}; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.02em;">
                    {{ $channel['badge_code'] }}
                </div>

                <div style="display: grid; gap: 0.2rem; min-width: 0; flex: 1;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="font-weight: 700; font-size: 0.9rem;">{{ $channel['label'] }}</span>
                        <x-filament::badge color="info" size="sm">
                            {{ $channel['gateway'] }}
                        </x-filament::badge>
                    </div>
                    <div style="font-size: 0.78rem; opacity: 0.78;">
                        {{ __('academic.student_finance.modal.admin_fee_label') }}:
                        <strong style="font-variant-numeric: tabular-nums;">{{ $channel['admin_fee_formatted'] }}</strong>
                    </div>
                    <div style="font-size: 0.73rem; opacity: 0.68;">
                        {{ $channel['hint'] }}
                    </div>
                </div>
            </button>
        @endforeach
    </div>

    <x-filament::callout
        color="info"
        icon="heroicon-o-information-circle"
        :description="__('academic.student_finance.modal.snap_lock_notice')"
    />
</div>
