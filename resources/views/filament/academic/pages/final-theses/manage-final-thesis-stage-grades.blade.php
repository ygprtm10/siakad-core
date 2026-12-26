<<<<<<< HEAD
<!-- Logic-free Nilai per Tahap sub-navigation page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::callout color="info" icon="heroicon-o-information-circle">
            <x-slot name="description">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.25rem; font-size: 0.875rem;">
                    <li>{{ __('academic.final_theses.stage_grades.notices.guide_1') }}</li>
                    <li>{{ __('academic.final_theses.stage_grades.notices.guide_2') }}</li>
                    <li>{{ __('academic.final_theses.stage_grades.notices.guide_3') }}</li>
                    <li>{{ __('academic.final_theses.stage_grades.notices.guide_4') }}</li>
                </ul>
            </x-slot>
        </x-filament::callout>

        @if (! empty($this->stageViewData['is_fallback_scheme']))
            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-triangle"
                :description="__('academic.final_theses.stage_grades.notices.fallback_scheme')"
            />
        @endif

        @if (! empty($this->stageViewData['tabs']))
            <div style="min-width: 0; width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->stageViewData['tabs'] as $tab)
                        <x-filament::tabs.item
                            :active="$tab['key'] === ($this->stageViewData['stage_key'] ?? '')"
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

        <!-- Dosen Pembimbing Score Matrix -->
        <x-filament::section :heading="__('academic.final_theses.stage_grades.sections.supervisors')" style="min-width: 0; width: 100%; max-width: 100%;">
            @if (! empty($this->stageViewData['supervisor_matrix']['has_lecturers']))
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 40rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.component') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.percentage') }}
                                        </th>
                                        @foreach ($this->stageViewData['supervisor_matrix']['lecturers'] as $lecturer)
                                            <th class="fi-ta-header-cell fi-align-center" style="min-width: 11rem;">
                                                <div style="font-weight: 600;">{{ $lecturer['role_label'] }}</div>
                                                <div style="font-size: 0.75rem; font-weight: 400; opacity: 0.78; white-space: normal;">
                                                    {{ $lecturer['name'] }}
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->stageViewData['supervisor_matrix']['rows'] as $row)
                                        <tr class="fi-ta-row" wire:key="sup-row-{{ $row['component_key'] }}">
                                            <td style="font-weight: 500; white-space: normal;">
                                                {{ $row['label'] }}
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                {{ $row['weight_formatted'] }}
                                            </td>
                                            @foreach ($this->stageViewData['supervisor_matrix']['lecturers'] as $lecturer)
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                    @if ($this->isEditing)
                                                        <x-filament::input.wrapper :valid="! $errors->has('supervisorInputs.' . $lecturer['employee_id'] . '.' . $row['component_key'])">
                                                            <x-filament::input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="0.01"
                                                                placeholder="0.00"
                                                                wire:model.defer="supervisorInputs.{{ $lecturer['employee_id'] }}.{{ $row['component_key'] }}"
                                                                :aria-label="$lecturer['name'] . ' - ' . $row['label']"
                                                                style="text-align: right; font-variant-numeric: tabular-nums;"
                                                            />
                                                        </x-filament::input.wrapper>
                                                        @error('supervisorInputs.' . $lecturer['employee_id'] . '.' . $row['component_key'])
                                                            <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left;">{{ $message }}</p>
                                                        @enderror
                                                    @else
                                                        <span>{{ $row['scores_formatted'][$lecturer['employee_id']] ?? __('academic.final_theses.stage_grades.not_graded') }}</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if (! empty($this->stageViewData['supervisor_matrix']['has_components']))
                                    <tfoot>
                                        <tr class="siakad-ta-footer-row">
                                            <td colspan="2" style="text-align: right; font-weight: 600;">
                                                {{ __('academic.final_theses.stage_grades.total_lecturer_score') }}
                                            </td>
                                            @foreach ($this->stageViewData['supervisor_matrix']['lecturers'] as $lecturer)
                                                <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                    {{ $this->stageViewData['supervisor_matrix']['lecturer_totals_formatted'][$lecturer['employee_id']] ?? '-' }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <x-filament::callout
                    color="warning"
                    icon="heroicon-o-exclamation-triangle"
                    :description="__('academic.final_theses.stage_grades.empty_supervisors')"
                />
            @endif
        </x-filament::section>

        <!-- Dosen Penguji Score Matrix -->
        <x-filament::section
            :heading="__('academic.final_theses.stage_grades.sections.examiners')"
            :description="$this->stageViewData['latest_exam_summary'] ?? null"
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            @if (! empty($this->stageViewData['has_exam']) && ! empty($this->stageViewData['examiner_matrix']['has_lecturers']))
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 40rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.component') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.percentage') }}
                                        </th>
                                        @foreach ($this->stageViewData['examiner_matrix']['lecturers'] as $lecturer)
                                            <th class="fi-ta-header-cell fi-align-center" style="min-width: 11rem;">
                                                <div style="font-weight: 600;">{{ $lecturer['role_label'] }}</div>
                                                <div style="font-size: 0.75rem; font-weight: 400; opacity: 0.78; white-space: normal;">
                                                    {{ $lecturer['name'] }}
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->stageViewData['examiner_matrix']['rows'] as $row)
                                        <tr class="fi-ta-row" wire:key="exm-row-{{ $row['component_key'] }}">
                                            <td style="font-weight: 500; white-space: normal;">
                                                {{ $row['label'] }}
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                {{ $row['weight_formatted'] }}
                                            </td>
                                            @foreach ($this->stageViewData['examiner_matrix']['lecturers'] as $lecturer)
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                    @if ($this->isEditing)
                                                        <x-filament::input.wrapper :valid="! $errors->has('examinerInputs.' . $lecturer['employee_id'] . '.' . $row['component_key'])">
                                                            <x-filament::input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="0.01"
                                                                placeholder="0.00"
                                                                wire:model.defer="examinerInputs.{{ $lecturer['employee_id'] }}.{{ $row['component_key'] }}"
                                                                :aria-label="$lecturer['name'] . ' - ' . $row['label']"
                                                                style="text-align: right; font-variant-numeric: tabular-nums;"
                                                            />
                                                        </x-filament::input.wrapper>
                                                        @error('examinerInputs.' . $lecturer['employee_id'] . '.' . $row['component_key'])
                                                            <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left;">{{ $message }}</p>
                                                        @enderror
                                                    @else
                                                        <span>{{ $row['scores_formatted'][$lecturer['employee_id']] ?? __('academic.final_theses.stage_grades.not_graded') }}</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if (! empty($this->stageViewData['examiner_matrix']['has_components']))
                                    <tfoot>
                                        <tr class="siakad-ta-footer-row">
                                            <td colspan="2" style="text-align: right; font-weight: 600;">
                                                {{ __('academic.final_theses.stage_grades.total_lecturer_score') }}
                                            </td>
                                            @foreach ($this->stageViewData['examiner_matrix']['lecturers'] as $lecturer)
                                                <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                    {{ $this->stageViewData['examiner_matrix']['lecturer_totals_formatted'][$lecturer['employee_id']] ?? '-' }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            @elseif (! empty($this->stageViewData['has_exam']))
                <x-filament::callout
                    color="warning"
                    icon="heroicon-o-exclamation-triangle"
                    :description="__('academic.final_theses.stage_grades.empty_examiners_on_exam')"
                />
            @else
                <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle">
                    <x-slot name="description">
                        <span>{{ __('academic.final_theses.stage_grades.no_exam_prefix') }}</span>
                        <a
                            href="{{ $this->stageViewData['exam_requirements_url'] ?? '#' }}"
                            class="fi-link"
                            style="font-weight: 600; text-decoration: underline;"
                        >
                            {{ __('academic.final_theses.stage_grades.click_here') }}
                        </a>
                        <span>{{ __('academic.final_theses.stage_grades.no_exam_suffix') }}</span>
                    </x-slot>
                </x-filament::callout>
            @endif
        </x-filament::section>

        <!-- Nilai Tahap Breakdown Table -->
        <x-filament::section :heading="__('academic.final_theses.stage_grades.sections.stage_score')" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="afterHeader">
                <x-filament::button
                    type="button"
                    size="sm"
                    color="info"
                    outlined
                    icon="heroicon-o-calculator"
                    wire:click="mountAction('viewCalculationDetails')"
                >
                    {{ __('academic.final_theses.stage_grades.actions.calculation_details') }}
                </x-filament::button>
            </x-slot>

            <div style="display: grid; gap: 0.75rem; min-width: 0;">
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 46rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.role_and_lecturer') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 9rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.score') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.lecturer_portion') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 9rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.role_score') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.role_weight') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 8.5rem;">
                                            {{ __('academic.final_theses.stage_grades.columns.contribution') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Pembimbing group -->
                                    <tr class="fi-ta-row">
                                        <td colspan="3" style="font-weight: 700;">
                                            {{ __('academic.final_theses.advisors_heading') }}
                                        </td>
                                        <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['supervisor_matrix']['role_score_formatted'] ?? '0,00' }}
                                        </td>
                                        <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['supervisor_matrix']['role_weight_formatted'] ?? '0,00%' }}
                                        </td>
                                        <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['supervisor_matrix']['contribution_formatted'] ?? '0,00' }}
                                        </td>
                                    </tr>
                                    @forelse ($this->stageViewData['supervisor_matrix']['breakdown_rows'] ?? [] as $row)
                                        <tr class="fi-ta-row">
                                            <td style="padding-left: 1.75rem; white-space: normal;">
                                                <div style="font-weight: 500;">{{ $row['name'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.72;">{{ $row['role_label'] }}</div>
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                                                    <span style="font-weight: 600;">{{ $row['total_score_formatted'] }}</span>
                                                    <x-filament::badge :color="$row['completeness_color']" size="sm">
                                                        {{ $row['completeness_label'] }}
                                                    </x-filament::badge>
                                                </div>
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                {{ $row['portion_formatted'] }}
                                            </td>
                                            <td colspan="3"></td>
                                        </tr>
                                    @empty
                                        <tr class="fi-ta-row">
                                            <td colspan="6" style="padding-left: 1.75rem; font-style: italic; opacity: 0.7;">
                                                {{ __('academic.final_theses.stage_grades.empty_supervisors') }}
                                            </td>
                                        </tr>
                                    @endforelse

                                    <!-- Penguji group -->
                                    <tr class="fi-ta-row">
                                        <td colspan="3" style="font-weight: 700;">
                                            {{ __('academic.final_theses.examiners_heading') }}
                                        </td>
                                        <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['examiner_matrix']['role_score_formatted'] ?? '0,00' }}
                                        </td>
                                        <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['examiner_matrix']['role_weight_formatted'] ?? '0,00%' }}
                                        </td>
                                        <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['examiner_matrix']['contribution_formatted'] ?? '0,00' }}
                                        </td>
                                    </tr>
                                    @forelse ($this->stageViewData['examiner_matrix']['breakdown_rows'] ?? [] as $row)
                                        <tr class="fi-ta-row">
                                            <td style="padding-left: 1.75rem; white-space: normal;">
                                                <div style="font-weight: 500;">{{ $row['name'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.72;">{{ $row['role_label'] }}</div>
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                                                    <span style="font-weight: 600;">{{ $row['total_score_formatted'] }}</span>
                                                    <x-filament::badge :color="$row['completeness_color']" size="sm">
                                                        {{ $row['completeness_label'] }}
                                                    </x-filament::badge>
                                                </div>
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                {{ $row['portion_formatted'] }}
                                            </td>
                                            <td colspan="3"></td>
                                        </tr>
                                    @empty
                                        <tr class="fi-ta-row">
                                            <td colspan="6" style="padding-left: 1.75rem; font-style: italic; opacity: 0.7;">
                                                {{ __('academic.final_theses.stage_grades.empty_examiners_short') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="siakad-ta-footer-row">
                                        <td colspan="5" style="text-align: right; font-weight: 700;">
                                            {{ __('academic.final_theses.stage_grades.stage_total_label') }}
                                        </td>
                                        <td style="text-align: center; font-weight: 800; font-size: 1rem; font-variant-numeric: tabular-nums;">
                                            {{ $this->stageViewData['stage_total_formatted'] ?? '0,00' }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <p style="margin: 0; font-size: 0.8125rem; opacity: 0.75;">
                    {{ __('academic.final_theses.stage_grades.formula_footnote') }}
                </p>
            </div>
        </x-filament::section>
    </div>
=======
<x-filament-panels::page>
    @include('filament.academic.components.final-thesis-summary-strip', ['summary' => $summary])
    <form wire:submit="save" class="grid gap-6">
        {{ $this->form }}
        @error('data.scores')
            <x-filament::callout color="danger" :description="$message" />
        @enderror
        <x-filament::section compact>
            <x-slot name="heading">{{ $labels['preview'] }}</x-slot>
            <strong>{{ $preview }}</strong>
            <p>{{ $labels['hint'] }}</p>
        </x-filament::section>
        @if ($this->canManage())
            <div>
                <x-filament::button type="submit" wire:loading.attr="disabled">
                    {{ $labels['save'] }}
                </x-filament::button>
            </div>
        @else
            <p>{{ $labels['locked'] }}</p>
        @endif
    </form>
>>>>>>> 329acf9e4b3e2ed6082ed955148d047d5fa174a1
</x-filament-panels::page>
