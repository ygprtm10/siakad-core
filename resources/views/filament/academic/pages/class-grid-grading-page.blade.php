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
                    <select
                        id="grading-class-select"
                        wire:model.live="selectedClassId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.55rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        @foreach ($this->classOptions as $option)
                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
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
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                <th style="padding: 0.65rem 0.5rem;">{{ __('admission.applicants.fields.nim') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('admission.applicants.fields.full_name') }}</th>
                                <th style="padding: 0.65rem 0.5rem; width: 6.5rem;">{{ __('academic.grades.components.attendance') }}</th>
                                <th style="padding: 0.65rem 0.5rem; width: 6.5rem;">{{ __('academic.grades.components.assignment') }}</th>
                                <th style="padding: 0.65rem 0.5rem; width: 6.5rem;">{{ __('academic.grades.components.midterm') }}</th>
                                <th style="padding: 0.65rem 0.5rem; width: 6.5rem;">{{ __('academic.grades.components.final') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.grades.fields.numeric_score') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.grades.fields.grade_letter') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.grades.fields.grade_point') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.grades.fields.is_locked') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->gridRows as $row)
                                <tr wire:key="grade-row-{{ $row['item_id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <td style="padding: 0.6rem 0.5rem; font-family: monospace; font-weight: 600;">{{ $row['nim'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem; font-weight: 600;">{{ $row['student_name'] }}</td>
                                    <td style="padding: 0.5rem;">
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.attendance_score"
                                            @disabled($row['is_locked'])
                                            style="width: 5.5rem; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.35rem 0.5rem; font-size: 0.85rem; background: transparent;"
                                        >
                                    </td>
                                    <td style="padding: 0.5rem;">
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.assignment_score"
                                            @disabled($row['is_locked'])
                                            style="width: 5.5rem; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.35rem 0.5rem; font-size: 0.85rem; background: transparent;"
                                        >
                                    </td>
                                    <td style="padding: 0.5rem;">
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.midterm_score"
                                            @disabled($row['is_locked'])
                                            style="width: 5.5rem; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.35rem 0.5rem; font-size: 0.85rem; background: transparent;"
                                        >
                                    </td>
                                    <td style="padding: 0.5rem;">
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.final_score"
                                            @disabled($row['is_locked'])
                                            style="width: 5.5rem; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.35rem 0.5rem; font-size: 0.85rem; background: transparent;"
                                        >
                                    </td>
                                    <td style="padding: 0.6rem 0.5rem; font-weight: 700;">{{ $row['preview_numeric'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem;">
                                        <x-filament::badge :color="$row['preview_letter'] === '-' ? 'gray' : ($row['preview_passing'] ? 'success' : 'danger')">
                                            {{ $row['preview_letter'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="padding: 0.6rem 0.5rem;">{{ $row['preview_point'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem;">
                                        <x-filament::badge :color="$row['is_locked'] ? 'warning' : 'gray'" size="sm">
                                            {{ $row['is_locked'] ? __('academic.lecturer_portal.grading.status_finalized') : __('academic.lecturer_portal.grading.status_draft') }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>

