<x-filament-panels::page>
    <!-- Detail Template Evaluasi: Metadata Strip, Read-Only Komponen Evaluasi, and 6-Row Pelaporan Metode Evaluasi -->
    <div style="display: grid; gap: 1.25rem;">
        @include('filament.academic.components.evaluation-template-summary-strip', $this->getSummaryStripData())

        <!-- Section 1: Komponen Evaluasi (Read-Only) -->
        <x-filament::section>
            <x-slot name="heading">
                {{ __('academic.curriculum_management.evaluation_templates.sections.components') }}
            </x-slot>

            <div style="overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.method') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.evaluation_type') }}
                            </th>
                            <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.weight') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 15rem; white-space: nowrap; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.passing_requirement') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($this->getComponentViewData()['is_empty'])
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 1.5rem 0.75rem; font-size: 0.875rem; opacity: 0.72;">
                                    {{ __('academic.curriculum_management.evaluation_templates.empty.components') }}
                                </td>
                            </tr>
                        @else
                            @foreach ($this->getComponentViewData()['rows'] as $row)
                                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: {{ $row['is_child'] ? '400' : '600' }};">
                                        {{ $row['number'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; padding-left: {{ $row['is_child'] ? '2rem' : '0.75rem' }}; font-size: 0.875rem; font-weight: {{ $row['is_child'] ? '400' : '600' }};">
                                        {{ $row['method_name'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                        {{ $row['type_label'] }}
                                    </td>
                                    <td style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; font-weight: {{ $row['is_child'] ? '400' : '600' }};">
                                        {{ $row['weight_display'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; white-space: nowrap; min-width: 15rem;">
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
                                <td colspan="3" style="text-align: right; padding: 0.75rem; font-size: 0.875rem;">
                                    {{ __('academic.curriculum_management.evaluation_templates.labels.total_components') }}
                                </td>
                                <td style="text-align: right; padding: 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                    <x-filament::badge color="success" style="width: max-content; min-width: max-content; white-space: nowrap;">
                                        {{ $this->getComponentViewData()['total_weight'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="padding: 0.75rem;"></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; border-left: 3px solid #2563EB; padding: 0.65rem 0.875rem; background: rgba(37, 99, 235, 0.06); border-radius: 0.375rem;">
                <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.25rem; height: 1.25rem; color: #2563EB; flex-shrink: 0; margin-top: 0.1rem;" />
                <div style="font-size: 0.8125rem;">
                    <strong>{{ __('academic.curriculum_management.evaluation_templates.notes.label') }}</strong>
                    {{ __('academic.curriculum_management.evaluation_templates.notes.passing_requirement') }}
                </div>
            </div>
        </x-filament::section>

        <!-- Section 2: Pelaporan Metode Evaluasi (Read-Only 6 PDDIKTI Neo Feeder Categories) -->
        <x-filament::section>
            <x-slot name="heading">
                {{ __('academic.curriculum_management.evaluation_templates.sections.reports') }}
            </x-slot>

            <div style="overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="width: 16rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.basis') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.component') }}
                            </th>
                            <th class="fi-ta-header-cell" style="width: 10rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                {{ __('academic.curriculum_management.evaluation_templates.columns.weight') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->getReportSummaryRows() as $row)
                            <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                @if ($row['show_basis_cell'])
                                    <td rowspan="{{ $row['basis_rowspan'] }}" style="text-align: center; vertical-align: top; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                        {{ $row['basis_no'] }}
                                    </td>
                                    <td rowspan="{{ $row['basis_rowspan'] }}" style="vertical-align: top; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                        {{ $row['basis_label'] }}
                                    </td>
                                @endif
                                <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                    {{ $row['component_label'] }}
                                </td>
                                <td style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; font-weight: 600;">
                                    {{ $row['weight_display'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; border-left: 3px solid #2563EB; padding: 0.65rem 0.875rem; background: rgba(37, 99, 235, 0.06); border-radius: 0.375rem;">
                <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.25rem; height: 1.25rem; color: #2563EB; flex-shrink: 0; margin-top: 0.1rem;" />
                <div style="font-size: 0.8125rem;">
                    <strong>{{ __('academic.curriculum_management.evaluation_templates.notes.label') }}</strong>
                    {{ __('academic.curriculum_management.evaluation_templates.notes.report_weight_source') }}
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
