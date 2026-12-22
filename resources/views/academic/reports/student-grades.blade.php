@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Nilai Mahasiswa (Student Grades) report; logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.academic_period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.lecture_system') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['lecture_system'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.monitoring.lectures.filters.work_unit') }}</td>
                <td colspan="3">: {{ $report['meta']['unit'] }}</td>
            </tr>
        </table>

        <div class="notice-box">{{ $report['empty_grades_notice'] }}</div>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('class_batch.number') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports.common.columns.course_code') }}</th>
                    <th class="text-left">{{ __('academic.reports.common.columns.course_name') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.common.columns.class') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('academic.reports.common.columns.lecturers') }}</th>
                    <th style="width: 10%;">{{ __('academic.reports.common.columns.nim') }}</th>
                    <th class="text-left" style="width: 16%;">{{ __('academic.reports.common.columns.student_name') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.common.columns.numeric_score') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.common.columns.grade_letter') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.common.columns.grade_point') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['number'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td>{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td>{{ $row['lecturers'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td>{{ $row['student_name'] }}</td>
                        <td class="text-center">{{ $row['numeric_score'] }}</td>
                        <td class="text-center">{{ $row['grade_letter'] }}</td>
                        <td class="text-center">{{ $row['grade_point'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 12px;">
                            {{ __('academic.reports.common.empty_classes') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
