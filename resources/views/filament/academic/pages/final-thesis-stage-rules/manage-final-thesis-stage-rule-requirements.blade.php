<!-- Logic-free Syarat Tahapan sub-navigation page on FinalThesisStageRuleResource (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Read-Only 3-Column Summary Strip -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem 1.5rem; min-width: 0;">
                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.final_theses.stage_rules.fields.unit') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.9375rem; font-weight: 700; overflow-wrap: break-word;">
                        {{ $this->ruleSummary['unit_label'] ?? '-' }}
                    </div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.final_theses.stage_rules.fields.effective_period') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.9375rem; font-weight: 600;">
                        {{ $this->ruleSummary['effective_period_label'] ?? '-' }}
                    </div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.final_theses.stage_rules.fields.thesis_type') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.9375rem; font-weight: 600;">
                        {{ $this->ruleSummary['thesis_type_label'] ?? '-' }}
                    </div>
                </div>
            </div>
        </x-filament::section>

        @if (empty($this->stageTabs))
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('academic.final_theses.stage_rules.requirements_page.empty_stages')"
            />
        @else
            <!-- Dynamic Stage Tabs driven by Detail Tahap -->
            <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->stageTabs as $tab)
                        <x-filament::tabs.item
                            wire:key="rule-req-tab-{{ $tab['id'] }}"
                            :active="$this->activeStageItemId === $tab['id']"
                            wire:click="switchStageTab({{ $tab['id'] }})"
                            :icon="$tab['icon']"
                            :badge="$tab['badge']"
                            :badge-color="$tab['badge_color']"
                        >
                            {{ $tab['label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>

            @if ($this->isEditing)
                <!-- Add / Edit Mode: 100% Native Filament 5 Table Repeater -->
                <x-filament::section style="min-width: 0; width: 100%; max-width: 100%;">
                    <form wire:submit="saveRequirements" style="display: grid; gap: 1rem; min-width: 0; overflow-x: auto;">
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

        <!-- Bottom Native Info Callout with clickable Detail Tahap link -->
        <x-filament::callout color="info" icon="heroicon-o-information-circle">
            <x-slot name="description">
                {{ __('academic.final_theses.stage_rules.requirements_page.info_prefix') }}
                <a
                    href="{{ $this->detailStageUrl }}"
                    class="fi-link font-semibold underline"
                >
                    {{ __('academic.final_theses.stage_rules.requirements_page.info_link') }}
                </a>
            </x-slot>
        </x-filament::callout>
    </div>
</x-filament-panels::page>
