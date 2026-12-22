@extends('academic.reports._layout')

@section('content')
    <!-- Printable Nilai Perkuliahan (Lecture Grades) report; logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.academic_period') }}</td>
                    <td style="width: 34%;">: {{ $class['period'] }}</td>
                    <td style="width: 16%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.name') }}</td>
                    <td style="width: 34%;">: {{ $class['class_name'] }} ({{ $class['student_class'] }})</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.study_program') }}</td>
                    <td>: {{ $class['study_program'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.columns.grade_locked') }}</td>
                    <td>: {{ $class['lock_label'] }} / {{ $class['publish_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.course') }}</td>
                    <td>: {{ $class['course'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.lecturer') }}</td>
                    <td>: {{ $class['lecturers'] }}</td>
                </tr>
            </table>

            @if (count($class['components']) > 0)
                <table class="report-table">
                    <thead>
                        <tr>
                            <th class="text-left">{{ __('academic.reports.lecture_grades.columns.component') }}</th>
                            <th style="width: 20%;">{{ __('academic.reports.lecture_grades.columns.weight') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($class['components'] as $component)
                            <tr>
                                <td>{{ $component['name'] }}</td>
                                <td class="text-center">{{ $component['weight'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('class_batch.number') }}</th>
                        <th style="width: 15%;">{{ __('academic.reports.common.columns.nim') }}</th>
                        <th class="text-left">{{ __('academic.reports.common.columns.student_name') }}</th>
                        <th style="width: 12%;">{{ __('academic.reports.common.columns.numeric_score') }}</th>
                        <th style="width: 10%;">{{ __('academic.reports.common.columns.grade_letter') }}</th>
                        <th style="width: 10%;">{{ __('academic.reports.common.columns.grade_point') }}</th>
                        <th style="width: 14%;">{{ __('academic.reports.lecture_grades.fields.pass_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($class['students'] as $student)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-center">{{ $student['nim'] }}</td>
                            <td>{{ $student['name'] }}</td>
                            <td class="text-center">{{ $student['numeric_score'] }}</td>
                            <td class="text-center">{{ $student['grade_letter'] }}</td>
                            <td class="text-center">{{ $student['grade_point'] }}</td>
                            <td class="text-center">{{ $student['pass_status'] }}</td>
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
