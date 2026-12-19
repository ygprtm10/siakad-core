<!-- Read-only Step 2 preview for Salin Predikat Kelulusan Wizard modal, logic-free Blade template -->
<div style="display: grid; gap: 1rem;">
    <!-- Source -> Target Mapping Summary -->
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #2563EB; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.preview_source') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $source_summary['program'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.study_program_curricula.summary.curriculum_year') }}: <strong>{{ $source_summary['year'] }}</strong>
                </span>
                <div style="padding-top: 0.25rem;">
                    <x-filament::badge color="info" style="white-space: nowrap; min-width: max-content;">
                        {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.preview_count', ['count' => $count]) }}
                    </x-filament::badge>
                </div>
            </div>

            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #16A34A; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.preview_target') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $target_summary['program'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.study_program_curricula.summary.curriculum_year') }}: <strong>{{ $target_summary['year'] }}</strong>
                </span>
            </div>
        </div>
    </x-filament::section>

    <!-- Overwrite Warning Notice -->
    <x-filament::section compact>
        <div style="display: flex; align-items: center; gap: 0.65rem; border-left: 3px solid #D97706; padding-left: 0.75rem;">
            <x-filament::icon
                icon="heroicon-o-exclamation-triangle"
                style="width: 1.15rem; height: 1.15rem; color: #D97706; flex-shrink: 0;"
            />
            <span style="font-size: 0.8125rem;">
                {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.copy_modal.overwrite_warning') }}
            </span>
        </div>
    </x-filament::section>

    <!-- 6-Column Source Graduation Predicates Preview Table -->
    <x-filament::section compact>
        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.order_number') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 5.5rem; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.code') }}
                        </th>
                        <th class="fi-ta-header-cell" style="min-width: 12rem; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.predicate_name') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 9rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.gpa_range') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 8rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.study_duration') }}
                        </th>
                        <th class="fi-ta-header-cell" style="min-width: 14rem; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.additional_requirements') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="text-align: center; vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['order_number'] }}
                            </td>
                            <td style="vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                {{ $row['code'] }}
                            </td>
                            <td style="vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                                <div style="display: grid; gap: 0.15rem;">
                                    <span style="font-weight: 600;">{{ $row['name_id'] }}</span>
                                    @if ($row['name_en'] !== '')
                                        <span style="font-size: 0.8125rem; font-style: italic; opacity: 0.72;">{{ $row['name_en'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: center; vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                {{ $row['gpa_range'] }}
                            </td>
                            <td style="text-align: center; vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem; white-space: nowrap;">
                                {{ $row['study_duration_label'] }}
                            </td>
                            <td style="vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                                @if ($row['additional_requirements'] !== [])
                                    <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.2rem; list-style-type: disc;">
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
                            <td colspan="6" style="text-align: center; padding: 1.5rem 1rem; font-size: 0.875rem; opacity: 0.72;">
                                {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>
