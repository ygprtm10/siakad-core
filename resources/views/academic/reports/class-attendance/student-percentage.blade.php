@extends('academic.reports._layout')

@section('content')
    <!-- Printable LAPORAN PERSENTASE PRESENSI MAHASISWA (rep-prosentaseabs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.period') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.study_program') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['study_program'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.course') }}</td>
                <td>: {{ $report['meta']['course'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.class_name') }}</td>
                <td>: {{ $report['meta']['class_name'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.lecturers') }}</td>
                <td>: {{ $report['meta']['lecturers'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.credits') }}</td>
                <td>: {{ $report['meta']['credits'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">{{ __('academic.class_data.class_attendance.reports.columns.no') }}</th>
                    <th rowspan="2" style="width: 11%;">{{ __('academic.class_data.class_attendance.reports.columns.nim') }}</th>
                    <th rowspan="2" class="text-left" style="width: 21%;">{{ __('academic.class_data.class_attendance.reports.columns.name') }}</th>
                    <th rowspan="2" style="width: 10%;">{{ __('academic.class_data.class_attendance.reports.columns.class_group') }}</th>
                    <th rowspan="2" style="width: 7%;">{{ __('academic.class_data.class_attendance.reports.columns.meetings') }}</th>
                    <th colspan="4">{{ __('academic.class_data.class_attendance.reports.columns.valid_group') }}</th>
                    <th colspan="4">{{ __('academic.class_data.class_attendance.reports.columns.invalid_group') }}</th>
                    <th rowspan="2" style="width: 8%;">{{ __('academic.class_data.class_attendance.reports.columns.percentage') }}</th>
                </tr>
                <tr>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.absent') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.present') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.excused') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.sick') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.absent') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.present') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.excused') }}</th>
                    <th style="width: 4.5%;">{{ __('academic.class_data.class_attendance.reports.columns.sick') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="14" style="font-weight: 700; background: #F4F4F5;">
                        {{ __('academic.class_data.class_attendance.reports.regular_participants') }}
                    </td>
                </tr>

                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['class_group'] }}</td>
                        <td class="text-center">{{ $row['meetings_total'] }}</td>
                        <td class="text-center">{{ $row['valid_absent'] }}</td>
                        <td class="text-center">{{ $row['valid_present'] }}</td>
                        <td class="text-center">{{ $row['valid_excused'] }}</td>
                        <td class="text-center">{{ $row['valid_sick'] }}</td>
                        <td class="text-center">{{ $row['invalid_absent'] }}</td>
                        <td class="text-center">{{ $row['invalid_present'] }}</td>
                        <td class="text-center">{{ $row['invalid_excused'] }}</td>
                        <td class="text-center">{{ $row['invalid_sick'] }}</td>
                        <td class="text-right" style="font-weight: 600;">{{ $row['percentage'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="text-center">
                            {{ __('academic.class_data.class_attendance.empty.students') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="signature-table">
            <tr>
                <td style="width: 65%;"></td>
                <td style="width: 35%;">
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
