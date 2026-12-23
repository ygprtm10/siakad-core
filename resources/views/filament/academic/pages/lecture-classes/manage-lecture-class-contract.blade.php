<!-- Logic-free Course Contract sub-navigation page for Kelas Kuliah > Kontrak Kuliah -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        @if ($this->isEditing)
            <!-- Edit Mode Form -->
            <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
                <form wire:submit="saveContract" style="min-width: 0; width: 100%; max-width: 100%;">
                    {{ $this->form }}
                </form>
            </x-filament::section>
        @else
            <!-- View Mode Read-Only Contract Details -->
            <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: grid; gap: 1.5rem; min-width: 0; width: 100%;">
                    <div style="display: grid; gap: 0.5rem; min-width: 0;">
                        <div style="font-size: 0.875rem; font-weight: 600; opacity: 0.85;">
                            {{ __('academic.class_data.class_contract.fields.contract_content') }}
                        </div>

                        @if ($this->sanitizedContractHtml)
                            <div
                                class="fi-prose"
                                style="min-width: 0; max-width: 100%; overflow-wrap: break-word; padding: 1rem 1.15rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.25); background: rgba(148, 163, 184, 0.04); font-size: 0.9rem; line-height: 1.65;"
                            >
                                {{ $this->sanitizedContractHtml }}
                            </div>
                        @else
                            <div style="font-size: 0.875rem; opacity: 0.6;">
                                {{ __('academic.class_data.class_contract.empty.content') }}
                            </div>
                        @endif
                    </div>

                    <div style="display: grid; gap: 0.5rem; min-width: 0; border-top: 1px solid rgba(148, 163, 184, 0.2); padding-top: 1.15rem;">
                        <div style="font-size: 0.875rem; font-weight: 600; opacity: 0.85;">
                            {{ __('academic.class_data.class_contract.fields.contract_document') }}
                        </div>

                        @if (! empty($this->contractMeta['document_url']))
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; min-width: 0;">
                                <a
                                    href="{{ $this->contractMeta['document_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.85rem; border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.3); background: rgba(14, 165, 233, 0.08); color: #0369A1; font-size: 0.875rem; font-weight: 600; text-decoration: none; max-width: 100%; overflow-wrap: anywhere;"
                                >
                                    <x-filament::icon icon="heroicon-o-document-arrow-down" style="width: 1.15rem; height: 1.15rem; flex-shrink: 0;" />
                                    <span>{{ $this->contractMeta['document_filename'] }}</span>
                                </a>
                            </div>
                        @else
                            <div style="font-size: 0.875rem; opacity: 0.6;">-</div>
                        @endif
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
