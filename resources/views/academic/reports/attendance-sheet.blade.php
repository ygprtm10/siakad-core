@extends('academic.reports._layout')

@section('content')
    <!-- Printable Daftar Hadir (Attendance Sheet) report; logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.academic_period') }}</td>
                    <td style="width: 36%;">: {{ $class['period'] }}</td>
                    <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.name') }}</td>
                    <td style="width: 36%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.study_program') }}</td>
                    <td>: {{ $class['study_program'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.lecturer') }}</td>
                    <td>: {{ $class['lecturers'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.course') }}</td>
                    <td>: {{ $class['course'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.columns.weekly_schedules') }}</td>
                    <td>: {{ $class['schedule'] }}</td>
                </tr>
            </table>

            <div class="notice-box">{{ $report['no_enrollment_notice'] }}</div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 4%;">{{ __('class_batch.number') }}</th>
                        <th rowspan="2" style="width: 12%;">{{ __('academic.reports.common.columns.nim') }}</th>
                        <th rowspan="2" class="text-left" style="width: 22%;">{{ __('academic.reports.common.columns.student_name') }}</th>
                        <th colspan="{{ $class['meeting_count'] }}">{{ __('academic.reports.attendance_sheet.columns.meetings_header') }}</th>
                        <th rowspan="2" style="width: 5%;">{{ __('academic.reports.attendance_sheet.columns.total_short') }}</th>
                        <th rowspan="2" style="width: 5%;">%</th>
                        <th rowspan="2" style="width: 10%;">{{ __('academic.reports.attendance_sheet.columns.notes') }}</th>
                    </tr>
                    <tr>
                        @foreach ($class['meeting_numbers'] as $num)
                            <th style="width: 2.6%;">{{ $num }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($class['blank_rows'] as $rowNumber)
                        <tr>
                            <td class="text-center" style="height: 22px;">{{ $rowNumber }}</td>
                            <td></td>
                            <td></td>
                            @foreach ($class['meeting_numbers'] as $num)
                                <td></td>
                            @endforeach
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($report['use_approval'])
                <table class="signature-table">
                    <tr>
                        <td style="width: 60%;"></td>
                        <td style="width: 40%;">
                            <div>{{ $report['print_date_label'] }}</div>
                            <div>{{ __('academic.reports.attendance_sheet.approval_title') }}</div>
                            <div style="height: 48px;"></div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $class['primary_lecturer_name'] }}</div>
                            <div>NIP/NIDN: {{ $class['primary_lecturer_nip'] }}</div>
                        </td>
                    </tr>
                </table>
            @endif

            <div class="footer-meta">
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['title'] }}</h1>
            <div class="notice-box">{{ __('academic.reports.common.empty_classes') }}</div>
        </div>
    @endforelse
@endsection
