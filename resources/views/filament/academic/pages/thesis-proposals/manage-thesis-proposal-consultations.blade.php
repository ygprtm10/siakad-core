<!-- Logic-free Rekap Percakapan Bimbingan sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if (! $this->hasSupervisions)
            <div style="background: rgba(14, 165, 233, 0.12); border: 1px solid rgba(14, 165, 233, 0.35); color: #0369A1; border-radius: 0.5rem; padding: 1rem 1.25rem; font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: 0.65rem;">
                <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;" />
                <span>{{ __('academic.thesis_proposals.consultations.empty_banner') }}</span>
            </div>
        @else
            <x-filament::section compact>
                {{ $this->sessionForm }}
            </x-filament::section>

            <x-filament::section :heading="__('academic.thesis_proposals.consultations.sections.session_info')" compact>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem 1.25rem; font-size: 0.875rem; min-width: 0;">
                    <div>
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('academic.thesis_proposals.supervisions.fields.supervision_number') }}:</span>
                        <span style="font-weight: 600;">{{ $this->selectedSessionMeta['number'] ?? '-' }}</span>
                    </div>
                    <div>
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('academic.thesis_proposals.supervisions.fields.supervision_date') }}:</span>
                        <span>{{ $this->selectedSessionMeta['date'] ?? '-' }}</span>
                    </div>
                    <div>
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('academic.thesis_proposals.supervisions.fields.supervisor') }}:</span>
                        <span>{{ $this->selectedSessionMeta['lecturer_name'] ?? '-' }}</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.45rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('academic.thesis_proposals.supervisions.fields.is_approved') }}:</span>
                        <x-filament::badge :color="! empty($this->selectedSessionMeta['is_approved']) ? 'success' : 'warning'">
                            {{ $this->selectedSessionMeta['approval_label'] ?? '-' }}
                        </x-filament::badge>
                    </div>
                </div>
                <div style="margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px solid rgba(148, 163, 184, 0.25); font-size: 0.875rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('academic.thesis_proposals.supervisions.fields.topic') }}:</span>
                    <span style="font-weight: 600;">{{ $this->selectedSessionMeta['topic'] ?? '-' }}</span>
                </div>
            </x-filament::section>

            <x-filament::section :heading="__('academic.thesis_proposals.consultations.sections.conversation')">
                <div style="display: grid; gap: 0.75rem; min-width: 0;">
                    @forelse ($this->consultationMessages as $msg)
                        <div style="border: 1px solid rgba(148, 163, 184, 0.30); border-radius: 0.5rem; padding: 0.85rem 1rem; background: {{ $msg['sender_role'] === 'lecturer' ? 'rgba(14, 165, 233, 0.06)' : 'rgba(148, 163, 184, 0.06)' }}; min-width: 0;">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.4rem;">
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 600; font-size: 0.875rem;">{{ $msg['sender_name'] }}</span>
                                    <x-filament::badge :color="$msg['sender_role'] === 'lecturer' ? 'info' : ($msg['sender_role'] === 'student' ? 'success' : 'gray')">
                                        {{ $msg['sender_role_label'] }}
                                    </x-filament::badge>
                                </div>
                                <span style="font-size: 0.75rem; opacity: 0.70; font-variant-numeric: tabular-nums;">{{ $msg['sent_at'] }}</span>
                            </div>
                            <p style="margin: 0; font-size: 0.875rem; white-space: pre-line; overflow-wrap: break-word;">{{ $msg['message'] }}</p>
                        </div>
                    @empty
                        <div style="padding: 1.25rem; text-align: center; font-size: 0.875rem; opacity: 0.75; border: 1px dashed rgba(148, 163, 184, 0.45); border-radius: 0.5rem;">
                            {{ __('academic.thesis_proposals.consultations.empty_messages') }}
                        </div>
                    @endforelse
                </div>
            </x-filament::section>

            @if ($this->canManage())
                <x-filament::section :heading="__('academic.thesis_proposals.consultations.sections.new_message')">
                    <form wire:submit="sendMessage" style="display: grid; gap: 1rem; min-width: 0;">
                        {{ $this->messageForm }}

                        <div style="display: flex; justify-content: flex-end;">
                            <x-filament::button type="submit" color="success" icon="heroicon-o-paper-airplane">
                                {{ __('academic.thesis_proposals.consultations.actions.send_message') }}
                            </x-filament::button>
                        </div>
                    </form>
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
