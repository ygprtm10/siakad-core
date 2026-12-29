@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Nilai per Mahasiswa Kampus Berdampak (rep-nilaimhskm); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_student.fields.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['academic_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_student.fields.origin_university') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['origin_university'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_student.fields.origin_study_program') }}</td>
                <td>: {{ $report['meta']['origin_study_program'] }}</td>
                <td style="font-weight: 600;">{{ __('kampus_berdampak.reports.grades_by_student.fields.student') }}</td>
                <td>: {{ $report['meta']['student'] }}</td>
            </tr>
        </table>

        @forelse ($report['students'] as $student)
            <div style="margin-top: 10px; margin-bottom: 14px;">
                <table class="meta-table" style="margin-bottom: 4px;">
                    <tr>
                        <td style="width: 15%; font-weight: 700;">{{ __('kampus_berdampak.students.fields.nim') }}</td>
                        <td style="width: 35%;">: {{ $student['nim'] }} — {{ $student['name'] }}</td>
                        <td style="width: 18%; font-weight: 700;">{{ __('kampus_berdampak.students.fields.origin_university_name') }}</td>
                        <td style="width: 32%;">: {{ $student['origin_university'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('kampus_berdampak.students.fields.target_study_program') }}</td>
                        <td>: {{ $student['target_study_program'] }}</td>
                        <td style="font-weight: 700;">{{ __('kampus_berdampak.students.fields.origin_study_program_name') }}</td>
                        <td>: {{ $student['origin_study_program'] }}</td>
                    </tr>
                </table>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.no') }}</th>
                            <th style="width: 10%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.course_code') }}</th>
                            <th style="width: 28%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.course_name') }}</th>
                            <th style="width: 10%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.class_name') }}</th>
                            <th style="width: 6%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.credits') }}</th>
                            <th style="width: 9%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.numeric_score') }}</th>
                            <th style="width: 8%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.letter_grade') }}</th>
                            <th style="width: 7%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.grade_point') }}</th>
                            <th style="width: 8%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.weighted') }}</th>
                            <th style="width: 10%;">{{ __('kampus_berdampak.reports.grades_by_student.columns.is_passed') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($student['rows'] as $row)
                            <tr>
                                <td class="text-center">{{ $row['no'] }}</td>
                                <td class="text-center">{{ $row['course_code'] }}</td>
                                <td class="text-left">{{ $row['course_name'] }}</td>
                                <td class="text-center">{{ $row['class_name'] }}</td>
                                <td class="text-center">{{ $row['credits'] }}</td>
                                <td class="text-center">{{ $row['numeric_score'] }}</td>
                                <td class="text-center">{{ $row['letter_grade'] }}</td>
                                <td class="text-center">{{ $row['grade_point'] }}</td>
                                <td class="text-center">{{ $row['weighted'] }}</td>
                                <td class="text-center">{{ $row['status_label'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center">{{ __('kampus_berdampak.reports.grades_by_student.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: #F4F4F5; font-weight: 700;">
                            <td colspan="4" class="text-right">
                                {{ __('kampus_berdampak.reports.grades_by_student.summary.total_credits') }} / {{ __('kampus_berdampak.reports.grades_by_student.summary.ips') }}
                            </td>
                            <td class="text-center">{{ $student['total_credits'] }}</td>
                            <td colspan="3" class="text-right">{{ __('kampus_berdampak.reports.grades_by_student.summary.ips') }}: {{ $student['ips'] }}</td>
                            <td class="text-center">{{ $student['total_weighted'] }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @empty
            <div class="notice-box text-center">
                {{ __('kampus_berdampak.reports.grades_by_student.empty') }}
            </div>
        @endforelse

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
