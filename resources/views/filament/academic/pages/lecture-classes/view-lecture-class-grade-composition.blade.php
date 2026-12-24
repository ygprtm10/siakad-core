<!-- Logic-free Komposisi Nilai Kelas dedicated page under Kelas Kuliah > Nilai Perkuliahan -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Section 1: Komponen Evaluasi -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.class_data.class_grades.composition_page.sections.components') }}
            </x-slot>

            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.65rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 12rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.method') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 14rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.evaluation_type') }}
                            </th>
                            <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.65rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.weight') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 11rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.passing_requirement') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->compositionData['components'] ?? [] as $row)
                            <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                <td style="text-align: center; padding: 0.65rem 0.75rem; font-variant-numeric: tabular-nums;">
                                    {{ $row['no'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; font-weight: 600;">
                                    {{ $row['method_name'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem;">
                                    {{ $row['evaluation_type_label'] }}
                                </td>
                                <td style="text-align: right; padding: 0.65rem 0.75rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                    {{ $row['weight_display'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; white-space: nowrap;">
                                    @if ($row['is_passing_requirement'])
                                        <x-filament::badge color="success" size="sm">
                                            {{ $row['passing_label'] }}
                                        </x-filament::badge>
                                    @else
                                        <span style="opacity: 0.65;">{{ $row['passing_label'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 1.5rem 0.75rem; opacity: 0.72;">
                                    {{ __('academic.class_data.class_grades.composition_page.empty') }}
                                </td>
                            </tr>
                        @endforelse
                        <tr style="border-top: 2px solid rgba(128, 128, 128, 0.28); font-weight: 700;">
                            <td colspan="3" style="text-align: right; padding: 0.75rem;">
                                {{ __('academic.class_data.class_grades.composition_page.total_label') }}
                            </td>
                            <td style="text-align: right; padding: 0.75rem; font-variant-numeric: tabular-nums; white-space: nowrap; color: {{ ($this->compositionData['is_total_100'] ?? false) ? '#16A34A' : '#DC2626' }};">
                                {{ $this->compositionData['total_weight_display'] ?? '0,00%' }}
                            </td>
                            <td style="padding: 0.75rem;"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; border-left: 3px solid #2563EB; padding: 0.65rem 0.875rem; background: rgba(37, 99, 235, 0.06); border-radius: 0.375rem;">
                <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.25rem; height: 1.25rem; color: #2563EB; flex-shrink: 0; margin-top: 0.1rem;" />
                <div style="font-size: 0.8125rem; min-width: 0; overflow-wrap: break-word;">
                    <strong>{{ __('academic.class_data.class_grades.composition_page.notes.label') }}</strong>
                    {{ __('academic.class_data.class_grades.composition_page.notes.components_note') }}
                </div>
            </div>
        </x-filament::section>

        <!-- Section 2: Pelaporan Metode Evaluasi (6 PDDIKTI Neo Feeder Categories) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.class_data.class_grades.composition_page.sections.report_summary') }}
            </x-slot>

            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.65rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 13rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.basis') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 13rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.component') }}
                            </th>
                            <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.65rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ __('academic.class_data.class_grades.composition_page.columns.weight') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->compositionData['report_summary'] ?? [] as $row)
                            <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                @if ($row['show_basis_cell'])
                                    <td rowspan="{{ $row['basis_rowspan'] }}" style="text-align: center; vertical-align: top; padding: 0.65rem 0.75rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                        {{ $row['basis_no'] }}
                                    </td>
                                    <td rowspan="{{ $row['basis_rowspan'] }}" style="vertical-align: top; padding: 0.65rem 0.75rem; font-weight: 600;">
                                        {{ $row['basis_label'] }}
                                    </td>
                                @endif
                                <td style="padding: 0.65rem 0.75rem;">
                                    {{ $row['component_label'] }}
                                </td>
                                <td style="text-align: right; padding: 0.65rem 0.75rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                    {{ $row['weight_display'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; border-left: 3px solid #2563EB; padding: 0.65rem 0.875rem; background: rgba(37, 99, 235, 0.06); border-radius: 0.375rem;">
                <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.25rem; height: 1.25rem; color: #2563EB; flex-shrink: 0; margin-top: 0.1rem;" />
                <div style="font-size: 0.8125rem; min-width: 0; overflow-wrap: break-word;">
                    <strong>{{ __('academic.class_data.class_grades.composition_page.notes.label') }}</strong>
                    {{ __('academic.class_data.class_grades.composition_page.notes.report_note') }}
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
