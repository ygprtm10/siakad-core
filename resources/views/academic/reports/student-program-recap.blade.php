@extends('academic.reports._layout')

@section('content')
    <!-- Printable Rekap Mahasiswa per Prodi report (rep-rekapmhsprodi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.reports.student_program_recap.fields.period') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.reports.student_program_recap.fields.admission_wave') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['wave'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports.student_program_recap.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports.student_program_recap.fields.admission_track') }}</td>
                <td>: {{ $report['meta']['track'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports.student_program_recap.fields.lecture_system') }}</td>
                <td colspan="3">: {{ $report['meta']['lecture_system'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic.reports.admin_reports.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports.admin_reports.columns.program_code') }}</th>
                    <th>{{ __('academic.reports.admin_reports.columns.study_program') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports.admin_reports.columns.lecture_system') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports.admin_reports.columns.entry_year') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.statuses.active') }}</th>
                    <th style="width: 8%;">{{ __('academic.administrasi.semester_status.statuses.inactive') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.statuses.leave') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.statuses.graduated') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.admin_reports.columns.other') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.admin_reports.columns.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['program_code'] }}</td>
                        <td class="text-left">{{ $row['program_name'] }}</td>
                        <td class="text-center">{{ $row['lecture_system'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-right">{{ $row['active'] }}</td>
                        <td class="text-right">{{ $row['inactive'] }}</td>
                        <td class="text-right">{{ $row['leave'] }}</td>
                        <td class="text-right">{{ $row['graduated'] }}</td>
                        <td class="text-right">{{ $row['other'] }}</td>
                        <td class="text-right" style="font-weight: 700;">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">
                            {{ __('academic.reports.admin_reports.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($report['rows']) > 0)
                <tfoot>
                    <tr style="background: #E6F2F8; font-weight: 700;">
                        <td colspan="5" class="text-right">{{ __('academic.reports.admin_reports.total_label') }}</td>
                        <td class="text-right">{{ $report['totals']['active'] }}</td>
                        <td class="text-right">{{ $report['totals']['inactive'] }}</td>
                        <td class="text-right">{{ $report['totals']['leave'] }}</td>
                        <td class="text-right">{{ $report['totals']['graduated'] }}</td>
                        <td class="text-right">{{ $report['totals']['other'] }}</td>
                        <td class="text-right">{{ $report['totals']['total'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
