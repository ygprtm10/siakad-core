<!-- Logic-free Syarat & Jadwal Ujian sub-navigation page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if (! empty($this->stageTabs))
            <div style="min-width: 0; width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->stageTabs as $stageTab)
                        <x-filament::tabs.item
                            :active="! empty($stageTab['is_active'])"
                            wire:click="selectStage('{{ $stageTab['name'] }}')"
                            :badge="__('academic.final_theses.exam_requirements.stage_weight_badge', ['weight' => $stageTab['weight_label']])"
                            :badge-color="! empty($stageTab['all_requirements_met']) ? 'success' : 'warning'"
                            :icon="! empty($stageTab['all_requirements_met']) ? 'heroicon-o-check-circle' : 'heroicon-o-exclamation-triangle'"
                        >
                            {{ $stageTab['tab_label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>
        @endif

        <x-filament::section :heading="__('academic.final_theses.exam_requirements.sections.requirements')" style="min-width: 0; width: 100%; max-width: 100%;">
            @if (! empty($this->requirements))
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 46rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                            {{ __('academic.final_theses.exam_requirements.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 18rem;">
                                            {{ __('academic.final_theses.exam_requirements.columns.requirement_and_description') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 14rem;">
                                            {{ __('academic.final_theses.exam_requirements.columns.supporting_file') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="min-width: 8.5rem;">
                                            {{ __('academic.final_theses.exam_requirements.columns.validated_at') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; font-weight: 600;">
                                                <x-filament::input.checkbox
                                                    wire:click="toggleAllValidated"
                                                    :checked="$this->allValidated"
                                                    :disabled="! $this->canManage()"
                                                    :aria-label="__('academic.final_theses.exam_requirements.columns.valid')"
                                                />
                                                <span>{{ __('academic.final_theses.exam_requirements.columns.valid') }}</span>
                                            </label>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->requirements as $item)
                                        <tr class="fi-ta-row" wire:key="ft-req-row-{{ $item['requirement_id'] }}">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                {{ $item['no'] }}
                                            </td>
                                            <td style="white-space: normal; vertical-align: top;">
                                                <div style="font-weight: 500;">{{ $item['name'] }}</div>
                                                @if ($item['description'] !== '')
                                                    <div style="font-size: 0.8125rem; opacity: 0.72; margin-top: 0.2rem;">
                                                        {{ $item['description'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="vertical-align: top;">
                                                <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.35rem;">
                                                    @if (! empty($item['file_url']))
                                                        <a
                                                            href="{{ $item['file_url'] }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="fi-link"
                                                            style="text-decoration: underline; font-size: 0.8125rem; word-break: break-all;"
                                                        >
                                                            {{ $item['file_name'] ?? __('academic.final_theses.exam_requirements.actions.open_file') }}
                                                        </a>
                                                    @endif
                                                    @if ($this->canManage())
                                                        <x-filament::button
                                                            type="button"
                                                            size="xs"
                                                            color="info"
                                                            outlined
                                                            icon="heroicon-o-paper-clip"
                                                            wire:click="mountAction('uploadRequirementFile', { requirementId: {{ $item['requirement_id'] }} })"
                                                        >
                                                            {{ __('academic.final_theses.exam_requirements.actions.upload_file') }}
                                                        </x-filament::button>
                                                    @endif
                                                </div>
                                            </td>
                                            <td style="text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                {{ $item['validated_at_formatted'] }}
                                            </td>
                                            <td style="text-align: center; vertical-align: top;">
                                                <x-filament::input.checkbox
                                                    wire:model.live="checks.{{ $item['requirement_id'] }}.is_validated"
                                                    :disabled="! $this->canManage()"
                                                    :aria-label="$item['name']"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <x-filament::callout
                    color="info"
                    icon="heroicon-o-information-circle"
                    :description="__('academic.final_theses.exam_requirements.empty_requirements')"
                />
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('academic.final_theses.exam_requirements.sections.exams')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; width: 100%;">
                @if (! $this->allRequirementsMet)
                    <x-filament::callout
                        color="warning"
                        icon="heroicon-o-exclamation-triangle"
                        :description="__('academic.final_theses.exam_requirements.unmet_warning')"
                    />
                @endif

                <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
                    {{ $this->table }}
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
