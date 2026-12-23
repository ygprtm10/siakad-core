<!-- Logic-free modal content for Panduan Penilaian on ManageLectureClassGrades -->
<div style="display: grid; gap: 1.25rem; font-size: 0.875rem;">
    <!-- Active Grade Scale Table -->
    <div style="display: grid; gap: 0.5rem;">
        <h4 style="margin: 0; font-size: 0.9375rem; font-weight: 700;">
            {{ __('academic.class_data.class_grades.guide_modal.grade_scale_heading') }}
        </h4>
        <div style="width: 100%; overflow-x: auto; border: 1px solid rgba(128, 128, 128, 0.22); border-radius: 0.5rem;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: center; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.scale_columns.grade') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: right; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.scale_columns.grade_point') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: right; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.scale_columns.min_score') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: right; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.scale_columns.max_score') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: center; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.scale_columns.is_default') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($scales as $scale)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="padding: 0.55rem 0.75rem; text-align: center; font-weight: 700;">{{ $scale['grade'] }}</td>
                            <td style="padding: 0.55rem 0.75rem; text-align: right; font-variant-numeric: tabular-nums;">{{ $scale['grade_point_display'] }}</td>
                            <td style="padding: 0.55rem 0.75rem; text-align: right; font-variant-numeric: tabular-nums;">{{ $scale['min_score_display'] }}</td>
                            <td style="padding: 0.55rem 0.75rem; text-align: right; font-variant-numeric: tabular-nums;">{{ $scale['max_score_display'] }}</td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                @if ($scale['is_default'])
                                    <x-filament::badge color="info" size="sm">{{ __('academic.class_data.class_grades.guide_modal.default_badge') }}</x-filament::badge>
                                @else
                                    <span style="opacity: 0.5;">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Evaluation Component Weights -->
    <div style="display: grid; gap: 0.5rem;">
        <h4 style="margin: 0; font-size: 0.9375rem; font-weight: 700;">
            {{ __('academic.class_data.class_grades.guide_modal.composition_heading') }}
        </h4>
        <div style="width: 100%; overflow-x: auto; border: 1px solid rgba(128, 128, 128, 0.22); border-radius: 0.5rem;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: left; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.composition_columns.element') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: left; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.composition_columns.evaluation_type') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: right; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.composition_columns.weight') }}</th>
                        <th class="fi-ta-header-cell" style="padding: 0.55rem 0.75rem; text-align: center; font-weight: 600;">{{ __('academic.class_data.class_grades.guide_modal.composition_columns.passing_req') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($components as $comp)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="padding: 0.55rem 0.75rem; font-weight: 600;">{{ $comp['name'] }}</td>
                            <td style="padding: 0.55rem 0.75rem;">{{ $comp['evaluation_type_label'] }}</td>
                            <td style="padding: 0.55rem 0.75rem; text-align: right; font-variant-numeric: tabular-nums;">{{ $comp['weight_display'] }}</td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                @if ($comp['is_passing_requirement'])
                                    <x-filament::badge color="warning" size="sm">{{ __('academic.class_data.class_grades.guide_modal.yes') }}</x-filament::badge>
                                @else
                                    <span style="opacity: 0.6;">{{ __('academic.class_data.class_grades.guide_modal.no') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Default Grade Whitening Rules -->
    <div style="padding: 0.85rem 1rem; border-radius: 0.5rem; background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.26); display: grid; gap: 0.4rem;">
        <div style="font-weight: 700;">
            {{ __('academic.class_data.class_grades.guide_modal.whitening_heading') }}
            ({{ __('academic.class_data.class_grades.guide_modal.active_default_label') }}: <strong>{{ $summary['default_grade_label'] ?? '-' }}</strong>)
        </div>
        <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.25rem; list-style-type: disc;">
            <li>{{ __('academic.class_data.class_grades.guide_modal.rules.non_thesis_only') }}</li>
            <li>{{ __('academic.class_data.class_grades.guide_modal.rules.final_whitening') }}</li>
            <li>{{ __('academic.class_data.class_grades.guide_modal.rules.component_whitening') }}</li>
            <li>{{ __('academic.class_data.class_grades.guide_modal.rules.auto_lock') }}</li>
        </ul>
    </div>
</div>
