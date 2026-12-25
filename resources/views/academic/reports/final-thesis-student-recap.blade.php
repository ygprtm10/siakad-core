@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Rekap Mahasiswa Tugas Akhir (rep-mhsskripsi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_student_recap.fields.academic_period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['academic_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_student_recap.fields.thesis_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['thesis_type'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_student_recap.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_student_recap.fields.stage') }}</td>
                <td>: {{ $report['meta']['stage'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_student_recap.fields.entry_year') }}</td>
                <td colspan="3">: {{ $report['meta']['entry_year'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic.reports_final_level.final_thesis_student_recap.columns.no') }}</th>
                    <th style="width: 10%;">{{ __('academic.reports_final_level.final_thesis_student_recap.columns.code') }}</th>
                    <th style="width: 24%;">{{ __('academic.reports_final_level.final_thesis_student_recap.columns.study_program') }}</th>
                    <th style="width: 7%;">{{ __('academic.final_theses.statuses.active') }}</th>
                    <th style="width: 7%;">{{ __('academic.final_theses.statuses.completed') }}</th>
                    <th style="width: 7%;">{{ __('academic.final_theses.statuses.failed') }}</th>
                    <th style="width: 8%;">{{ __('academic.final_theses.statuses.cancelled') }}</th>
                    <th style="width: 24%;">{{ __('academic.reports_final_level.final_thesis_student_recap.columns.stage_breakdown') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_student_recap.columns.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['program_code'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['active'] }}</td>
                        <td class="text-center">{{ $row['completed'] }}</td>
                        <td class="text-center">{{ $row['failed'] }}</td>
                        <td class="text-center">{{ $row['cancelled'] }}</td>
                        <td class="text-left">{{ $row['stage_breakdown'] }}</td>
                        <td class="text-center" style="font-weight: 700;">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">
                            {{ __('academic.reports_final_level.final_thesis_student_recap.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (! empty($report['rows']))
                <tfoot>
                    <tr style="background: #F4F4F5; font-weight: 700;">
                        <td colspan="3" class="text-right">{{ __('academic.reports_final_level.final_thesis_student_recap.total_label') }}</td>
                        <td class="text-center">{{ $report['totals']['active'] }}</td>
                        <td class="text-center">{{ $report['totals']['completed'] }}</td>
                        <td class="text-center">{{ $report['totals']['failed'] }}</td>
                        <td class="text-center">{{ $report['totals']['cancelled'] }}</td>
                        <td class="text-center">-</td>
                        <td class="text-center">{{ $report['totals']['total'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
