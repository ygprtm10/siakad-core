<!-- Logic-free Detail & Percakapan Bimbingan Tugas Akhir page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section :heading="__('academic.final_theses.supervisions.detail_section')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 1.5rem; min-width: 0;">
                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.supervisions.fields.supervision_number') }}</div>
                        <div style="font-size: 0.9rem; font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->detailViewData['supervision_number'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.supervisions.fields.supervision_date') }}</div>
                        <div style="font-size: 0.9rem;">{{ $this->detailViewData['supervision_date'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.supervisions.fields.supervisor') }}</div>
                        <div style="font-size: 0.9rem;">{{ $this->detailViewData['supervisor_name'] ?? '-' }}</div>
                    </div>
                </div>

                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.supervisions.fields.topic') }}</div>
                        <div style="font-size: 0.9rem; font-weight: 600; overflow-wrap: break-word;">{{ $this->detailViewData['topic'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.supervisions.fields.stage') }}</div>
                        <div style="font-size: 0.9rem;">{{ $this->detailViewData['stage_name'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.supervisions.fields.is_approved') }}</div>
                        <div style="margin-top: 0.25rem;">
                            <x-filament::badge :color="! empty($this->detailViewData['is_approved']) ? 'success' : 'warning'">
                                {{ $this->detailViewData['approval_label'] ?? '-' }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(148, 163, 184, 0.25);">
                <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.35rem;">{{ __('academic.final_theses.supervisions.fields.description') }}</div>
                <div style="font-size: 0.9rem; white-space: pre-line; overflow-wrap: break-word;">{{ $this->detailViewData['description'] ?? '-' }}</div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('academic.final_theses.supervisions.sections.supporting')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; gap: 1rem; min-width: 0;">
                <div>
                    <div style="font-size: 0.8rem; font-weight: 600; opacity: 0.75; margin-bottom: 0.35rem;">{{ __('academic.final_theses.supervisions.fields.links') }}</div>
                    @forelse ($this->detailViewData['links'] ?? [] as $link)
                        <div style="margin-bottom: 0.25rem; overflow-wrap: anywhere;">
                            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" style="color: #0284C7; text-decoration: underline; font-size: 0.875rem;">
                                {{ $link }}
                            </a>
                        </div>
                    @empty
                        <span style="font-size: 0.875rem; opacity: 0.65;">-</span>
                    @endforelse
                </div>

                <div>
                    <div style="font-size: 0.8rem; font-weight: 600; opacity: 0.75; margin-bottom: 0.35rem;">{{ __('academic.final_theses.supervisions.fields.attachments') }}</div>
                    @forelse ($this->detailViewData['attachments'] ?? [] as $file)
                        <div style="margin-bottom: 0.25rem; overflow-wrap: anywhere;">
                            <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer" style="color: #0284C7; text-decoration: underline; font-size: 0.875rem;">
                                {{ $file['name'] }}
                            </a>
                        </div>
                    @empty
                        <span style="font-size: 0.875rem; opacity: 0.65;">-</span>
                    @endforelse
                </div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('academic.final_theses.supervisions.sections.conversation')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; gap: 1rem; min-width: 0;">
                @forelse ($this->messagesViewData as $msg)
                    <div
                        style="
                            border: 1px solid rgba(148, 163, 184, 0.26);
                            border-radius: 0.75rem;
                            padding: 0.75rem 1rem;
                            display: grid;
                            gap: 0.35rem;
                            min-width: 0;
                        "
                    >
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <span style="font-size: 0.875rem; font-weight: 700;">{{ $msg['sender_name'] }}</span>
                                <x-filament::badge :color="$msg['role_color']" size="sm">
                                    {{ $msg['sender_role_label'] }}
                                </x-filament::badge>
                            </div>
                            <span style="font-size: 0.75rem; opacity: 0.68; font-variant-numeric: tabular-nums;">{{ $msg['sent_at'] }}</span>
                        </div>
                        <div style="font-size: 0.875rem; white-space: pre-line; overflow-wrap: break-word;">{{ $msg['message'] }}</div>
                    </div>
                @empty
                    <x-filament::callout
                        color="gray"
                        icon="heroicon-o-chat-bubble-left-ellipsis"
                        :description="__('academic.final_theses.supervisions.print.no_conversations')"
                    />
                @endforelse

                @if ($this->canManage())
                    <form wire:submit="sendMessage" style="display: grid; gap: 0.85rem; padding-top: 0.75rem; border-top: 1px solid rgba(148, 163, 184, 0.25); min-width: 0;">
                        {{ $this->form }}

                        <div style="display: flex; justify-content: flex-end;">
                            <x-filament::button type="submit" color="primary" icon="heroicon-o-paper-airplane">
                                {{ __('academic.final_theses.supervisions.actions.send_message') }}
                            </x-filament::button>
                        </div>
                    </form>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
