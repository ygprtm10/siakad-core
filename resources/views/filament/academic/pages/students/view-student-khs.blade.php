<!-- Logic-free Kartu Hasil Studi (KHS Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Light-Blue Permendikbudristek No. 53/2023 Callout -->
        <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 0.85rem 1rem; font-size: 0.875rem; line-height: 1.5; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
            <div style="font-weight: 700; margin-bottom: 0.2rem;">
                {{ __('academic.student_khs.permendikbud_notice.title') }}
            </div>
            <div>
                {{ __('academic.student_khs.permendikbud_notice.body') }}
            </div>
        </div>

        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Blue Grade Announcement Status Banner -->
        <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 0.75rem 1rem; font-size: 0.875rem; font-weight: 600; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
            {{ $this->khsViewData['announcement_message'] ?? __('academic.student_khs.banners.announcement_closed') }}
        </div>

        <!-- KHS Course Grades Table (Overflow-Safe) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.75rem; color: #0E4D82;">
                {{ __('academic.student_khs.table_period_heading', ['code' => $this->khsViewData['period_code'] ?? '-']) }}
            </div>

            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 780px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.25rem; font-weight: 600;">{{ __('academic.student_khs.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 7rem; font-weight: 600;">{{ __('academic.student_khs.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_khs.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4rem; font-weight: 600;">{{ __('academic.student_khs.columns.credits') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6rem; font-weight: 600;">{{ __('academic.student_khs.columns.grade_point') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_khs.columns.bobot') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_khs.columns.grade_letter') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 7.5rem; font-weight: 600;">{{ __('academic.student_khs.columns.notes') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6rem; font-weight: 600;">{{ __('academic.student_khs.columns.transcript') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->khsViewData['rows'] ?? [] as $row)
                            <tr>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['grade_point_formatted'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['bobot_formatted'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_passed'] === true)
                                        <x-filament::badge color="success">{{ $row['notes'] }}</x-filament::badge>
                                    @elseif ($row['is_passed'] === false)
                                        <x-filament::badge color="danger">{{ $row['notes'] }}</x-filament::badge>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td style="padding: 0.6rem 0.75rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_in_transcript'])
                                        <x-filament::badge color="success" icon="heroicon-m-check">
                                            {{ __('academic.student_khs.status.in_transcript') }}
                                        </x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger" icon="heroicon-m-x-mark">
                                            {{ __('academic.student_khs.status.not_in_transcript') }}
                                        </x-filament::badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_khs.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: rgba(14, 77, 130, 0.06); font-weight: 700;">
                            <td colspan="3" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_khs.footer.total_sks') }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->khsViewData['total_sks'] ?? 0 }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8;"></td>
                            <td style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->khsViewData['total_bobot_formatted'] ?? '0.00' }}
                            </td>
                            <td colspan="3" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8;"></td>
                        </tr>
                        <tr style="background: rgba(14, 77, 130, 0.03); font-weight: 700;">
                            <td colspan="3" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_khs.footer.ips') }}
                            </td>
                            <td colspan="3" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->khsViewData['ips_formatted'] ?? '0.00' }}
                            </td>
                            <td colspan="3" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
