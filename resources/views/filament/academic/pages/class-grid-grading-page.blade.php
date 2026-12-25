<!-- Spreadsheet-Style Class Grid Grading Custom Page on /academic -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Class selector & effective grade weights summary -->
        <x-filament::section
            :heading="__('academic.lecturer_portal.grading.select_class_heading')"
            :description="__('academic.lecturer_portal.grading.select_class_desc')"
            icon="heroicon-o-academic-cap"
            icon-color="primary"
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem; align-items: end;">
                <div>
                    <label for="grading-class-select" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.course_classes.label') }}
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select
                            id="grading-class-select"
                            wire:model.live="selectedClassId"
                        >
                            @foreach ($this->classOptions as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if ($this->selectedClass)
                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                        <x-filament::badge color="info">
                            {{ __('academic.grades.components.attendance') }}: {{ $this->effectiveWeights['attendance'] }}%
                        </x-filament::badge>
                        <x-filament::badge color="info">
                            {{ __('academic.grades.components.assignment') }}: {{ $this->effectiveWeights['assignment'] }}%
                        </x-filament::badge>
                        <x-filament::badge color="info">
                            {{ __('academic.grades.components.midterm') }}: {{ $this->effectiveWeights['midterm'] }}%
                        </x-filament::badge>
                        <x-filament::badge color="info">
                            {{ __('academic.grades.components.final') }}: {{ $this->effectiveWeights['final'] }}%
                        </x-filament::badge>
                    </div>
                @endif
            </div>
        </x-filament::section>

        <!-- Spreadsheet-style editable student grade table -->
        <x-filament::section
            :heading="__('academic.lecturer_portal.grading.grid_heading')"
            icon="heroicon-o-table-cells"
        >
            <x-slot name="afterHeader">
                @if ($this->gridRows !== [])
                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        <x-filament::button
                            wire:click="saveDraftGrades"
                            color="primary"
                            size="sm"
                            icon="heroicon-o-check"
                        >
                            {{ __('academic.lecturer_portal.grading.save_draft') }}
                        </x-filament::button>
                        <x-filament::button
                            wire:click="finalizeGrades"
                            color="warning"
                            size="sm"
                            icon="heroicon-o-lock-closed"
                        >
                            {{ __('academic.actions.finalize_grades') }}
                        </x-filament::button>
                    </div>
                @endif
            </x-slot>

            @if ($this->gridRows === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.lecturer_portal.grading.empty_students') }}
                </p>
            @else
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell">{{ __('admission.applicants.fields.nim') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('admission.applicants.fields.full_name') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 6.5rem;">{{ __('academic.grades.components.attendance') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 6.5rem;">{{ __('academic.grades.components.assignment') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 6.5rem;">{{ __('academic.grades.components.midterm') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 6.5rem;">{{ __('academic.grades.components.final') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center">{{ __('academic.grades.fields.numeric_score') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center">{{ __('academic.grades.fields.grade_letter') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center">{{ __('academic.grades.fields.grade_point') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center">{{ __('academic.grades.fields.is_locked') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->gridRows as $row)
                                        <tr class="fi-ta-row" wire:key="grade-row-{{ $row['item_id'] }}">
                                            <td style="font-family: monospace; font-weight: 600;">{{ $row['nim'] }}</td>
                                            <td style="font-weight: 600;">{{ $row['student_name'] }}</td>
                                            <td>
                                                <x-filament::input.wrapper style="width: 5.5rem; margin: 0 auto;">
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.attendance_score"
                                                        :disabled="$row['is_locked']"
                                                        style="text-align: center;"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td>
                                                <x-filament::input.wrapper style="width: 5.5rem; margin: 0 auto;">
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.assignment_score"
                                                        :disabled="$row['is_locked']"
                                                        style="text-align: center;"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td>
                                                <x-filament::input.wrapper style="width: 5.5rem; margin: 0 auto;">
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.midterm_score"
                                                        :disabled="$row['is_locked']"
                                                        style="text-align: center;"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td>
                                                <x-filament::input.wrapper style="width: 5.5rem; margin: 0 auto;">
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.final_score"
                                                        :disabled="$row['is_locked']"
                                                        style="text-align: center;"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['preview_numeric'] }}</td>
                                            <td style="text-align: center;">
                                                <x-filament::badge :color="$row['preview_letter'] === '-' ? 'gray' : ($row['preview_passing'] ? 'success' : 'danger')">
                                                    {{ $row['preview_letter'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['preview_point'] }}</td>
                                            <td style="text-align: center;">
                                                <x-filament::badge :color="$row['is_locked'] ? 'warning' : 'gray'" size="sm">
                                                    {{ $row['is_locked'] ? __('academic.lecturer_portal.grading.status_finalized') : __('academic.lecturer_portal.grading.status_draft') }}
                                                </x-filament::badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
