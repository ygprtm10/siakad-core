<!-- Read-only Step 2 preview for Salin Skala Nilai Wizard modal, logic-free Blade template -->
<div style="display: grid; gap: 1rem;">
    <!-- Source -> Target Mapping Summary -->
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #2563EB; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.preview_source') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $source_summary['program'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.study_program_curricula.summary.curriculum_year') }}: <strong>{{ $source_summary['year'] }}</strong>
                </span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period') }}: <strong>{{ $source_summary['period'] }}</strong>
                </span>
                <div style="padding-top: 0.25rem;">
                    <x-filament::badge color="info" style="white-space: nowrap; min-width: max-content;">
                        {{ $source_summary['origin_label'] }}
                    </x-filament::badge>
                </div>
            </div>

            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #16A34A; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.preview_target') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $target_summary['program'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.study_program_curricula.summary.curriculum_year') }}: <strong>{{ $target_summary['year'] }}</strong>
                </span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period') }}: <strong>{{ $target_summary['period'] }}</strong>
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
                {{ __('academic.curriculum_management.study_program_curricula.grade_scales.copy_modal.overwrite_warning') }}
            </span>
        </div>
    </x-filament::section>

    <!-- 6-Column Resolved Grade Scale Preview Table -->
    <x-filament::section compact>
        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="width: 6rem; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 7rem; text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade_point') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 8rem; text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.min_score') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 8rem; text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.max_score') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.description') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.is_default') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                {{ $row['grade'] }}
                            </td>
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['grade_point_display'] }}
                            </td>
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['min_score_display'] }}
                            </td>
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['max_score_display'] }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                                {{ $row['description'] }}
                            </td>
                            <td style="text-align: center; padding: 0.6rem 0.75rem;">
                                @if ($row['is_default'])
                                    <span style="display: inline-flex; justify-content: center; align-items: center;">
                                        <x-filament::icon
                                            icon="heroicon-m-check-circle"
                                            style="width: 1.15rem; height: 1.15rem; color: #16A34A;"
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
</div>
