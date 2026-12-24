@extends('academic.reports._layout')

@section('content')
    <!-- Printable REKAP PRESENSI DOSEN (rep-rekapabsendosen); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.study_program') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['study_program'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.course') }}</td>
                <td>: {{ $report['meta']['course'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.class_name') }}</td>
                <td>: {{ $report['meta']['class_name'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.lecture_dates') }}</td>
                <td>: {{ $report['meta']['lecture_dates'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.credits') }}</td>
                <td>: {{ $report['meta']['credits'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic.class_data.class_attendance.reports.columns.no') }}</th>
                    <th style="width: 22%;">{{ __('academic.class_data.class_attendance.reports.columns.nip') }}</th>
                    <th class="text-left">{{ __('academic.class_data.class_attendance.reports.columns.name') }}</th>
                    <th style="width: 10%;">{{ __('academic.class_data.class_attendance.reports.columns.absent') }}</th>
                    <th style="width: 10%;">{{ __('academic.class_data.class_attendance.reports.columns.present') }}</th>
                    <th style="width: 12%;">%</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['absent'] }}</td>
                        <td class="text-center">{{ $row['present'] }}</td>
                        <td class="text-right">{{ $row['percentage'] }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">
                            {{ __('academic.class_data.class_attendance.empty.lecturers') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="font-size: 9.5px; margin-bottom: 12px;">
            <div>{{ __('academic.class_data.class_attendance.reports.legend.absent') }}</div>
            <div>{{ __('academic.class_data.class_attendance.reports.legend.present') }}</div>
        </div>

        <table class="signature-table">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%;">
                    <div>{{ $report['signatory']['date_label'] }}</div>
                    <div>{{ $report['signatory']['title'] }}</div>
                    <div style="height: 50px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $report['signatory']['name'] }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
