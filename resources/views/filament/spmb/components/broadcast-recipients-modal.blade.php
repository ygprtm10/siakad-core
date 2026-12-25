<!-- Native Filament 5 Modal Content Listing Attached Broadcast Recipients -->
<div style="display: flex; flex-direction: column; gap: 1rem;">
    @if ($recipients === [])
        <x-filament::empty-state
            icon="heroicon-o-users"
            :heading="__('spmb.broadcasts.modal.empty_heading')"
            :description="__('spmb.broadcasts.modal.empty_description')"
        />
    @else
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.broadcasts.modal.columns.code') }}</th>
                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.broadcasts.modal.columns.name') }}</th>
                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.broadcasts.modal.columns.email') }}</th>
                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.broadcasts.modal.columns.status') }}</th>
                        <th style="padding: 0.65rem 0.5rem; text-align: right;">{{ __('spmb.broadcasts.modal.columns.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recipients as $recipient)
                        <tr wire:key="broadcast-modal-recipient-{{ $recipient['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                            <td style="padding: 0.65rem 0.5rem; font-family: monospace; font-weight: 600;">
                                {{ $recipient['code'] }}
                            </td>
                            <td style="padding: 0.65rem 0.5rem;">
                                <div style="font-weight: 600;">{{ $recipient['name'] }}</div>
                                <div style="font-size: 0.72rem; opacity: 0.7;">{{ $recipient['type_label'] }}</div>
                            </td>
                            <td style="padding: 0.65rem 0.5rem;">
                                {{ $recipient['email'] }}
                            </td>
                            <td style="padding: 0.65rem 0.5rem;">
                                <x-filament::badge :color="$recipient['status_color']" size="sm">
                                    {{ $recipient['status_label'] }}
                                </x-filament::badge>
                                @if ($recipient['sent_at_label'])
                                    <div style="font-size: 0.72rem; opacity: 0.7; margin-top: 0.2rem;">
                                        {{ $recipient['sent_at_label'] }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 0.65rem 0.5rem; text-align: right;">
                                @if ($recipient['can_remove'])
                                    <x-filament::button
                                        wire:click="removeRecipient({{ $recipient['id'] }})"
                                        color="danger"
                                        size="sm"
                                        icon="heroicon-o-trash"
                                        :tooltip="__('spmb.broadcasts.actions.remove')"
                                        label-sr-only
                                    >
                                        {{ __('spmb.broadcasts.actions.remove') }}
                                    </x-filament::button>
                                @else
                                    <span style="font-size: 0.75rem; opacity: 0.6;">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
