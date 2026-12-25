<!-- Logic-free Transkrip (Transkrip Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Official Transcript Table (Overflow-Safe) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 720px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.25rem; font-weight: 600;">{{ __('academic.student_transcript.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 7.5rem; font-weight: 600;">{{ __('academic.student_transcript.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_transcript.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4rem; font-weight: 600;">{{ __('academic.student_transcript.columns.semester') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_transcript.columns.credits') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5rem; font-weight: 600;">{{ __('academic.student_transcript.columns.grade') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6.5rem; font-weight: 600;">{{ __('academic.student_transcript.columns.grade_point') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6rem; font-weight: 600;">{{ __('academic.student_transcript.columns.bobot') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transcriptViewData['rows'] ?? [] as $row)
                            <tr>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['semester'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['grade_point_formatted'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['bobot_formatted'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_transcript.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: rgba(14, 77, 130, 0.06); font-weight: 700;">
                            <td colspan="4" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_transcript.footer.total') }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->transcriptViewData['total_sks'] ?? 0 }}
                            </td>
                            <td colspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8;"></td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->transcriptViewData['total_bobot_formatted'] ?? '0,00' }}
                            </td>
                        </tr>
                        <tr style="background: rgba(14, 77, 130, 0.03); font-weight: 700;">
                            <td colspan="7" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_transcript.footer.ipk') }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->transcriptViewData['ipk_formatted'] ?? '0,00' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
