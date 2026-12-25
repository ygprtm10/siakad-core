<!-- Logic-free Detail Tahap sub-navigation page on ThesisProposalStageRuleResource (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Light-blue 2-column summary strip -->
        <x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0.65rem 1.5rem; width: 100%; min-width: 0;">
                <div style="display: grid; grid-template-columns: minmax(6rem, 7.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                    <span style="font-weight: 600; opacity: 0.78; min-width: 0;">{{ __('academic.thesis_proposals.stage_rules.fields.unit') }}</span>
                    <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word;">{{ $this->ruleSummary['unit_label'] ?? '-' }}</span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(6rem, 7.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                    <span style="font-weight: 600; opacity: 0.78; min-width: 0;">{{ __('academic.thesis_proposals.stage_rules.fields.thesis_type') }}</span>
                    <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word;">{{ $this->ruleSummary['thesis_type_label'] ?? '-' }}</span>
                </div>
            </div>
        </x-filament::section>

        @if ($this->isEditing)
            <x-filament::section style="min-width: 0; width: 100%; max-width: 100%;">
                <form wire:submit="saveStages" style="display: grid; gap: 1rem; min-width: 0;">
                    {{ $this->stagesForm }}
                </form>
            </x-filament::section>
        @else
            <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
                {{ $this->table }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
