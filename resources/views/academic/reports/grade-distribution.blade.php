@extends('academic.reports._layout')

@section('content')
    <!-- Printable Distribusi Nilai (Grade Distribution) report; logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.academic_period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.monitoring.lectures.filters.work_unit') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['unit'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('class_batch.number') }}</th>
                    <th class="text-left" style="width: 16%;">{{ __('academic.reports.common.columns.study_program') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports.common.columns.course_code') }}</th>
                    <th class="text-left">{{ __('academic.reports.common.columns.course_name') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports.common.columns.class') }}</th>
                    <th class="text-left" style="width: 16%;">{{ __('academic.reports.common.columns.lecturers') }}</th>
                    <th style="width: 5%;">{{ __('academic.class_data.lecture_classes.columns.enrolled') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports.grade_distribution.columns.filled') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports.grade_distribution.columns.locked') }}</th>
                    @foreach ($report['grade_letters'] as $letter)
                        <th style="width: 4%;">{{ $letter }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['number'] }}</td>
                        <td>{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td>{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td>{{ $row['lecturers'] }}</td>
                        <td class="text-center">{{ $row['enrolled'] }}</td>
                        <td class="text-center">{{ $row['filled'] }}</td>
                        <td class="text-center">{{ $row['locked'] }}</td>
                        @foreach ($report['grade_letters'] as $letter)
                            <td class="text-center">{{ $row['counts'][$letter] ?? 0 }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 9 + count($report['grade_letters']) }}" class="text-center" style="padding: 12px;">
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
