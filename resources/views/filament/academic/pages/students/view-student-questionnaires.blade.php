<!-- Logic-free Kuesioner (Kuesioner Perkuliahan) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Light-Blue Questionnaire Period Status Banner -->
        <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 0.85rem 1.1rem; font-size: 0.875rem; font-weight: 500; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
            {{ $this->questionnairesViewData['banner_message'] ?? __('academic.student_questionnaires.banners.closed') }}
        </div>

        <!-- Kuesioner Dosen Section (Overflow-Safe) -->
        <x-filament::section
            :heading="__('academic.student_questionnaires.section_heading')"
            compact
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 720px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.5rem; font-weight: 600;">{{ __('academic.student_questionnaires.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 7.5rem; font-weight: 600;">{{ __('academic.student_questionnaires.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_questionnaires.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_questionnaires.columns.lecturer') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6rem; font-weight: 600;">{{ __('academic.student_questionnaires.columns.filled') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6rem; font-weight: 600;">{{ __('academic.student_questionnaires.columns.valid') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->questionnairesViewData['rows'] ?? [] as $row)
                            <tr wire:key="q-row-{{ $row['no'] }}">
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['lecturer_name'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_filled'])
                                        <x-filament::badge color="success" icon="heroicon-m-check">
                                            {{ __('academic.student_questionnaires.status.yes') }}
                                        </x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger" icon="heroicon-m-x-mark">
                                            {{ __('academic.student_questionnaires.status.no') }}
                                        </x-filament::badge>
                                    @endif
                                </td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_valid'])
                                        <x-filament::badge color="success" icon="heroicon-m-check">
                                            {{ __('academic.student_questionnaires.status.yes') }}
                                        </x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger" icon="heroicon-m-x-mark">
                                            {{ __('academic.student_questionnaires.status.no') }}
                                        </x-filament::badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_questionnaires.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
