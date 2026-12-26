<!-- Logic-free Detail Tahap page for Aturan Tahap dan Syarat Ujian TA (100% native Filament 5 & neutral fi-ta-* table) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Read-Only 3-Column Strip -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem 1.5rem; min-width: 0;">
                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.final_theses.stage_rules.fields.unit') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.9375rem; font-weight: 700; overflow-wrap: break-word;">
                        {{ $this->detailViewData['unit_label'] ?? '-' }}
                    </div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.final_theses.stage_rules.fields.effective_period') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.9375rem; font-weight: 600;">
                        {{ $this->detailViewData['effective_period_label'] ?? '-' }}
                    </div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">
                        {{ __('academic.final_theses.stage_rules.fields.thesis_type') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.9375rem; font-weight: 600;">
                        {{ $this->detailViewData['thesis_type_label'] ?? '-' }}
                    </div>
                </div>
            </div>
        </x-filament::section>

        @if (empty($this->detailViewData['is_weight_complete']))
            <x-filament::callout
                color="danger"
                icon="heroicon-o-exclamation-circle"
                :description="__('academic.final_theses.stage_rules.stages.weight_incomplete_warning')"
            />
        @endif

        <!-- Daftar Tahapan Table -->
        <x-filament::section
            :heading="__('academic.final_theses.stage_rules.stages.section_heading')"
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 48rem; width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                        {{ __('academic.final_theses.stage_rules.stages.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                        {{ __('academic.final_theses.stage_rules.stages.columns.stage_name') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 9.5rem;">
                                        {{ __('academic.final_theses.stage_rules.stages.columns.stage_type') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 7rem;">
                                        {{ __('academic.final_theses.stage_rules.stages.columns.weight') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 12.5rem;">
                                        {{ __('academic.final_theses.stage_rules.stages.columns.requirements') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 11.5rem;">
                                        {{ __('academic.final_theses.stage_rules.stages.columns.composition_status') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->detailViewData['stages'] ?? [] as $stage)
                                    <tr class="fi-ta-row" wire:key="rule-stage-{{ $stage['id'] }}">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                            {{ $stage['no'] }}
                                        </td>
                                        <td style="font-weight: 600; white-space: normal;">
                                            {{ $stage['stage_name'] }}
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            {{ $stage['stage_type_label'] }}
                                        </td>
                                        <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $stage['weight_formatted'] }}
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            @if (($stage['requirements_count'] ?? 0) > 0)
                                                <x-filament::button
                                                    type="button"
                                                    size="sm"
                                                    color="info"
                                                    outlined
                                                    icon="heroicon-o-pencil-square"
                                                    icon-position="after"
                                                    wire:click="mountAction('manageRequirements', { itemId: {{ $stage['id'] }} })"
                                                >
                                                    {{ $stage['requirements_button_label'] }}
                                                </x-filament::button>
                                            @else
                                                <x-filament::button
                                                    type="button"
                                                    size="sm"
                                                    color="success"
                                                    outlined
                                                    wire:click="mountAction('manageRequirements', { itemId: {{ $stage['id'] }} })"
                                                >
                                                    {{ $stage['requirements_button_label'] }}
                                                </x-filament::button>
                                            @endif
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <x-filament::badge :color="$stage['composition_status_color']" size="sm">
                                                {{ $stage['composition_status_label'] }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="6" style="text-align: center; padding: 1.25rem; opacity: 0.72;">
                                            {{ __('academic.final_theses.stage_rules.stages.empty_table') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="siakad-ta-footer-row">
                                    <td colspan="3" style="text-align: right; font-weight: 700;">
                                        {{ __('academic.final_theses.stage_rules.stages.total_weight') }}
                                    </td>
                                    <td style="text-align: center;">
                                        <x-filament::badge
                                            :color="! empty($this->detailViewData['is_weight_complete']) ? 'success' : 'danger'"
                                            size="sm"
                                        >
                                            {{ $this->detailViewData['total_weight_formatted'] ?? '0%' }}
                                        </x-filament::badge>
                                    </td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
