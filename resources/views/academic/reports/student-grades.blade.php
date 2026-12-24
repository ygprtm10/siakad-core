@extends('academic.reports._layout')

@section('content')
    <!-- Printable LAPORAN DAFTAR NILAI MAHASISWA (rep-nilaimhs); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div style="text-align: center; margin: 6px 0 12px 0;">
                <h1 class="report-title" style="margin: 0 0 2px 0;">{{ $report['title'] }}</h1>
                <div style="font-size: 11px; font-weight: 600;">
                    {{ __('academic.reports.lecture_grades.program_prefix', ['program' => $class['program_title']]) }}
                </div>
                <div style="font-size: 10.5px;">
                    {{ __('academic.reports.lecture_grades.period_prefix', ['period' => $class['period']]) }}
                </div>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 600;">{{ __('academic.reports.student_grades.meta.course') }}</td>
                    <td style="width: 40%;">: {{ $class['course_label'] }}</td>
                    <td style="width: 16%; font-weight: 600;">{{ __('academic.reports.student_grades.meta.class_name') }}</td>
                    <td style="width: 28%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports.student_grades.meta.lecturers') }}</td>
                    <td>: {{ $class['lecturers'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.reports.student_grades.meta.lecture_system') }}</td>
                    <td>: {{ $class['lecture_system'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('academic.reports.student_grades.columns.no') }}</th>
                        <th style="width: 15%;">{{ __('academic.reports.student_grades.columns.nim') }}</th>
                        <th class="text-left" style="width: 34%;">{{ __('academic.reports.student_grades.columns.name') }}</th>
                        <th style="width: 10%;">{{ __('academic.reports.student_grades.columns.score') }}</th>
                        <th style="width: 11%;">{{ __('academic.reports.student_grades.columns.grade_point') }}</th>
                        <th style="width: 11%;">{{ __('academic.reports.student_grades.columns.grade_letter') }}</th>
                        <th class="text-left">{{ __('academic.reports.student_grades.columns.notes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($class['students'] as $student)
                        <tr>
                            <td class="text-center">{{ $student['no'] }}</td>
                            <td class="text-center" style="font-family: monospace;">{{ $student['nim'] }}</td>
                            <td class="text-left">{{ $student['name'] }}</td>
                            <td class="text-center">{{ $student['score'] }}</td>
                            <td class="text-center">{{ $student['grade_point'] }}</td>
                            <td class="text-center" style="font-weight: 600;">{{ $student['grade_letter'] }}</td>
                            <td class="text-left">{{ $student['notes'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 12px;">
                                {{ $report['empty_grades_notice'] }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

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
