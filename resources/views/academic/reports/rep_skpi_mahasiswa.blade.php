@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan SKPI Mahasiswa (rep-skpi-mahasiswa); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('kemahasiswaan_reports.skpi_list.fields.yudisium_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['yudisium_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('kemahasiswaan_reports.skpi_list.fields.entry_year') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['entry_year'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.skpi_list.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.skpi_list.fields.student') }}</td>
                <td>: {{ $report['meta']['student'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('kemahasiswaan_reports.skpi_list.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('kemahasiswaan_reports.skpi_list.columns.nim') }}</th>
                    <th style="width: 12%;">{{ __('kemahasiswaan_reports.skpi_list.columns.student_name') }}</th>
                    <th style="width: 11%;">{{ __('kemahasiswaan_reports.skpi_list.columns.study_program') }}</th>
                    <th style="width: 5%;">{{ __('kemahasiswaan_reports.skpi_list.columns.entry_year') }}</th>
                    <th style="width: 9%;">{{ __('kemahasiswaan_reports.skpi_list.columns.yudisium_period') }}</th>
                    <th style="width: 11%;">{{ __('kemahasiswaan_reports.skpi_list.columns.skpi_number') }}</th>
                    <th style="width: 9%;">{{ __('kemahasiswaan_reports.skpi_list.columns.diploma_number') }}</th>
                    <th style="width: 5%;">{{ __('kemahasiswaan_reports.skpi_list.columns.total_valid_points') }}</th>
                    <th style="width: 5%;">{{ __('kemahasiswaan_reports.skpi_list.columns.skpi_activities_count') }}</th>
                    <th style="width: 15%;">{{ __('kemahasiswaan_reports.skpi_list.columns.skpi_activities_summary') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.skpi_list.columns.skpi_status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center">{{ $row['yudisium_period'] }}</td>
                        <td class="text-left">{{ $row['skpi_number'] }}</td>
                        <td class="text-left">{{ $row['diploma_number'] }}</td>
                        <td class="text-right">{{ $row['total_valid_points'] }}</td>
                        <td class="text-center">{{ $row['skpi_activities_count'] }}</td>
                        <td class="text-left">{{ $row['skpi_activities_summary'] }}</td>
                        <td class="text-center">{{ $row['skpi_status_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 10px;">
                            {{ __('kemahasiswaan_reports.skpi_list.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #F4F4F5; font-weight: 700;">
                    <td colspan="8" class="text-right">
                        {{ __('kemahasiswaan_reports.skpi_list.summary.total_students') }}: {{ $report['summary']['total_students'] }}
                        &nbsp;|&nbsp;
                        {{ __('kemahasiswaan_reports.skpi_list.summary.issued_count') }}: {{ $report['summary']['issued_count'] }}
                        &nbsp;|&nbsp;
                        {{ __('kemahasiswaan_reports.skpi_list.summary.ready_count') }}: {{ $report['summary']['ready_count'] }}
                    </td>
                    <td class="text-right">{{ $report['summary']['total_valid_points'] }}</td>
                    <td class="text-center">{{ $report['summary']['total_skpi_activities'] }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
