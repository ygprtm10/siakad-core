<!-- Logic-free Komposisi Nilai Tugas Akhir page (View & Ubah Data Edit mode, 100% native Filament 5 & neutral fi-ta-* surface) -->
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
                :description="__('academic.final_theses.stage_rules.compositions_page.empty_stages')"
            />
        @else
            <!-- Dynamic Stage Tabs driven by Detail Tahap -->
            <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->stageTabs as $tab)
                        <x-filament::tabs.item
                            wire:key="rule-comp-tab-{{ $tab['id'] }}"
                            :active="$this->activeStageItemId === $tab['id']"
                            wire:click="switchStageTab({{ $tab['id'] }})"
                            :icon="$tab['icon']"
                            :badge="$tab['weight_badge']"
                            :badge-color="$tab['badge_color']"
                        >
                            {{ $tab['label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>

            <!-- Section: Komposisi & Bobot Penilai (Neutral Filament 5 fi-ta-* surface) -->
            <x-filament::section
                :heading="__('academic.final_theses.stage_rules.compositions_page.section_heading')"
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 44rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="min-width: 18rem;">
                                            {{ __('academic.final_theses.stage_rules.compositions_page.columns.evaluator_composition') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 16rem;">
                                            <div>{{ __('academic.final_theses.stage_rules.compositions_page.columns.role_weight_and_portion') }}</div>
                                            <div style="font-size: 0.72rem; font-weight: 400; opacity: 0.72;">
                                                {{ __('academic.final_theses.stage_rules.compositions_page.columns.role_weight_sublabel') }}
                                            </div>
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 15rem;">
                                            <div>{{ __('academic.final_theses.stage_rules.compositions_page.columns.stage_contribution') }}</div>
                                            <div style="font-size: 0.72rem; font-weight: 400; opacity: 0.72;">
                                                {{ __('academic.final_theses.stage_rules.compositions_page.columns.stage_contribution_sublabel') }}
                                            </div>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Pembimbing Role Row -->
                                    <tr class="fi-ta-row">
                                        <td>
                                            @if ($this->isEditing)
                                                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                                    <x-filament::input.checkbox
                                                        wire:model.live="useSupervisorRole"
                                                        :aria-label="__('academic.final_theses.stage_rules.compositions_page.supervisor_label')"
                                                    />
                                                    <div>
                                                        <span style="font-weight: 600;">
                                                            {{ __('academic.final_theses.stage_rules.compositions_page.supervisor_label') }}
                                                        </span>
                                                        <span style="font-size: 0.75rem; opacity: 0.68; margin-left: 0.35rem;">
                                                            ({{ __('academic.final_theses.stage_rules.compositions_page.max_lecturers_hint') }})
                                                        </span>
                                                    </div>
                                                </label>
                                            @else
                                                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                                    @if (! empty($this->compositionViewData['use_supervisor_role']))
                                                        <x-filament::icon
                                                            icon="heroicon-o-check-circle"
                                                            style="width: 1.125rem; height: 1.125rem; color: #16A34A; flex-shrink: 0;"
                                                        />
                                                    @else
                                                        <x-filament::icon
                                                            icon="heroicon-o-x-circle"
                                                            style="width: 1.125rem; height: 1.125rem; color: #DC2626; flex-shrink: 0;"
                                                        />
                                                    @endif
                                                    <div>
                                                        <span style="font-weight: 600;">
                                                            {{ __('academic.final_theses.stage_rules.compositions_page.supervisor_label') }}
                                                        </span>
                                                        <span style="font-size: 0.75rem; opacity: 0.68; margin-left: 0.35rem;">
                                                            ({{ __('academic.final_theses.stage_rules.compositions_page.max_lecturers_hint') }})
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            @if ($this->isEditing)
                                                <x-filament::input.wrapper
                                                    suffix="%"
                                                    :disabled="! $this->useSupervisorRole"
                                                    :valid="! $errors->has('supervisorRoleWeight') && ! $errors->has('totalRoleWeight')"
                                                >
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.250ms="supervisorRoleWeight"
                                                        :disabled="! $this->useSupervisorRole"
                                                        placeholder="0"
                                                        :aria-label="__('academic.final_theses.stage_rules.compositions_page.columns.role_weight') . ' ' . __('academic.final_theses.stage_rules.compositions_page.supervisor_label')"
                                                        style="text-align: right; font-variant-numeric: tabular-nums;"
                                                    />
                                                </x-filament::input.wrapper>
                                                @error('supervisorRoleWeight')
                                                    <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left; white-space: normal;">{{ $message }}</p>
                                                @enderror
                                            @elseif (! empty($this->compositionViewData['supervisor_weight_is_filled']))
                                                <span style="font-weight: 600;">
                                                    {{ $this->compositionViewData['supervisor_weight_label'] }}
                                                </span>
                                            @else
                                                <span style="font-style: italic; opacity: 0.65;">
                                                    {{ $this->compositionViewData['supervisor_weight_label'] ?? __('academic.final_theses.stage_rules.compositions_page.unfilled') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $this->compositionViewData['supervisor_contribution_label'] ?? '-' }}
                                        </td>
                                    </tr>

                                    @if (! $this->isEditing)
                                        @foreach ($this->compositionViewData['supervisor_portions'] ?? [] as $portion)
                                            <tr class="fi-ta-row">
                                                <td style="padding-left: 2.25rem; opacity: 0.85;">
                                                    {{ $portion['label'] }}
                                                </td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                    {{ $portion['portion_formatted'] }}
                                                </td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                    {{ $portion['contribution_formatted'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif

                                    <!-- Penguji Role Row -->
                                    <tr class="fi-ta-row">
                                        <td>
                                            @if ($this->isEditing)
                                                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                                    <x-filament::input.checkbox
                                                        wire:model.live="useExaminerRole"
                                                        :aria-label="__('academic.final_theses.stage_rules.compositions_page.examiner_label')"
                                                    />
                                                    <div>
                                                        <span style="font-weight: 600;">
                                                            {{ __('academic.final_theses.stage_rules.compositions_page.examiner_label') }}
                                                        </span>
                                                        <span style="font-size: 0.75rem; opacity: 0.68; margin-left: 0.35rem;">
                                                            ({{ __('academic.final_theses.stage_rules.compositions_page.max_lecturers_hint') }})
                                                        </span>
                                                    </div>
                                                </label>
                                            @else
                                                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                                    @if (! empty($this->compositionViewData['use_examiner_role']))
                                                        <x-filament::icon
                                                            icon="heroicon-o-check-circle"
                                                            style="width: 1.125rem; height: 1.125rem; color: #16A34A; flex-shrink: 0;"
                                                        />
                                                    @else
                                                        <x-filament::icon
                                                            icon="heroicon-o-x-circle"
                                                            style="width: 1.125rem; height: 1.125rem; color: #DC2626; flex-shrink: 0;"
                                                        />
                                                    @endif
                                                    <div>
                                                        <span style="font-weight: 600;">
                                                            {{ __('academic.final_theses.stage_rules.compositions_page.examiner_label') }}
                                                        </span>
                                                        <span style="font-size: 0.75rem; opacity: 0.68; margin-left: 0.35rem;">
                                                            ({{ __('academic.final_theses.stage_rules.compositions_page.max_lecturers_hint') }})
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            @if ($this->isEditing)
                                                <x-filament::input.wrapper
                                                    suffix="%"
                                                    :disabled="! $this->useExaminerRole"
                                                    :valid="! $errors->has('examinerRoleWeight') && ! $errors->has('totalRoleWeight')"
                                                >
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.250ms="examinerRoleWeight"
                                                        :disabled="! $this->useExaminerRole"
                                                        placeholder="0"
                                                        :aria-label="__('academic.final_theses.stage_rules.compositions_page.columns.role_weight') . ' ' . __('academic.final_theses.stage_rules.compositions_page.examiner_label')"
                                                        style="text-align: right; font-variant-numeric: tabular-nums;"
                                                    />
                                                </x-filament::input.wrapper>
                                                @error('examinerRoleWeight')
                                                    <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left; white-space: normal;">{{ $message }}</p>
                                                @enderror
                                            @elseif (! empty($this->compositionViewData['examiner_weight_is_filled']))
                                                <span style="font-weight: 600;">
                                                    {{ $this->compositionViewData['examiner_weight_label'] }}
                                                </span>
                                            @else
                                                <span style="font-style: italic; opacity: 0.65;">
                                                    {{ $this->compositionViewData['examiner_weight_label'] ?? __('academic.final_theses.stage_rules.compositions_page.unfilled') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $this->compositionViewData['examiner_contribution_label'] ?? '-' }}
                                        </td>
                                    </tr>

                                    @if (! $this->isEditing)
                                        @foreach ($this->compositionViewData['examiner_portions'] ?? [] as $portion)
                                            <tr class="fi-ta-row">
                                                <td style="padding-left: 2.25rem; opacity: 0.85;">
                                                    {{ $portion['label'] }}
                                                </td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                    {{ $portion['portion_formatted'] }}
                                                </td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                    {{ $portion['contribution_formatted'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                                <tfoot>
                                    <tr class="siakad-ta-footer-row">
                                        <td style="font-weight: 700;">
                                            {{ __('academic.final_theses.stage_rules.compositions_page.total_evaluator_weight') }}
                                        </td>
                                        <td style="text-align: center;">
                                            <x-filament::badge
                                                :color="! empty($this->compositionViewData['total_weight_exceeds']) ? 'danger' : (! empty($this->compositionViewData['total_weight_is_valid']) ? 'success' : (! empty($this->compositionViewData['total_weight_is_filled']) ? 'warning' : 'gray'))"
                                                size="sm"
                                            >
                                                {{ $this->compositionViewData['total_weight_label'] ?? __('academic.final_theses.stage_rules.compositions_page.unfilled') }}
                                            </x-filament::badge>
                                        </td>
                                        <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $this->compositionViewData['total_contribution_formatted'] ?? '0,00%' }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                @error('totalRoleWeight')
                    <div style="margin-top: 0.75rem;">
                        <x-filament::callout color="danger" icon="heroicon-o-exclamation-circle" :description="$message" />
                    </div>
                @enderror
            </x-filament::section>

            <!-- Per-Role Komponen Penilaian Sections -->
            @if ($this->isEditing)
                @if ($this->useSupervisorRole || $this->useExaminerRole)
                    <div style="display: grid; gap: 1rem; min-width: 0; width: 100%;">
                        {{ $this->form }}

                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.35);">
                            @if ($this->useSupervisorRole)
                                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 600; font-size: 0.875rem;">
                                        {{ __('academic.final_theses.stage_rules.compositions_page.total_component_weight') }} ({{ __('academic.final_theses.stage_rules.compositions_page.supervisor_label') }}):
                                    </span>
                                    <x-filament::badge :color="$this->liveSupervisorComponentTotalBadgeColor">
                                        {{ $this->liveSupervisorComponentTotalLabel }}
                                    </x-filament::badge>
                                </div>
                            @endif

                            @if ($this->useExaminerRole)
                                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 600; font-size: 0.875rem;">
                                        {{ __('academic.final_theses.stage_rules.compositions_page.total_component_weight') }} ({{ __('academic.final_theses.stage_rules.compositions_page.examiner_label') }}):
                                    </span>
                                    <x-filament::badge :color="$this->liveExaminerComponentTotalBadgeColor">
                                        {{ $this->liveExaminerComponentTotalLabel }}
                                    </x-filament::badge>
                                </div>
                            @endif
                        </div>

                        @error('supervisor_components')
                            <x-filament::callout color="danger" icon="heroicon-o-exclamation-circle" :description="$message" />
                        @enderror
                        @error('examiner_components')
                            <x-filament::callout color="danger" icon="heroicon-o-exclamation-circle" :description="$message" />
                        @enderror
                    </div>
                @endif
            @else
                @if (! empty($this->compositionViewData['use_supervisor_role']))
                    <x-filament::section
                        :heading="__('academic.final_theses.stage_rules.compositions_page.sections.supervisor_components')"
                        :description="__('academic.final_theses.stage_rules.compositions_page.helpers.supervisor_components')"
                        style="min-width: 0; width: 100%; max-width: 100%;"
                    >
                        <div class="fi-ta-ctn">
                            <div class="fi-ta-main">
                                <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                    <table class="fi-ta-table siakad-ta-table" style="min-width: 34rem; width: 100%;">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.columns.no') }}
                                                </th>
                                                <th class="fi-ta-header-cell">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.columns.component_name') }}
                                                </th>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 12rem;">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.columns.component_weight') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($this->compositionViewData['supervisor_components'] ?? [] as $comp)
                                                <tr class="fi-ta-row">
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $comp['no'] }}</td>
                                                    <td style="font-weight: 500;">{{ $comp['name'] }}</td>
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">{{ $comp['weight_formatted'] }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" style="padding: 1.25rem; text-align: center; opacity: 0.72;">
                                                        {{ __('academic.final_theses.stage_rules.compositions_page.empty_components') }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        <tfoot>
                                            <tr class="siakad-ta-footer-row">
                                                <td colspan="2" style="text-align: right; font-weight: 700;">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.total_component_weight') }}
                                                </td>
                                                <td style="text-align: center;">
                                                    <x-filament::badge :color="! empty($this->compositionViewData['supervisor_components']) && ! empty($this->compositionViewData['supervisor_components_valid']) ? 'success' : 'gray'" size="sm">
                                                        {{ $this->compositionViewData['supervisor_components_sum_formatted'] ?? __('academic.final_theses.stage_rules.compositions_page.unfilled') }}
                                                    </x-filament::badge>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </x-filament::section>
                @endif

                @if (! empty($this->compositionViewData['use_examiner_role']))
                    <x-filament::section
                        :heading="__('academic.final_theses.stage_rules.compositions_page.sections.examiner_components')"
                        :description="__('academic.final_theses.stage_rules.compositions_page.helpers.examiner_components')"
                        style="min-width: 0; width: 100%; max-width: 100%;"
                    >
                        <div class="fi-ta-ctn">
                            <div class="fi-ta-main">
                                <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                    <table class="fi-ta-table siakad-ta-table" style="min-width: 34rem; width: 100%;">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.columns.no') }}
                                                </th>
                                                <th class="fi-ta-header-cell">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.columns.component_name') }}
                                                </th>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 12rem;">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.columns.component_weight') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($this->compositionViewData['examiner_components'] ?? [] as $comp)
                                                <tr class="fi-ta-row">
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $comp['no'] }}</td>
                                                    <td style="font-weight: 500;">{{ $comp['name'] }}</td>
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">{{ $comp['weight_formatted'] }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" style="padding: 1.25rem; text-align: center; opacity: 0.72;">
                                                        {{ __('academic.final_theses.stage_rules.compositions_page.empty_components') }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        <tfoot>
                                            <tr class="siakad-ta-footer-row">
                                                <td colspan="2" style="text-align: right; font-weight: 700;">
                                                    {{ __('academic.final_theses.stage_rules.compositions_page.total_component_weight') }}
                                                </td>
                                                <td style="text-align: center;">
                                                    <x-filament::badge :color="! empty($this->compositionViewData['examiner_components']) && ! empty($this->compositionViewData['examiner_components_valid']) ? 'success' : 'gray'" size="sm">
                                                        {{ $this->compositionViewData['examiner_components_sum_formatted'] ?? __('academic.final_theses.stage_rules.compositions_page.unfilled') }}
                                                    </x-filament::badge>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </x-filament::section>
                @endif
            @endif
        @endif

        <!-- Bottom Native Filament 5 Info Callout -->
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="__('academic.final_theses.stage_rules.compositions_page.info_notice')"
        />
    </div>
</x-filament-panels::page>
