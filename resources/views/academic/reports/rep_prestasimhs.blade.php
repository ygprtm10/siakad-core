@extends('academic.reports._layout')

@section('content')
    <!-- Printable Rekap Prestasi Mahasiswa (rep-prestasimhs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('kemahasiswaan_reports.achievement_recap.fields.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['academic_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('kemahasiswaan_reports.achievement_recap.fields.activity_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['activity_type'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.achievement_recap.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.achievement_recap.fields.validation_status') }}</td>
                <td>: {{ $report['meta']['validation_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.achievement_recap.fields.student') }}</td>
                <td colspan="3">: {{ $report['meta']['student'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.nim') }}</th>
                    <th style="width: 11%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.student_name') }}</th>
                    <th style="width: 10%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.study_program') }}</th>
                    <th style="width: 8%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.academic_period') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.activity_type') }}</th>
                    <th style="width: 9%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.activity_group') }}</th>
                    <th style="width: 14%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.activity_name') }}</th>
                    <th style="width: 6%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.level') }}</th>
                    <th style="width: 6%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.rank') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.date_range') }}</th>
                    <th style="width: 4%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.points') }}</th>
                    <th style="width: 4%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.validation_status') }}</th>
                    <th style="width: 3%;">{{ __('kemahasiswaan_reports.achievement_recap.columns.show_in_skpi') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['academic_period'] }}</td>
                        <td class="text-left">{{ $row['activity_type'] }}</td>
                        <td class="text-left">{{ $row['activity_group'] }}</td>
                        <td class="text-left">{{ $row['activity_name'] }}</td>
                        <td class="text-center">{{ $row['level'] }}</td>
                        <td class="text-center">{{ $row['rank'] }}</td>
                        <td class="text-center">{{ $row['date_range'] }}</td>
                        <td class="text-right">{{ $row['points'] }}</td>
                        <td class="text-center">{{ $row['validation_label'] }}</td>
                        <td class="text-center">{{ $row['show_in_skpi_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="text-center" style="padding: 10px;">
                            {{ __('kemahasiswaan_reports.achievement_recap.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #F4F4F5; font-weight: 700;">
                    <td colspan="11" class="text-right">
                        {{ __('kemahasiswaan_reports.achievement_recap.totals.records') }}: {{ $report['totals']['total_records'] }}
                        &nbsp;|&nbsp;
                        {{ __('kemahasiswaan_reports.achievement_recap.totals.valid_points') }}: {{ $report['totals']['total_valid_points'] }}
                        &nbsp;|&nbsp;
                        {{ __('kemahasiswaan_reports.achievement_recap.totals.points') }}
                    </td>
                    <td class="text-right">{{ $report['totals']['total_points'] }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
