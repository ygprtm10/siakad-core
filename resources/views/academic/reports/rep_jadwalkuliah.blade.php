@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .schedule-table th,
        .schedule-table td {
            font-size: 9px;
            padding: 4px 5px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Jadwal Kuliah Semester Ini (rep-jadwalkuliah); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.nim') }}</td>
                    <td style="width: 34%;">: {{ $student['nim'] }}</td>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.study_program') }}</td>
                    <td style="width: 34%;">: {{ $student['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.name') }}</td>
                    <td>: {{ $student['name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.entry_year') }}</td>
                    <td>: {{ $student['entry_year'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.period') }}</td>
                    <td>: {{ $student['period_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.curriculum') }}</td>
                    <td>: {{ $student['curriculum_year'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.faculty') }}</td>
                    <td>: {{ $student['faculty_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.semester_schedule.meta.semester') }}</td>
                    <td>: {{ $student['semester'] }}</td>
                </tr>
            </table>

            <table class="report-table schedule-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.semester_schedule.columns.no') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.semester_schedule.columns.day') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.semester_schedule.columns.date') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.semester_schedule.columns.start_time') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.semester_schedule.columns.end_time') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.semester_schedule.columns.meeting_type') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.semester_schedule.columns.learning_method') }}</th>
                        <th class="text-left" style="width: 22%;">{{ __('academic_reports.semester_schedule.columns.course') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.semester_schedule.columns.room') }}</th>
                        <th class="text-left" style="width: 14%;">{{ __('academic_reports.semester_schedule.columns.lecturer') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['day_name'] }}</td>
                            <td class="text-center">{{ $row['date_label'] }}</td>
                            <td class="text-center">{{ $row['start_time'] }}</td>
                            <td class="text-center">{{ $row['end_time'] }}</td>
                            <td class="text-center">{{ $row['meeting_type'] }}</td>
                            <td class="text-center">{{ $row['learning_method'] }}</td>
                            <td class="text-left">{{ $row['course_label'] }}</td>
                            <td class="text-center">{{ $row['room_name'] }}</td>
                            <td class="text-left">{{ $row['lecturer_name'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.semester_schedule.empty_rows') }}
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
            <div class="notice-box text-center">{{ __('academic_reports.semester_schedule.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
