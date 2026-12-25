<!-- Logic-free Nilai Konversi (Konversi Nilai / Mahasiswa Pindahan) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Transfer-Tailored 2-Column Student Summary Strip -->
        <x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.75rem; width: 100%; min-width: 0;">
                <div style="display: grid; gap: 0.5rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.nim') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['nim'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.name') }}</span>
                        <span style="font-weight: 600;">{{ $this->conversionsViewData['header']['name'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.study_program') }}</span>
                        <span style="font-weight: 500;">{{ $this->conversionsViewData['header']['study_program'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.transfer_status') }}</span>
                        <span style="font-weight: 500;">{{ $this->conversionsViewData['header']['transfer_status'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: grid; gap: 0.5rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.origin_nim') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['origin_nim'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.entry_year') }}</span>
                        <span style="font-weight: 500; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['entry_year'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.curriculum_year') }}</span>
                        <span style="font-weight: 500; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['curriculum_year'] ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Light-Blue Empty Banner OR Overflow-Safe Conversion Table -->
        @if (! ($this->conversionsViewData['has_rows'] ?? false))
            <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 0.9rem 1.15rem; font-size: 0.875rem; font-weight: 500; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
                {{ __('academic.student_grade_conversions.empty_banner') }}
            </div>
        @else
            <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
                <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 1020px;">
                        <thead>
                            <tr style="background: #0E4D82; color: #FFFFFF;">
                                <th rowspan="2" style="padding: 0.55rem 0.65rem; border: 1px solid #0C3E69; text-align: center; width: 3rem; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.no') }}</th>
                                <th colspan="4" style="padding: 0.55rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.origin_group') }}</th>
                                <th colspan="5" style="padding: 0.55rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.target_group') }}</th>
                                @if ($this->conversionsViewData['can_edit'] ?? false)
                                    <th rowspan="2" style="padding: 0.55rem 0.65rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.actions') }}</th>
                                @endif
                            </tr>
                            <tr style="background: #135B96; color: #FFFFFF;">
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.code') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.course_name') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.credits') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.grade') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.code') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.course_name') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.credits') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.grade') }}</th>
                                <th style="padding: 0.5rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_grade_conversions.columns.passed') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->conversionsViewData['rows'] ?? [] as $row)
                                <tr wire:key="conv-row-{{ $row['id'] }}">
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['origin_course_code'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7;">{{ $row['origin_course_name'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['origin_credits'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 600;">{{ $row['origin_grade'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['target_course_code'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7;">{{ $row['target_course_name'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['target_credits'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                    <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center;">
                                        @if ($row['is_passed'])
                                            <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_grade_conversions.status.passed') }}</x-filament::badge>
                                        @else
                                            <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_grade_conversions.status.failed') }}</x-filament::badge>
                                        @endif
                                    </td>
                                    @if ($this->conversionsViewData['can_edit'] ?? false)
                                        <td style="padding: 0.55rem 0.5rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <x-filament::icon-button
                                                    type="button"
                                                    icon="heroicon-o-pencil-square"
                                                    color="warning"
                                                    size="sm"
                                                    :label="__('academic.student_grade_conversions.actions.edit')"
                                                    wire:click="mountAction('editConversion', { id: {{ $row['id'] }} })"
                                                />
                                                <x-filament::icon-button
                                                    type="button"
                                                    icon="heroicon-o-trash"
                                                    color="danger"
                                                    size="sm"
                                                    :label="__('academic.student_grade_conversions.actions.delete')"
                                                    wire:click="mountAction('deleteConversion', { id: {{ $row['id'] }} })"
                                                />
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: rgba(14, 77, 130, 0.08); font-weight: 700;">
                                <td colspan="3" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">{{ __('academic.student_grade_conversions.total_credits') }}</td>
                                <td style="padding: 0.6rem 0.6rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['total_origin_credits'] ?? 0 }}</td>
                                <td colspan="3" style="padding: 0.6rem 0.6rem; border: 1px solid #D4D4D8;"></td>
                                <td style="padding: 0.6rem 0.6rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['total_target_credits'] ?? 0 }}</td>
                                <td colspan="{{ ($this->conversionsViewData['can_edit'] ?? false) ? '3' : '2' }}" style="padding: 0.6rem 0.6rem; border: 1px solid #D4D4D8;"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
