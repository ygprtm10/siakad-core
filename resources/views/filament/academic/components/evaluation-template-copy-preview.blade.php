<!-- Read-only Step 2 preview for Salin Template Evaluasi Wizard modal, zero-PHP Blade template -->
<div style="display: grid; gap: 1rem;">
    <!-- Source -> Target Mapping Summary -->
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #2563EB; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.evaluation_templates.copy_modal.preview_source') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $source_summary['program'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.evaluation_templates.fields.curriculum_year') }}: <strong>{{ $source_summary['year'] }}</strong>
                </span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.evaluation_templates.fields.course_type') }}: <strong>{{ $source_summary['course_type'] }}</strong>
                </span>
            </div>

            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #16A34A; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.evaluation_templates.copy_modal.preview_target') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $target_summary['program'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.evaluation_templates.fields.curriculum_year') }}: <strong>{{ $target_summary['year'] }}</strong>
                </span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.evaluation_templates.fields.course_type') }}: <strong>{{ $target_summary['course_type'] }}</strong>
                </span>
            </div>
        </div>
    </x-filament::section>

    @if ($has_target_existing)
        <!-- Overwrite Warning Notice -->
        <x-filament::section compact>
            <div style="display: flex; align-items: center; gap: 0.65rem; border-left: 3px solid #D97706; padding-left: 0.75rem;">
                <x-filament::icon
                    icon="heroicon-o-exclamation-triangle"
                    style="width: 1.15rem; height: 1.15rem; color: #D97706; flex-shrink: 0;"
                />
                <span style="font-size: 0.8125rem;">
                    {{ __('academic.curriculum_management.evaluation_templates.copy_modal.overwrite_warning') }}
                </span>
            </div>
        </x-filament::section>
    @endif

    <!-- Preview Section 1: Komponen Evaluasi -->
    <x-filament::section compact>
        <x-slot name="heading">
            {{ __('academic.curriculum_management.evaluation_templates.sections.components') }}
        </x-slot>

        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.no') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.method') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.evaluation_type') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 8rem; text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.weight') }}
                        </th>
                        <th class="fi-ta-header-cell" style="min-width: 14rem; white-space: nowrap; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.passing_requirement') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @if ($components_view['is_empty'])
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 1.25rem 0.75rem; font-size: 0.875rem; opacity: 0.72;">
                                {{ __('academic.curriculum_management.evaluation_templates.empty.components') }}
                            </td>
                        </tr>
                    @else
                        @foreach ($components_view['rows'] as $row)
                            <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: {{ $row['is_child'] ? '400' : '600' }};">
                                    {{ $row['number'] }}
                                </td>
                                <td style="padding: 0.6rem 0.75rem; padding-left: {{ $row['is_child'] ? '2rem' : '0.75rem' }}; font-size: 0.875rem; font-weight: {{ $row['is_child'] ? '400' : '600' }};">
                                    {{ $row['method_name'] }}
                                </td>
                                <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                                    {{ $row['type_label'] }}
                                </td>
                                <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; font-weight: {{ $row['is_child'] ? '400' : '600' }};">
                                    {{ $row['weight_display'] }}
                                </td>
                                <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem; white-space: nowrap;">
                                    @if ($row['show_passing_badge'])
                                        <x-filament::badge :color="$row['is_passing'] ? 'success' : 'gray'" style="width: max-content; min-width: max-content; max-width: none; white-space: nowrap;">
                                            {{ $row['passing_label'] }}
                                        </x-filament::badge>
                                    @else
                                        <span style="opacity: 0.65;">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr style="border-top: 2px solid rgba(128, 128, 128, 0.28); font-weight: 700;">
                            <td colspan="3" style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                {{ __('academic.curriculum_management.evaluation_templates.labels.total_components') }}
                            </td>
                            <td style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                <x-filament::badge color="success" style="width: max-content; min-width: max-content; white-space: nowrap;">
                                    {{ $components_view['total_weight'] }}
                                </x-filament::badge>
                            </td>
                            <td style="padding: 0.65rem 0.75rem;"></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <!-- Preview Section 2: Pelaporan Metode Evaluasi -->
    <x-filament::section compact>
        <x-slot name="heading">
            {{ __('academic.curriculum_management.evaluation_templates.sections.reports') }}
        </x-slot>

        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.no') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.basis') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.component') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.evaluation_templates.columns.weight') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report_rows as $row)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            @if ($row['show_basis_cell'])
                                <td rowspan="{{ $row['basis_rowspan'] }}" style="text-align: center; vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                    {{ $row['basis_no'] }}
                                </td>
                                <td rowspan="{{ $row['basis_rowspan'] }}" style="vertical-align: top; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                    {{ $row['basis_label'] }}
                                </td>
                            @endif
                            <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                                {{ $row['component_label'] }}
                            </td>
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; font-weight: 600;">
                                {{ $row['weight_display'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>
