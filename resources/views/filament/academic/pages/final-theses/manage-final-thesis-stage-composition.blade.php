<!-- Logic-free Komposisi Nilai child page under Nilai per Tahap (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::callout color="info" icon="heroicon-o-information-circle">
            <x-slot name="description">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.25rem; font-size: 0.875rem;">
                    <li>{{ __('academic.final_theses.composition.notices.guide_1') }}</li>
                    <li>{{ __('academic.final_theses.composition.notices.guide_2') }}</li>
                    <li>{{ __('academic.final_theses.composition.notices.guide_3') }}</li>
                    <li>{{ __('academic.final_theses.composition.notices.guide_4', ['weight' => $this->compositionViewData['active_tab']['weight_label'] ?? '100,00%']) }}</li>
                </ul>
            </x-slot>
        </x-filament::callout>

        @if (! empty($this->compositionViewData['tabs']))
            <div style="min-width: 0; width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->compositionViewData['tabs'] as $tab)
                        <x-filament::tabs.item
                            :active="$tab['key'] === ($this->compositionViewData['stage_key'] ?? '')"
                            wire:click="selectStageTab('{{ $tab['key'] }}')"
                            :badge="__('academic.final_theses.exam_requirements.stage_weight_badge', ['weight' => $tab['weight_label']])"
                            badge-color="info"
                        >
                            {{ $tab['label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>
        @endif

        <!-- Section 1: Komposisi & Bobot Penilai -->
        <x-filament::section :heading="__('academic.final_theses.composition.sections.evaluators')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 44rem; width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="min-width: 18rem;">
                                        {{ __('academic.final_theses.composition.columns.evaluator_and_lecturer') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 11rem;">
                                        {{ __('academic.final_theses.composition.columns.role_weight') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 11rem;">
                                        {{ __('academic.final_theses.composition.columns.lecturer_portion') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 12rem;">
                                        {{ __('academic.final_theses.composition.columns.stage_contribution') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Pembimbing role row -->
                                <tr class="fi-ta-row">
                                    <td style="font-weight: 700;">
                                        {{ __('academic.final_theses.advisors_heading') }}
                                    </td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                        @if ($this->isEditing)
                                            <x-filament::input.wrapper suffix="%" :valid="! $errors->has('supervisorRoleWeight')">
                                                <x-filament::input
                                                    type="number"
                                                    min="0"
                                                    max="100"
                                                    step="0.01"
                                                    wire:model.live.debounce.300ms="supervisorRoleWeight"
                                                    :aria-label="__('academic.final_theses.composition.columns.role_weight') . ' ' . __('academic.final_theses.advisors_heading')"
                                                    style="text-align: right; font-variant-numeric: tabular-nums;"
                                                />
                                            </x-filament::input.wrapper>
                                            @error('supervisorRoleWeight')
                                                <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left;">{{ $message }}</p>
                                            @enderror
                                        @else
                                            <span style="font-weight: 700;">{{ $this->compositionViewData['supervisor_role_weight_formatted'] ?? '0,00%' }}</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">-</td>
                                    <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ $this->compositionViewData['supervisor_role_weight_formatted'] ?? '0,00%' }}
                                    </td>
                                </tr>

                                @foreach ($this->compositionViewData['supervisor_rows'] ?? [] as $row)
                                    <tr class="fi-ta-row" wire:key="comp-sup-{{ $row['employee_id'] }}">
                                        <td style="padding-left: 1.75rem; white-space: normal;">
                                            <div style="font-weight: 500;">{{ $row['name'] }}</div>
                                            <div style="font-size: 0.75rem; opacity: 0.72;">{{ $row['role_label'] }}</div>
                                        </td>
                                        <td style="text-align: center;">-</td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                            @if ($this->isEditing)
                                                <x-filament::input.wrapper suffix="%" :valid="! $errors->has('supervisorPortions.' . $row['employee_id']) && ! $errors->has('supervisorPortions')">
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.300ms="supervisorPortions.{{ $row['employee_id'] }}"
                                                        :aria-label="$row['name']"
                                                        style="text-align: right; font-variant-numeric: tabular-nums;"
                                                    />
                                                </x-filament::input.wrapper>
                                            @else
                                                <span>{{ $row['portion_formatted'] }}</span>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                            {{ $row['stage_contribution_formatted'] }}
                                        </td>
                                    </tr>
                                @endforeach

                                @if (! empty($this->compositionViewData['has_supervisors']))
                                    <tr class="fi-ta-row">
                                        <td colspan="2" style="padding-left: 1.75rem; font-weight: 600;">
                                            {{ __('academic.final_theses.composition.total_supervisor_portion') }}
                                        </td>
                                        <td style="text-align: center;">
                                            <x-filament::badge :color="! empty($this->compositionViewData['supervisor_portion_valid']) ? 'success' : 'danger'">
                                                {{ $this->compositionViewData['supervisor_portion_sum_formatted'] ?? '0,00%' }}
                                            </x-filament::badge>
                                            @error('supervisorPortions')
                                                <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600);">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td></td>
                                    </tr>
                                @endif

                                <!-- Penguji role row (when examiners exist) -->
                                @if (! empty($this->compositionViewData['has_examiners']))
                                    <tr class="fi-ta-row">
                                        <td style="font-weight: 700;">
                                            {{ __('academic.final_theses.examiners_heading') }}
                                        </td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                            @if ($this->isEditing)
                                                <x-filament::input.wrapper suffix="%" :valid="! $errors->has('examinerRoleWeight')">
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.300ms="examinerRoleWeight"
                                                        :aria-label="__('academic.final_theses.composition.columns.role_weight') . ' ' . __('academic.final_theses.examiners_heading')"
                                                        style="text-align: right; font-variant-numeric: tabular-nums;"
                                                    />
                                                </x-filament::input.wrapper>
                                                @error('examinerRoleWeight')
                                                    <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left;">{{ $message }}</p>
                                                @enderror
                                            @else
                                                <span style="font-weight: 700;">{{ $this->compositionViewData['examiner_role_weight_formatted'] ?? '0,00%' }}</span>
                                            @endif
                                        </td>
                                        <td style="text-align: center;">-</td>
                                        <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->compositionViewData['examiner_role_weight_formatted'] ?? '0,00%' }}
                                        </td>
                                    </tr>

                                    @foreach ($this->compositionViewData['examiner_rows'] ?? [] as $row)
                                        <tr class="fi-ta-row" wire:key="comp-exm-{{ $row['employee_id'] }}">
                                            <td style="padding-left: 1.75rem; white-space: normal;">
                                                <div style="font-weight: 500;">{{ $row['name'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.72;">{{ $row['role_label'] }}</div>
                                            </td>
                                            <td style="text-align: center;">-</td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                @if ($this->isEditing)
                                                    <x-filament::input.wrapper suffix="%" :valid="! $errors->has('examinerPortions.' . $row['employee_id']) && ! $errors->has('examinerPortions')">
                                                        <x-filament::input
                                                            type="number"
                                                            min="0"
                                                            max="100"
                                                            step="0.01"
                                                            wire:model.live.debounce.300ms="examinerPortions.{{ $row['employee_id'] }}"
                                                            :aria-label="$row['name']"
                                                            style="text-align: right; font-variant-numeric: tabular-nums;"
                                                        />
                                                    </x-filament::input.wrapper>
                                                @else
                                                    <span>{{ $row['portion_formatted'] }}</span>
                                                @endif
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                {{ $row['stage_contribution_formatted'] }}
                                            </td>
                                        </tr>
                                    @endforeach

                                    <tr class="fi-ta-row">
                                        <td colspan="2" style="padding-left: 1.75rem; font-weight: 600;">
                                            {{ __('academic.final_theses.composition.total_examiner_portion') }}
                                        </td>
                                        <td style="text-align: center;">
                                            <x-filament::badge :color="! empty($this->compositionViewData['examiner_portion_valid']) ? 'success' : 'danger'">
                                                {{ $this->compositionViewData['examiner_portion_sum_formatted'] ?? '0,00%' }}
                                            </x-filament::badge>
                                            @error('examinerPortions')
                                                <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600);">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td></td>
                                    </tr>
                                @endif
                            </tbody>
                            <tfoot>
                                <tr class="siakad-ta-footer-row">
                                    <td style="font-weight: 700;">
                                        {{ __('academic.final_theses.composition.total_evaluator_weight') }}
                                    </td>
                                    <td style="text-align: center;">
                                        <x-filament::badge :color="! empty($this->compositionViewData['total_role_weight_valid']) ? 'success' : 'warning'">
                                            {{ $this->compositionViewData['total_role_weight_formatted'] ?? '0,00%' }}
                                        </x-filament::badge>
                                    </td>
                                    <td></td>
                                    <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ $this->compositionViewData['total_role_weight_formatted'] ?? '0,00%' }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Section 2: Komposisi & Bobot Komponen Penilaian -->
        @if ($this->isEditing)
            <div style="display: grid; gap: 1rem; min-width: 0; width: 100%;">
                {{ $this->form }}

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.35);">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 600; font-size: 0.875rem;">
                            {{ __('academic.final_theses.composition.total_component_weight') }} ({{ __('academic.final_theses.advisors_heading') }}):
                        </span>
                        <x-filament::badge :color="$this->liveSupervisorComponentTotalValid ? 'success' : 'warning'">
                            {{ $this->liveSupervisorComponentTotalLabel }}
                        </x-filament::badge>
                    </div>

                    @if (! empty($this->compositionViewData['has_examiners']))
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span style="font-weight: 600; font-size: 0.875rem;">
                                {{ __('academic.final_theses.composition.total_component_weight') }} ({{ __('academic.final_theses.examiners_heading') }}):
                            </span>
                            <x-filament::badge :color="$this->liveExaminerComponentTotalValid ? 'success' : 'warning'">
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
        @else
            <x-filament::section
                :heading="__('academic.final_theses.composition.sections.supervisor_components')"
                :description="__('academic.final_theses.composition.helpers.supervisor_components')"
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 34rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                            {{ __('academic.final_theses.composition.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell">
                                            {{ __('academic.final_theses.composition.columns.supervisor_component') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 11rem;">
                                            {{ __('academic.final_theses.composition.columns.component_weight') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($this->compositionViewData['supervisor_components'] ?? [] as $comp)
                                        <tr class="fi-ta-row">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $comp['no'] }}</td>
                                            <td style="font-weight: 500;">{{ $comp['name'] }}</td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $comp['weight_formatted'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" style="padding: 1.25rem; text-align: center; opacity: 0.72;">
                                                {{ __('academic.final_theses.composition.empty_data') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="siakad-ta-footer-row">
                                        <td colspan="2" style="text-align: right; font-weight: 700;">
                                            {{ __('academic.final_theses.composition.total_component_weight') }}
                                        </td>
                                        <td style="text-align: center;">
                                            <x-filament::badge :color="! empty($this->compositionViewData['supervisor_components']) && ! empty($this->compositionViewData['supervisor_components_valid']) ? 'success' : 'gray'">
                                                {{ $this->compositionViewData['supervisor_components_sum_formatted'] ?? __('academic.final_theses.composition.unfilled') }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            @if (! empty($this->compositionViewData['has_examiners']))
                <x-filament::section
                    :heading="__('academic.final_theses.composition.sections.examiner_components')"
                    :description="__('academic.final_theses.composition.helpers.examiner_components')"
                    style="min-width: 0; width: 100%; max-width: 100%;"
                >
                    <div class="fi-ta-ctn">
                        <div class="fi-ta-main">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table siakad-ta-table" style="min-width: 34rem; width: 100%;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                                {{ __('academic.final_theses.composition.columns.no') }}
                                            </th>
                                            <th class="fi-ta-header-cell">
                                                {{ __('academic.final_theses.composition.columns.examiner_component') }}
                                            </th>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 11rem;">
                                                {{ __('academic.final_theses.composition.columns.component_weight') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($this->compositionViewData['examiner_components'] ?? [] as $comp)
                                            <tr class="fi-ta-row">
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $comp['no'] }}</td>
                                                <td style="font-weight: 500;">{{ $comp['name'] }}</td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $comp['weight_formatted'] }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" style="padding: 1.25rem; text-align: center; opacity: 0.72;">
                                                    {{ __('academic.final_theses.composition.empty_data') }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot>
                                        <tr class="siakad-ta-footer-row">
                                            <td colspan="2" style="text-align: right; font-weight: 700;">
                                                {{ __('academic.final_theses.composition.total_component_weight') }}
                                            </td>
                                            <td style="text-align: center;">
                                                <x-filament::badge :color="! empty($this->compositionViewData['examiner_components']) && ! empty($this->compositionViewData['examiner_components_valid']) ? 'success' : 'gray'">
                                                    {{ $this->compositionViewData['examiner_components_sum_formatted'] ?? __('academic.final_theses.composition.unfilled') }}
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
    </div>
</x-filament-panels::page>
