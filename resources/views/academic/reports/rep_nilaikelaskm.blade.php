@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Nilai per Kelas Kampus Berdampak (rep-nilaikelaskm); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_class.fields.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['academic_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_class.fields.unit') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['unit'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_class.fields.km_class') }}</td>
                <td>: {{ $report['meta']['km_class'] }}</td>
                <td style="font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_class.fields.pass_status') }}</td>
                <td>: {{ $report['meta']['pass_status'] }}</td>
            </tr>
        </table>

        @forelse ($report['classes'] as $classBlock)
            <div style="margin-top: 10px; margin-bottom: 14px;">
                <table class="meta-table" style="margin-bottom: 4px;">
                    <tr>
                        <td style="width: 15%; font-weight: 700;">{{ __('kampus_berdampak.reports.grades_by_class.summary.course') }}</td>
                        <td style="width: 35%;">: {{ $classBlock['course_code'] }} — {{ $classBlock['course_name'] }} ({{ $classBlock['credits'] }} SKS)</td>
                        <td style="width: 16%; font-weight: 700;">{{ __('kampus_berdampak.reports.grades_by_class.summary.class_name') }}</td>
                        <td style="width: 34%;">: {{ $classBlock['class_name'] }} ({{ $classBlock['period'] }})</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('kampus_berdampak.reports.grades_by_class.summary.study_program') }}</td>
                        <td>: {{ $classBlock['study_program'] }}</td>
                        <td style="font-weight: 700;">{{ __('kampus_berdampak.reports.grades_by_class.summary.lecturers') }}</td>
                        <td>: {{ $classBlock['lecturers'] }}</td>
                    </tr>
                </table>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.no') }}</th>
                            <th style="width: 12%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.nim') }}</th>
                            <th style="width: 20%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.student_name') }}</th>
                            <th style="width: 20%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.origin_university') }}</th>
                            <th style="width: 16%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.origin_study_program') }}</th>
                            <th style="width: 8%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.numeric_score') }}</th>
                            <th style="width: 6%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.letter_grade') }}</th>
                            <th style="width: 6%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.grade_point') }}</th>
                            <th style="width: 8%;">{{ __('kampus_berdampak.reports.grades_by_class.columns.is_passed') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classBlock['rows'] as $row)
                            <tr>
                                <td class="text-center">{{ $row['no'] }}</td>
                                <td class="text-center">{{ $row['nim'] }}</td>
                                <td class="text-left">{{ $row['student_name'] }}</td>
                                <td class="text-left">{{ $row['origin_university'] }}</td>
                                <td class="text-left">{{ $row['origin_study_program'] }}</td>
                                <td class="text-center">{{ $row['numeric_score'] }}</td>
                                <td class="text-center">{{ $row['letter_grade'] }}</td>
                                <td class="text-center">{{ $row['grade_point'] }}</td>
                                <td class="text-center">{{ $row['status_label'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center">{{ __('kampus_berdampak.reports.grades_by_class.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: #F4F4F5; font-weight: 700;">
                            <td colspan="5" class="text-right">
                                {{ __('kampus_berdampak.reports.grades_by_class.summary.total_participants') }}: {{ $classBlock['total_participants'] }}
                                &nbsp;|&nbsp;
                                {{ __('kampus_berdampak.reports.grades_by_class.summary.passed_count') }}: {{ $classBlock['passed_count'] }}
                                &nbsp;|&nbsp;
                                {{ __('kampus_berdampak.reports.grades_by_class.summary.failed_count') }}: {{ $classBlock['failed_count'] }}
                            </td>
                            <td class="text-center">{{ $classBlock['average_score'] }}</td>
                            <td colspan="3" class="text-left">{{ __('kampus_berdampak.reports.grades_by_class.summary.average_score') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @empty
            <div class="notice-box text-center">
                {{ __('kampus_berdampak.reports.grades_by_class.empty') }}
            </div>
        @endforelse

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
