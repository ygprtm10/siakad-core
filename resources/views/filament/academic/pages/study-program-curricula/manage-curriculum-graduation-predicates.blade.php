<x-filament-panels::page>
    <!-- Study Program Curriculum Graduation Predicates (Predikat Kelulusan) workspace, logic-free Blade template -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Curriculum Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        @if (! $this->isEditing)
            <!-- View Mode: 6-Column Read-Only Graduation Predicates Table -->
            <x-filament::section compact>
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.order_number') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.code') }}
                                </th>
                                <th class="fi-ta-header-cell" style="min-width: 14rem; text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.predicate_name') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 10.5rem; text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.gpa_range') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 9rem; text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.study_duration') }}
                                </th>
                                <th class="fi-ta-header-cell" style="min-width: 16rem; text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.additional_requirements') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->predicateRows as $row)
                                <tr class="fi-ta-row" wire:key="graduation-predicate-row-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="text-align: center; vertical-align: top; padding: 0.75rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['order_number'] }}
                                    </td>
                                    <td style="vertical-align: top; padding: 0.75rem 0.85rem; font-size: 0.875rem; font-weight: 600;">
                                        {{ $row['code'] }}
                                    </td>
                                    <td style="vertical-align: top; padding: 0.75rem 0.85rem; font-size: 0.875rem;">
                                        <div style="display: grid; gap: 0.15rem;">
                                            <span style="font-weight: 600;">{{ $row['name_id'] }}</span>
                                            @if ($row['name_en'] !== '')
                                                <span style="font-size: 0.8125rem; font-style: italic; opacity: 0.72;">{{ $row['name_en'] }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="text-align: center; vertical-align: top; padding: 0.75rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        {{ $row['gpa_range'] }}
                                    </td>
                                    <td style="text-align: center; vertical-align: top; padding: 0.75rem 0.85rem; font-size: 0.875rem; white-space: nowrap;">
                                        {{ $row['study_duration_label'] }}
                                    </td>
                                    <td style="vertical-align: top; padding: 0.75rem 0.85rem; font-size: 0.875rem;">
                                        @if ($row['additional_requirements'] !== [])
                                            <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.25rem; list-style-type: disc;">
                                                @foreach ($row['additional_requirements'] as $requirement)
                                                    <li>{{ $requirement }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span style="opacity: 0.65;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td colspan="6" style="text-align: center; padding: 2rem 1rem; font-size: 0.875rem; opacity: 0.72;">
                                        {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @else
            <!-- Edit Mode: Native Filament 5 Repeater Form -->
            <form wire:submit="savePredicates" style="display: grid; gap: 1.25rem;">
                {{ $this->form }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
