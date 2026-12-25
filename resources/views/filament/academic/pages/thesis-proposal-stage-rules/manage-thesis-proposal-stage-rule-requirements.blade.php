<!-- Logic-free Syarat Proposal sub-navigation page on ThesisProposalStageRuleResource (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- 2-column summary strip -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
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

        @if (empty($this->stageTabs))
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('academic.thesis_proposals.stage_rules.requirements_page.empty_stages')"
            />
        @else
            <!-- Dynamic Stage Tabs driven by Detail Tahap -->
            <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->stageTabs as $tab)
                        <x-filament::tabs.item
                            wire:key="stage-tab-{{ $tab['id'] }}"
                            :active="$this->activeStageItemId === $tab['id']"
                            wire:click="switchStageTab({{ $tab['id'] }})"
                        >
                            {{ $tab['label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>

            @if ($this->isEditing)
                <!-- Edit / Add Mode: 100% Native Filament 5 Repeater -->
                <x-filament::section style="min-width: 0; width: 100%; max-width: 100%;">
                    <form wire:submit="saveRequirements" style="display: grid; gap: 1rem; min-width: 0;">
                        {{ $this->requirementsForm }}
                    </form>
                </x-filament::section>
            @else
                <!-- View Mode: Native Filament 5 Table -->
                <div style="min-width: 0; width: 100%; max-width: 100%;">
                    {{ $this->table }}
                </div>
            @endif
        @endif

        <!-- Native Filament 5 Info Callout with clickable link to Detail Tahap -->
        <x-filament::callout color="info" icon="heroicon-o-information-circle">
            <x-slot name="description">
                {{ __('academic.thesis_proposals.stage_rules.requirements_page.info_prefix') }}
                <a
                    href="{{ $this->detailStagesUrl }}"
                    class="fi-link font-semibold underline"
                >
                    {{ __('academic.thesis_proposals.stage_rules.requirements_page.info_link') }}
                </a>
            </x-slot>
        </x-filament::callout>
    </div>
</x-filament-panels::page>
