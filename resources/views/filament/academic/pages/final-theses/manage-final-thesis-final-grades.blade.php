<!-- Logic-free Nilai Akhir sub-navigation page (100% native Filament 5 components & neutral fi-ta-* tables) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :heading="__('academic.final_theses.final_grades.notices.info_heading')"
            :description="__('academic.final_theses.final_grades.notices.info_body')"
        />

        @if (! empty($this->finalGradesViewData['is_fallback_scheme']))
            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-triangle"
                :description="__('academic.final_theses.final_grades.notices.fallback_scheme')"
            />
        @endif

        <!-- Section 1: Nilai Komponen -->
        <x-filament::section
            :heading="__('academic.final_theses.final_grades.sections.component_grades')"
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 48rem; width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                        {{ __('academic.final_theses.final_grades.columns.exam_stage') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 16rem;">
                                        {{ __('academic.final_theses.final_grades.columns.evaluator') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 6.5rem;">
                                        {{ __('academic.final_theses.final_grades.columns.score') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                        {{ __('academic.final_theses.final_grades.columns.stage_average') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                        {{ __('academic.final_theses.final_grades.columns.stage_weight') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 9.5rem;">
                                        {{ __('academic.final_theses.final_grades.columns.weighted_score') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->finalGradesViewData['component_rows'] ?? [] as $row)
                                    <tr class="fi-ta-row" wire:key="fg-stage-{{ $row['stage_key'] }}">
                                        <td style="vertical-align: top; white-space: normal;">
                                            <div style="font-weight: 600;">{{ $row['stage_label'] }}</div>
                                            @if (empty($row['is_complete']))
                                                <div style="margin-top: 0.25rem; font-size: 0.75rem; font-weight: 600; color: var(--danger-600);">
                                                    {{ __('academic.final_theses.final_grades.stage_incomplete_warning') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="vertical-align: top; white-space: normal;">
                                            @if (! empty($row['composition_empty']))
                                                <span style="font-style: italic; opacity: 0.75;">
                                                    {{ __('academic.final_theses.final_grades.composition_empty') }}
                                                </span>
                                            @elseif (! empty($row['scorers']))
                                                <div style="display: grid; gap: 0.35rem;">
                                                    @foreach ($row['scorers'] as $scorer)
                                                        <div>
                                                            <div style="font-weight: 500;">{{ $scorer['name'] }}</div>
                                                            <div style="font-size: 0.75rem; opacity: 0.72;">{{ $scorer['role_label'] }}</div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span>-</span>
                                            @endif
                                        </td>
                                        <td style="text-align: center; vertical-align: top; font-variant-numeric: tabular-nums;">
                                            @if (! empty($row['scorers']))
                                                <div style="display: grid; gap: 0.75rem;">
                                                    @foreach ($row['scorers'] as $scorer)
                                                        <div style="font-weight: 600;">{{ $scorer['score_formatted'] }}</div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span>-</span>
                                            @endif
                                        </td>
                                        <td style="text-align: center; vertical-align: middle; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            {{ $row['rerata_formatted'] }}
                                        </td>
                                        <td style="text-align: center; vertical-align: middle; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            {{ $row['bobot_formatted'] }}
                                        </td>
                                        <td style="text-align: center; vertical-align: middle; font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $row['weighted_formatted'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="siakad-ta-footer-row">
                                    <td colspan="5" style="text-align: right; font-weight: 700;">
                                        {{ __('academic.final_theses.final_grades.total_final_score') }}
                                    </td>
                                    <td style="text-align: center; font-weight: 800; font-size: 1rem; font-variant-numeric: tabular-nums;">
                                        {{ $this->finalGradesViewData['total_final_score_formatted'] ?? '-' }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Section 2: Nilai Mata Kuliah -->
        <x-filament::section
            :heading="__('academic.final_theses.final_grades.sections.course_grades')"
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div style="display: grid; gap: 0.9rem; min-width: 0;">
                <div x-data="{ open: true }">
                    <x-filament::callout color="info" icon="heroicon-o-information-circle">
                        <x-slot name="heading">
                            <button
                                type="button"
                                x-on:click="open = ! open"
                                style="display: inline-flex; align-items: center; gap: 0.375rem; font-weight: 600; background: transparent; border: none; padding: 0; cursor: pointer; color: inherit;"
                            >
                                <span>{{ __('academic.final_theses.final_grades.notices.course_info_heading') }}</span>
                                <x-filament::icon
                                    icon="heroicon-m-chevron-down"
                                    class="h-4 w-4"
                                    x-bind:style="open ? 'transform: rotate(180deg); transition: transform 0.15s;' : 'transition: transform 0.15s;'"
                                />
                            </button>
                        </x-slot>
                        <x-slot name="description">
                            <ul x-show="open" style="margin: 0.25rem 0 0; padding-left: 1.25rem; display: grid; gap: 0.25rem; font-size: 0.875rem;">
                                <li>{{ __('academic.final_theses.final_grades.notices.course_info_line_1') }}</li>
                                <li>{{ __('academic.final_theses.final_grades.notices.course_info_line_2') }}</li>
                            </ul>
                        </x-slot>
                    </x-filament::callout>
                </div>

                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 56rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 3.25rem;">
                                            {{ __('academic.final_theses.final_grades.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 8.5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.period') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('academic.final_theses.final_grades.columns.course') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.score') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.grade') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 4.5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.passed') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.course_origin') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 4.5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.locked') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 4.5rem;">
                                            {{ __('academic.final_theses.final_grades.columns.deferred') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                            {{ __('academic.final_theses.final_grades.columns.notes') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($this->finalGradesViewData['course_rows'] ?? [] as $row)
                                        <tr class="fi-ta-row" wire:key="fg-course-{{ $row['enrollment_id'] }}">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                {{ $row['no'] }}
                                            </td>
                                            <td style="white-space: nowrap;">
                                                {{ $row['period_name'] }}
                                            </td>
                                            <td style="white-space: normal; font-weight: 500;">
                                                {{ $row['course_label'] }}
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                @if ($this->isEditing && ! empty($row['can_edit_score']))
                                                    <x-filament::input.wrapper :valid="! $errors->has('courseInputs.' . $row['enrollment_id'] . '.score')">
                                                        <x-filament::input
                                                            type="number"
                                                            min="0"
                                                            max="100"
                                                            step="0.01"
                                                            placeholder="0.00"
                                                            wire:model.defer="courseInputs.{{ $row['enrollment_id'] }}.score"
                                                            :aria-label="$row['course_label']"
                                                            style="text-align: right; font-variant-numeric: tabular-nums;"
                                                        />
                                                    </x-filament::input.wrapper>
                                                    @error('courseInputs.' . $row['enrollment_id'] . '.score')
                                                        <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left;">{{ $message }}</p>
                                                    @enderror
                                                @else
                                                    <span style="font-weight: 600;">{{ $row['score_formatted'] }}</span>
                                                @endif
                                            </td>
                                            <td style="text-align: center; font-weight: 700;">
                                                {{ $row['grade_letter'] }}
                                            </td>
                                            <td style="text-align: center;">
                                                @if (! empty($row['has_grade']))
                                                    @if (! empty($row['is_passed']))
                                                        <x-filament::icon
                                                            icon="heroicon-m-check-circle"
                                                            class="h-5 w-5"
                                                            style="color: var(--success-600); display: inline-block;"
                                                        />
                                                    @else
                                                        <x-filament::icon
                                                            icon="heroicon-m-x-circle"
                                                            class="h-5 w-5"
                                                            style="color: var(--danger-600); display: inline-block;"
                                                        />
                                                    @endif
                                                @else
                                                    <span>-</span>
                                                @endif
                                            </td>
                                            <td style="text-align: center;">
                                                <x-filament::badge color="gray" size="sm">
                                                    {{ $row['origin_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="text-align: center;">
                                                @if ($this->isEditing && ! empty($row['can_edit_lock']))
                                                    <x-filament::input.checkbox
                                                        wire:model.defer="courseInputs.{{ $row['enrollment_id'] }}.is_locked"
                                                        :aria-label="__('academic.final_theses.final_grades.columns.locked') . ' - ' . $row['course_label']"
                                                    />
                                                @elseif (! empty($row['is_locked']))
                                                    <x-filament::icon
                                                        icon="heroicon-m-check-circle"
                                                        class="h-5 w-5"
                                                        style="color: var(--success-600); display: inline-block;"
                                                    />
                                                @else
                                                    <x-filament::icon
                                                        icon="heroicon-m-x-circle"
                                                        class="h-5 w-5"
                                                        style="color: var(--danger-600); display: inline-block;"
                                                    />
                                                @endif
                                            </td>
                                            <td style="text-align: center;">
                                                @if (! empty($row['is_deferred']))
                                                    <x-filament::icon
                                                        icon="heroicon-m-check-circle"
                                                        class="h-5 w-5"
                                                        style="color: var(--warning-600); display: inline-block;"
                                                    />
                                                @else
                                                    <span>-</span>
                                                @endif
                                            </td>
                                            <td style="white-space: normal; font-size: 0.8125rem;">
                                                {{ $row['notes'] !== '' ? $row['notes'] : '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr class="fi-ta-row">
                                            <td colspan="10" style="text-align: center; padding: 1.25rem; opacity: 0.72;">
                                                {{ __('academic.final_theses.final_grades.empty_courses') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <x-filament::callout
                    color="warning"
                    icon="heroicon-o-exclamation-triangle"
                    :description="__('academic.final_theses.final_grades.notices.skripsi_only_footer')"
                />
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
