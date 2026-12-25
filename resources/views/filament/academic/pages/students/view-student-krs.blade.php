<!-- Logic-free Kartu Rencana Studi (Riwayat KRS) sub-navigation page inside StudentResource -->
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

        <!-- Light-Blue KRS Period & Validation Status Banner -->
        <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 0.85rem 1rem; font-size: 0.875rem; line-height: 1.5; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
            <div style="font-weight: 600;">{{ $this->krsViewData['period_banner_line'] ?? '-' }}</div>
            <div style="margin-top: 0.2rem;">{{ $this->krsViewData['validation_banner_line'] ?? '-' }}</div>
        </div>

        <!-- Enrolled Courses Table (Overflow-Safe, Solid #0E4D82 Header) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 680px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.5rem; font-weight: 600;">{{ __('academic.student_krs.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 7.5rem; font-weight: 600;">{{ __('academic.student_krs.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_krs.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 7rem; font-weight: 600;">{{ __('academic.student_krs.columns.class_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_krs.columns.credits') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 16rem; font-weight: 600;">{{ __('academic.student_krs.columns.schedule') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 11rem; font-weight: 600;">{{ __('academic.student_krs.columns.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->krsViewData['rows'] ?? [] as $row)
                            <tr>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 500;">{{ $row['class_name'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7;">
                                    @if (! empty($row['schedule_lines']))
                                        @foreach ($row['schedule_lines'] as $line)
                                            <div>{{ $line }}</div>
                                        @endforeach
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['notes'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_krs.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: rgba(14, 77, 130, 0.06); font-weight: 700;">
                            <td colspan="4" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_krs.footer.total_sks') }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->krsViewData['total_sks'] ?? 0 }}
                            </td>
                            <td colspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8;"></td>
                        </tr>
                        <tr style="background: rgba(14, 77, 130, 0.03); font-weight: 700;">
                            <td colspan="4" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_krs.footer.credit_limit') }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->krsViewData['credit_limit'] ?? 24 }}
                            </td>
                            <td colspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>

        <!-- Amber Permendikbudristek No. 53/2023 Regulatory Callout -->
        <div style="border-radius: 0.5rem; border: 1px solid #F59E0B; background: #FFFBEB; padding: 0.85rem 1rem; font-size: 0.875rem; line-height: 1.5; color: #78350F; min-width: 0; width: 100%; box-sizing: border-box;">
            <div style="font-weight: 700; margin-bottom: 0.2rem;">
                {{ __('academic.student_krs.permendikbud_notice.title') }}
            </div>
            <div>
                {{ __('academic.student_krs.permendikbud_notice.body') }}
            </div>
        </div>
    </div>
</x-filament-panels::page>
