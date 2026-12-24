@extends('academic.reports._layout')

@section('content')
    <!-- Printable Rekap Status Akademik Mahasiswa report (rep-statusmhs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.reports.student_academic_status.fields.unit') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.reports.student_academic_status.fields.entry_year') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['entry_year'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports.student_academic_status.fields.period') }}</td>
                <td>: {{ $report['meta']['period'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports.student_academic_status.fields.status') }}</td>
                <td>: {{ $report['meta']['status'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic.reports.admin_reports.columns.no') }}</th>
                    <th>{{ __('academic.reports.admin_reports.columns.study_program') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.matrix.columns.belum_ada') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.statuses.active') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.statuses.inactive') }}</th>
                    <th style="width: 6%;">{{ __('academic.administrasi.semester_status.statuses.leave') }}</th>
                    <th style="width: 8%;">{{ __('academic.administrasi.semester_status.statuses.double_degree') }}</th>
                    <th style="width: 9%;">{{ __('academic.administrasi.semester_status.statuses.impactful_campus') }}</th>
                    <th style="width: 7%;">{{ __('academic.administrasi.semester_status.statuses.dropout') }}</th>
                    <th style="width: 6%;">{{ __('academic.administrasi.semester_status.statuses.withdrawn') }}</th>
                    <th style="width: 6%;">{{ __('academic.administrasi.semester_status.statuses.graduated') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.admin_reports.columns.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-right">{{ $row['belum_ada'] }}</td>
                        <td class="text-right">{{ $row['aktif'] }}</td>
                        <td class="text-right">{{ $row['non_aktif'] }}</td>
                        <td class="text-right">{{ $row['cuti'] }}</td>
                        <td class="text-right">{{ $row['double_degree'] }}</td>
                        <td class="text-right">{{ $row['kampus_berdampak'] }}</td>
                        <td class="text-right">{{ $row['drop_out'] }}</td>
                        <td class="text-right">{{ $row['keluar'] }}</td>
                        <td class="text-right">{{ $row['lulus'] }}</td>
                        <td class="text-right" style="font-weight: 700;">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center">
                            {{ __('academic.reports.admin_reports.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($report['rows']) > 0)
                <tfoot>
                    <tr style="background: #E6F2F8; font-weight: 700;">
                        <td colspan="2" class="text-right">{{ __('academic.reports.admin_reports.total_label') }}</td>
                        <td class="text-right">{{ $report['totals']['belum_ada'] }}</td>
                        <td class="text-right">{{ $report['totals']['aktif'] }}</td>
                        <td class="text-right">{{ $report['totals']['non_aktif'] }}</td>
                        <td class="text-right">{{ $report['totals']['cuti'] }}</td>
                        <td class="text-right">{{ $report['totals']['double_degree'] }}</td>
                        <td class="text-right">{{ $report['totals']['kampus_berdampak'] }}</td>
                        <td class="text-right">{{ $report['totals']['drop_out'] }}</td>
                        <td class="text-right">{{ $report['totals']['keluar'] }}</td>
                        <td class="text-right">{{ $report['totals']['lulus'] }}</td>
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
