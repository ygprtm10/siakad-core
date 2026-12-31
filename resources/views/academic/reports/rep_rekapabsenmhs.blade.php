@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .recap-table th,
        .recap-table td {
            border: 1px solid #18181B;
            padding: 3px 4px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .recap-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Rekap Presensi Mahasiswa (rep-rekapabsenmhs); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.period') }}</td>
                    <td style="width: 33%;">: {{ $class['period_label'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.study_program') }}</td>
                    <td style="width: 32%;">: {{ $class['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.course') }}</td>
                    <td>: {{ $class['course_code'] }} - {{ $class['course_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.sks') }}</td>
                    <td>: {{ $class['sks'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.class_name') }}</td>
                    <td>: {{ $class['class_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.semester') }}</td>
                    <td>: {{ $class['semester'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.lecturer') }}</td>
                    <td>: {{ $class['lecturer_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_recap.meta.meetings') }}</td>
                    <td>: {{ $class['meeting_total'] }}</td>
                </tr>
            </table>

            <table class="report-table recap-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 4.5%;">{{ __('academic_reports.attendance_recap.columns.no') }}</th>
                        <th rowspan="2" style="width: 11.5%;">{{ __('academic_reports.attendance_recap.columns.nim') }}</th>
                        <th rowspan="2" class="text-left" style="width: 22%;">{{ __('academic_reports.attendance_recap.columns.name') }}</th>
                        <th rowspan="2" style="width: 8%;">{{ __('academic_reports.attendance_recap.columns.cohort') }}</th>
                        <th rowspan="2" style="width: 8%;">{{ __('academic_reports.attendance_recap.columns.meetings') }}</th>
                        <th colspan="4" style="width: 17%;">{{ __('academic_reports.attendance_recap.columns.valid') }}</th>
                        <th colspan="4" style="width: 17%;">{{ __('academic_reports.attendance_recap.columns.invalid') }}</th>
                        <th rowspan="2" style="width: 12%;">{{ __('academic_reports.attendance_recap.columns.percentage') }}</th>
                    </tr>
                    <tr>
                        <th>{{ __('academic_reports.attendance_recap.columns.a') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.h') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.i') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.s') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.a') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.h') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.i') }}</th>
                        <th>{{ __('academic_reports.attendance_recap.columns.s') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($class['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['cohort'] }}</td>
                            <td class="text-center">{{ $row['meeting_total'] }}</td>
                            <td class="text-center">{{ $row['valid_a'] }}</td>
                            <td class="text-center">{{ $row['valid_h'] }}</td>
                            <td class="text-center">{{ $row['valid_i'] }}</td>
                            <td class="text-center">{{ $row['valid_s'] }}</td>
                            <td class="text-center">{{ $row['invalid_a'] }}</td>
                            <td class="text-center">{{ $row['invalid_h'] }}</td>
                            <td class="text-center">{{ $row['invalid_i'] }}</td>
                            <td class="text-center">{{ $row['invalid_s'] }}</td>
                            <td class="text-center" style="font-weight: 600;">{{ $row['attendance_pct'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.attendance_recap.empty_students') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.attendance_recap.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
