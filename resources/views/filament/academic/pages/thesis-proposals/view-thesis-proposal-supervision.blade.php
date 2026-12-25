<!-- Logic-free Detail Bimbingan Proposal sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 1.5rem; min-width: 0;">
                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.thesis_proposals.supervisions.fields.supervision_number') }}</div>
                        <div style="font-size: 0.9rem; font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->detailViewData['supervision_number'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.thesis_proposals.supervisions.fields.supervisor') }}</div>
                        <div style="font-size: 0.9rem;">{{ $this->detailViewData['supervisor_name'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.thesis_proposals.supervisions.fields.supervision_date') }}</div>
                        <div style="font-size: 0.9rem;">{{ $this->detailViewData['supervision_date'] ?? '-' }}</div>
                    </div>
                </div>

                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.thesis_proposals.supervisions.fields.topic') }}</div>
                        <div style="font-size: 0.9rem; font-weight: 600;">{{ $this->detailViewData['topic'] ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.thesis_proposals.supervisions.fields.is_approved') }}</div>
                        <div style="margin-top: 0.25rem;">
                            <x-filament::badge :color="! empty($this->detailViewData['is_approved']) ? 'success' : 'warning'">
                                {{ $this->detailViewData['approval_label'] ?? '-' }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(148, 163, 184, 0.25);">
                <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.35rem;">{{ __('academic.thesis_proposals.supervisions.fields.discussion') }}</div>
                <div style="font-size: 0.9rem; white-space: pre-line; overflow-wrap: break-word;">{{ $this->detailViewData['discussion'] ?? '-' }}</div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('academic.thesis_proposals.supervisions.sections.supporting_files')">
            <div style="display: grid; gap: 1rem; min-width: 0;">
                <div>
                    <div style="font-size: 0.8rem; font-weight: 600; opacity: 0.75; margin-bottom: 0.35rem;">{{ __('academic.thesis_proposals.supervisions.fields.links') }}</div>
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
                    <div style="font-size: 0.8rem; font-weight: 600; opacity: 0.75; margin-bottom: 0.35rem;">{{ __('academic.thesis_proposals.supervisions.fields.attachments') }}</div>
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
    </div>
</x-filament-panels::page>
