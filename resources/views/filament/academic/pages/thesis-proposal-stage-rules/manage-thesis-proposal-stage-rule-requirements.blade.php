<!-- Logic-free Syarat Proposal sub-navigation page on ThesisProposalStageRuleResource (100% native Filament 5 components) -->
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

        @if (empty($this->stageTabs))
            <x-filament::section style="min-width: 0; width: 100%; max-width: 100%;">
                <p style="margin: 0; font-size: 0.875rem; opacity: 0.75; text-align: center; padding: 1.25rem 0;">
                    {{ __('academic.thesis_proposals.stage_rules.requirements_page.empty_stages') }}
                </p>
            </x-filament::section>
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
                <!-- View Mode: Overflow-Safe Requirements Table -->
                <x-filament::section style="min-width: 0; width: 100%; max-width: 100%;">
                    @if (empty($this->activeRequirements))
                        <p style="margin: 0; font-size: 0.875rem; opacity: 0.75; text-align: center; padding: 1.5rem 0;">
                            {{ __('academic.thesis_proposals.stage_rules.requirements_page.empty_requirements') }}
                        </p>
                    @else
                        <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); background: rgba(148, 163, 184, 0.08);">
                                        <th style="padding: 0.65rem 0.75rem; text-align: left; min-width: 18rem;">
                                            {{ __('academic.thesis_proposals.stage_rules.requirements_page.columns.name_and_notes') }}
                                        </th>
                                        <th style="padding: 0.65rem 0.75rem; text-align: left; white-space: nowrap; min-width: 8.5rem;">
                                            {{ __('academic.thesis_proposals.stage_rules.requirements_page.columns.requirement_type') }}
                                        </th>
                                        <th style="padding: 0.65rem 0.75rem; text-align: center; white-space: nowrap; width: 6rem;">
                                            {{ __('academic.thesis_proposals.stage_rules.requirements_page.columns.quantity') }}
                                        </th>
                                        <th style="padding: 0.65rem 0.75rem; text-align: center; white-space: nowrap; width: 7.5rem;">
                                            {{ __('academic.thesis_proposals.stage_rules.requirements_page.columns.status') }}
                                        </th>
                                        @if ($this->canManage())
                                            <th style="padding: 0.65rem 0.75rem; text-align: center; white-space: nowrap; width: 5.5rem;">
                                                {{ __('academic.thesis_proposals.stage_rules.requirements_page.columns.actions') }}
                                            </th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->activeRequirements as $row)
                                        <tr wire:key="stage-req-{{ $row['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.22);">
                                            <td style="padding: 0.7rem 0.75rem; vertical-align: top;">
                                                <div style="font-weight: 600;">{{ $row['name'] }}</div>
                                                @if ($row['description'] !== '')
                                                    <div style="font-size: 0.8rem; opacity: 0.72; margin-top: 0.2rem; overflow-wrap: break-word;">
                                                        {{ $row['description'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.7rem 0.75rem; white-space: nowrap; vertical-align: top;">
                                                {{ $row['requirement_type_label'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.75rem; text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                {{ $row['quantity_display'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.75rem; text-align: center; white-space: nowrap; vertical-align: top;">
                                                <x-filament::badge :color="$row['is_active'] ? 'success' : 'gray'">
                                                    {{ $row['status_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            @if ($this->canManage())
                                                <td style="padding: 0.7rem 0.75rem; text-align: center; white-space: nowrap; vertical-align: top;">
                                                    <x-filament::icon-button
                                                        icon="heroicon-o-trash"
                                                        color="danger"
                                                        size="sm"
                                                        :label="__('academic.thesis_proposals.actions.delete')"
                                                        :tooltip="__('academic.thesis_proposals.actions.delete')"
                                                        wire:click="mountAction('deleteRequirement', { requirementId: {{ $row['id'] }} })"
                                                    />
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @endif
        @endif

        <!-- Bottom Info Callout with clickable link to Detail Tahap -->
        <div style="display: flex; align-items: flex-start; gap: 0.65rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.28); font-size: 0.875rem; min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
            <x-filament::icon
                icon="heroicon-o-information-circle"
                style="width: 1.25rem; height: 1.25rem; color: #0284C7; flex-shrink: 0; margin-top: 0.1rem;"
            />
            <div style="min-width: 0; overflow-wrap: break-word;">
                <span>{{ __('academic.thesis_proposals.stage_rules.requirements_page.info_prefix') }}</span>
                <a
                    href="{{ $this->detailStagesUrl }}"
                    style="font-weight: 700; color: #0284C7; text-decoration: underline; margin-left: 0.25rem;"
                >
                    {{ __('academic.thesis_proposals.stage_rules.requirements_page.info_link') }}
                </a>
            </div>
        </div>
    </div>
</x-filament-panels::page>
