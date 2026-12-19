<x-filament-panels::page>
    <!-- Course Summary Header + Section 1 (Komponen Evaluasi) + Section 2 (Pelaporan Metode Evaluasi) -->
    <div style="display: grid; gap: 1.25rem;">
        @include('filament.academic.components.course-summary-strip', $this->getSummaryStripData())

        <!-- Section 1: Komponen Evaluasi -->
        <x-filament::section>
            <x-slot name="heading">
                {{ __('academic.curriculum_management.courses.evaluation.sections.components') }}
            </x-slot>

            @if ($this->canEditPlan())
                <x-slot name="afterHeader">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        @if (! $this->isEditingComponents)
                            <x-filament::button
                                type="button"
                                color="warning"
                                size="sm"
                                icon="heroicon-m-pencil-square"
                                wire:click="startEditingComponents"
                            >
                                {{ __('academic.curriculum_management.courses.evaluation.actions.edit_data') }}
                            </x-filament::button>
                        @else
                            <x-filament::button
                                type="button"
                                color="success"
                                size="sm"
                                icon="heroicon-m-check"
                                wire:click="saveComponents"
                            >
                                {{ __('academic.curriculum_management.courses.evaluation.actions.save_data') }}
                            </x-filament::button>
                            <x-filament::button
                                type="button"
                                color="warning"
                                size="sm"
                                icon="heroicon-m-x-mark"
                                wire:click="cancelEditingComponents"
                            >
                                {{ __('academic.curriculum_management.courses.evaluation.actions.cancel') }}
                            </x-filament::button>
                        @endif
                    </div>
                </x-slot>
            @endif

            @if (! $this->isEditingComponents)
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.no') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.method') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.evaluation_type') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.weight') }}
                                </th>
                                <th class="fi-ta-header-cell" style="min-width: 14rem; white-space: nowrap; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.passing_requirement') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($this->getComponentViewData()['is_empty'])
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 1.5rem 0.75rem; font-size: 0.875rem; opacity: 0.72;">
                                        {{ __('academic.curriculum_management.courses.evaluation.empty') }}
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
                                            <x-filament::badge :color="$row['is_passing'] ? 'success' : 'gray'" style="width: max-content; min-width: max-content; max-width: none; white-space: nowrap;">
                                                {{ $row['passing_label'] }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr style="border-top: 2px solid rgba(128, 128, 128, 0.28); font-weight: 700;">
                                    <td colspan="3" style="text-align: right; padding: 0.75rem; font-size: 0.875rem;">
                                        {{ __('academic.curriculum_management.courses.evaluation.total_percentage_label') }}
                                    </td>
                                    <td style="text-align: right; padding: 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $this->getComponentViewData()['total_display'] }}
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
                        <strong>{{ __('academic.curriculum_management.courses.evaluation.notes.label') }}</strong>
                        {{ __('academic.curriculum_management.courses.evaluation.notes.passing_requirement') }}
                    </div>
                </div>
            @else
                <form wire:submit="saveComponents" style="display: grid; gap: 1rem;">
                    {{ $this->componentsForm }}

                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid {{ $this->getDraftTotalSummary()['is_valid'] ? 'rgba(22, 163, 74, 0.35)' : 'rgba(220, 38, 38, 0.35)' }}; background: {{ $this->getDraftTotalSummary()['is_valid'] ? 'rgba(22, 163, 74, 0.08)' : 'rgba(220, 38, 38, 0.08)' }};">
                        <span style="font-size: 0.875rem; font-weight: 700;">
                            {{ __('academic.curriculum_management.courses.evaluation.total_percentage_label') }}
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            @if ($this->getDraftTotalSummary()['is_valid'])
                                <x-filament::badge color="success" icon="heroicon-o-check-circle">
                                    {{ $this->getDraftTotalSummary()['total_display'] }}
                                </x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-o-exclamation-circle">
                                    {{ $this->getDraftTotalSummary()['total_display'] }}
                                </x-filament::badge>
                                <span style="font-size: 0.8125rem; font-weight: 600; color: #DC2626;">
                                    {{ __('academic.curriculum_management.courses.evaluation.validation.must_equal_100_short') }}
                                </span>
                            @endif
                        </div>
                    </div>
                </form>
            @endif
        </x-filament::section>

        <!-- Section 2: Pelaporan Metode Evaluasi (6 Fixed PDDIKTI Neo Feeder Rows) -->
        <x-filament::section>
            <x-slot name="heading">
                {{ __('academic.curriculum_management.courses.evaluation.sections.reports') }}
            </x-slot>

            @if ($this->canEditPlan())
                <x-slot name="afterHeader">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        @if (! $this->isEditingReports)
                            <x-filament::button
                                type="button"
                                color="warning"
                                size="sm"
                                icon="heroicon-m-pencil-square"
                                wire:click="startEditingReports"
                            >
                                {{ __('academic.curriculum_management.courses.evaluation.actions.edit_data') }}
                            </x-filament::button>
                        @else
                            <x-filament::button
                                type="button"
                                color="success"
                                size="sm"
                                icon="heroicon-m-check"
                                wire:click="saveReports"
                            >
                                {{ __('academic.curriculum_management.courses.evaluation.actions.save_data') }}
                            </x-filament::button>
                            <x-filament::button
                                type="button"
                                color="warning"
                                size="sm"
                                icon="heroicon-m-x-mark"
                                wire:click="cancelEditingReports"
                            >
                                {{ __('academic.curriculum_management.courses.evaluation.actions.cancel') }}
                            </x-filament::button>
                        @endif
                    </div>
                </x-slot>
            @endif

            @if (! $this->isEditingReports)
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.no') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 13rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.basis') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 13rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.component') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 8.5rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.weight') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.description_id') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.courses.evaluation.columns.description_en') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->getReportViewRows() as $row)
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
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; white-space: pre-line;">
                                        {{ $row['description_id'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; white-space: pre-line;">
                                        {{ $row['description_en'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; border-left: 3px solid #2563EB; padding: 0.65rem 0.875rem; background: rgba(37, 99, 235, 0.06); border-radius: 0.375rem;">
                    <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.25rem; height: 1.25rem; color: #2563EB; flex-shrink: 0; margin-top: 0.1rem;" />
                    <div style="font-size: 0.8125rem;">
                        <strong>{{ __('academic.curriculum_management.courses.evaluation.notes.label') }}</strong>
                        {{ __('academic.curriculum_management.courses.evaluation.notes.report_weight_source') }}
                    </div>
                </div>
            @else
                <form wire:submit="saveReports" style="display: grid; gap: 1rem;">
                    {{ $this->reportsForm }}
                </form>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
