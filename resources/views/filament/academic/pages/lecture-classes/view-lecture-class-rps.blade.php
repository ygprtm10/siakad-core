<!-- Logic-free RPS sub-navigation page for Kelas Kuliah > RPS -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Read-Only Course RPS Summary Card -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0; min-width: 0; width: 100%;">
                <!-- Row 1: Tujuan Instruksional Umum -->
                <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.75rem 1.5rem; padding: 0.9rem 0; border-bottom: 1px solid rgba(148, 163, 184, 0.22); align-items: start; min-width: 0;">
                    <div style="font-size: 0.875rem; font-weight: 600; opacity: 0.85;">
                        {{ __('academic.class_data.class_rps.fields.general_instructional_objective') }}
                    </div>
                    <div style="min-width: 0; font-size: 0.875rem; line-height: 1.65; overflow-wrap: break-word;">
                        @if ($this->rpsSummary['has_objective'])
                            <div class="fi-prose" style="min-width: 0; max-width: 100%;">
                                {{ $this->rpsSummary['general_instructional_objective_html'] }}
                            </div>
                        @else
                            <span style="opacity: 0.6;">-</span>
                        @endif
                    </div>
                </div>

                <!-- Row 2: Bahan Ajar -->
                <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.75rem 1.5rem; padding: 0.9rem 0; border-bottom: 1px solid rgba(148, 163, 184, 0.22); align-items: start; min-width: 0;">
                    <div style="font-size: 0.875rem; font-weight: 600; opacity: 0.85;">
                        {{ __('academic.class_data.class_rps.fields.learning_materials') }}
                    </div>
                    <div style="min-width: 0; font-size: 0.875rem; line-height: 1.65; overflow-wrap: break-word;">
                        @if ($this->rpsSummary['has_learning_materials'])
                            <div class="fi-prose" style="min-width: 0; max-width: 100%;">
                                {{ $this->rpsSummary['learning_materials_html'] }}
                            </div>
                        @else
                            <span style="opacity: 0.6;">-</span>
                        @endif
                    </div>
                </div>

                <!-- Row 3: Dokumen RPS -->
                <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.75rem 1.5rem; padding: 0.9rem 0; align-items: center; min-width: 0;">
                    <div style="font-size: 0.875rem; font-weight: 600; opacity: 0.85;">
                        {{ __('academic.class_data.class_rps.fields.rps_document') }}
                    </div>
                    <div style="min-width: 0; font-size: 0.875rem; overflow-wrap: anywhere;">
                        @if (! empty($this->rpsSummary['rps_document_url']))
                            <a
                                href="{{ $this->rpsSummary['rps_document_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.45rem 0.85rem; border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.32); background: rgba(14, 165, 233, 0.08); color: #0369A1; font-size: 0.875rem; font-weight: 600; text-decoration: none; max-width: 100%;"
                            >
                                <x-filament::icon icon="heroicon-o-document-arrow-down" style="width: 1.1rem; height: 1.1rem; flex-shrink: 0;" />
                                <span>{{ $this->rpsSummary['rps_document_name'] }}</span>
                            </a>
                        @else
                            <span style="opacity: 0.6;">-</span>
                        @endif
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
