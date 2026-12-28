@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan SKKM Mahasiswa (rep-skkm); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('kemahasiswaan_reports.skkm.fields.unit') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('kemahasiswaan_reports.skkm.fields.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['academic_period'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.skkm.fields.activity_type') }}</td>
                <td>: {{ $report['meta']['activity_type'] }}</td>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.skkm.fields.student_status') }}</td>
                <td>: {{ $report['meta']['student_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kemahasiswaan_reports.skkm.fields.student') }}</td>
                <td colspan="3">: {{ $report['meta']['student'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('kemahasiswaan_reports.skkm.columns.no') }}</th>
                    <th style="width: 10%;">{{ __('kemahasiswaan_reports.skkm.columns.nim') }}</th>
                    <th style="width: 16%;">{{ __('kemahasiswaan_reports.skkm.columns.student_name') }}</th>
                    <th style="width: 14%;">{{ __('kemahasiswaan_reports.skkm.columns.study_program') }}</th>
                    <th style="width: 6%;">{{ __('kemahasiswaan_reports.skkm.columns.entry_year') }}</th>
                    <th style="width: 8%;">{{ __('kemahasiswaan_reports.skkm.columns.student_status') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.skkm.columns.total_activities') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.skkm.columns.valid_activities') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.skkm.columns.total_points') }}</th>
                    <th style="width: 7%;">{{ __('kemahasiswaan_reports.skkm.columns.total_valid_points') }}</th>
                    <th style="width: 14%;">{{ __('kemahasiswaan_reports.skkm.columns.activities_summary') }}</th>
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
                        <td class="text-center">{{ $row['student_status_label'] }}</td>
                        <td class="text-center">{{ $row['total_activities'] }}</td>
                        <td class="text-center">{{ $row['valid_activities'] }}</td>
                        <td class="text-right">{{ $row['total_points'] }}</td>
                        <td class="text-right">{{ $row['total_valid_points'] }}</td>
                        <td class="text-left">{{ $row['activities_summary'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 10px;">
                            {{ __('kemahasiswaan_reports.skkm.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #F4F4F5; font-weight: 700;">
                    <td colspan="6" class="text-right">
                        {{ __('kemahasiswaan_reports.skkm.totals.total_students') }}: {{ $report['totals']['total_students'] }}
                        &nbsp;|&nbsp;
                        {{ __('kemahasiswaan_reports.common.grand_total') }}
                    </td>
                    <td class="text-center">{{ $report['totals']['grand_total_activities'] }}</td>
                    <td class="text-center">{{ $report['totals']['grand_total_valid_activities'] }}</td>
                    <td class="text-right">{{ $report['totals']['grand_total_points'] }}</td>
                    <td class="text-right">{{ $report['totals']['grand_total_valid_points'] }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        @if (! empty($report['is_single_student']) && ! empty($report['rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.no') }}</th>
                        <th style="width: 10%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.academic_period') }}</th>
                        <th style="width: 10%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.activity_type') }}</th>
                        <th style="width: 12%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.activity_group') }}</th>
                        <th style="width: 20%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.activity_name') }}</th>
                        <th style="width: 8%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.level') }}</th>
                        <th style="width: 8%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.rank') }}</th>
                        <th style="width: 10%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.date_range') }}</th>
                        <th style="width: 6%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.points') }}</th>
                        <th style="width: 7%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.validation_status') }}</th>
                        <th style="width: 5%;">{{ __('kemahasiswaan_reports.skkm.detail_columns.show_in_skpi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'][0]['activities'] as $activity)
                        <tr>
                            <td class="text-center">{{ $activity['no'] }}</td>
                            <td class="text-center">{{ $activity['academic_period'] }}</td>
                            <td class="text-left">{{ $activity['activity_type'] }}</td>
                            <td class="text-left">{{ $activity['activity_group'] }}</td>
                            <td class="text-left">{{ $activity['activity_name'] }}</td>
                            <td class="text-center">{{ $activity['level'] }}</td>
                            <td class="text-center">{{ $activity['rank'] }}</td>
                            <td class="text-center">{{ $activity['date_range'] }}</td>
                            <td class="text-right">{{ $activity['points'] }}</td>
                            <td class="text-center">{{ $activity['validation_label'] }}</td>
                            <td class="text-center">{{ $activity['show_in_skpi_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center" style="padding: 10px;">
                                {{ __('kemahasiswaan_reports.skkm.empty_activities') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
