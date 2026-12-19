<x-filament-panels::page>
    <!-- Study Program Curriculum Grade Scales (Skala Nilai) workspace, logic-free Blade template -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Curriculum Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        @if (! $this->isEditing)
            <!-- View Mode: Effective Period Filter Bar -->
            <x-filament::section compact>
                {{ $this->periodFilterForm }}
            </x-filament::section>

            <!-- Conditional Fallback / Inheritance Info Callout -->
            @if ($this->scaleViewData['banner_message'])
                <x-filament::section compact>
                    <div style="display: flex; align-items: center; gap: 0.75rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                        <x-filament::icon
                            icon="heroicon-o-information-circle"
                            style="width: 1.25rem; height: 1.25rem; color: #0891B2; flex-shrink: 0;"
                        />
                        <span style="font-size: 0.875rem;">
                            {{ $this->scaleViewData['banner_message'] }}
                        </span>
                    </div>
                </x-filament::section>
            @endif

            <!-- View Mode: 6-Column Read-Only Grade Scale Table -->
            <x-filament::section compact>
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 7rem; text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 8rem; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade_point') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.min_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.max_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.description') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 8.5rem; text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.is_default') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->scaleViewData['rows'] as $row)
                                <tr class="fi-ta-row" wire:key="grade-scale-row-{{ $loop->index }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600;">
                                        {{ $row['grade'] }}
                                    </td>
                                    <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['grade_point_display'] }}
                                    </td>
                                    <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['min_score_display'] }}
                                    </td>
                                    <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['max_score_display'] }}
                                    </td>
                                    <td style="padding: 0.7rem 0.85rem; font-size: 0.875rem;">
                                        {{ $row['description'] }}
                                    </td>
                                    <td style="text-align: center; padding: 0.7rem 0.85rem;">
                                        @if ($row['is_default'])
                                            <span style="display: inline-flex; justify-content: center; align-items: center;">
                                                <x-filament::icon
                                                    icon="heroicon-m-check-circle"
                                                    style="width: 1.25rem; height: 1.25rem; color: #16A34A;"
                                                />
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @else
            <!-- Edit Mode: Read-Only Effective Period Label -->
            <x-filament::section compact>
                <div style="display: grid; grid-template-columns: 12rem 1fr; gap: 0.5rem; align-items: baseline;">
                    <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period') }}
                    </span>
                    <span style="font-size: 0.875rem; font-weight: 600;">
                        {{ $this->scaleViewData['period_label'] }}
                    </span>
                </div>
            </x-filament::section>

            <!-- Edit Mode: Native Filament 5 Repeater Form -->
            <form wire:submit="saveScales" style="display: grid; gap: 1.25rem;">
                {{ $this->editScalesForm }}
            </form>
        @endif

        <!-- Bottom Notes Callout (Visible in both View Mode and Edit Mode) -->
        <x-filament::section compact>
            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                <span style="font-size: 0.8125rem; font-weight: 700;">
                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.footer_note.heading') }}
                </span>
                <p style="margin: 0; font-size: 0.875rem; line-height: 1.5; opacity: 0.88;">
                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.footer_note.body') }}
                </p>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
