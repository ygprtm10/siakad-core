@extends('academic.reports._layout')

@section('content')
    <!-- Printable Kartu Rencana Studi (KRS) Mahasiswa Kampus Berdampak (rep-krsmahasiswakm); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('kampus_berdampak.students.fields.nim') }}</td>
                    <td style="width: 32%;">: {{ $student['nim'] }}</td>
                    <td style="width: 22%; font-weight: 700;">{{ __('kampus_berdampak.students.fields.origin_university_name') }}</td>
                    <td style="width: 28%;">: {{ $student['origin_university'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('kampus_berdampak.students.fields.name') }}</td>
                    <td>: {{ $student['student_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('kampus_berdampak.students.fields.origin_study_program_name') }}</td>
                    <td>: {{ $student['origin_study_program'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('kampus_berdampak.reports.student_krs.fields.academic_period') }}</td>
                    <td>: {{ $student['academic_period_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('kampus_berdampak.students.fields.target_study_program') }}</td>
                    <td>: {{ $student['target_study_program'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('kampus_berdampak.reports.student_krs.columns.no') }}</th>
                        <th style="width: 11%;">{{ __('kampus_berdampak.reports.student_krs.columns.course_code') }}</th>
                        <th style="width: 24%;">{{ __('kampus_berdampak.reports.student_krs.columns.course_name') }}</th>
                        <th style="width: 10%;">{{ __('kampus_berdampak.reports.student_krs.columns.class_name') }}</th>
                        <th style="width: 6%;">{{ __('kampus_berdampak.reports.student_krs.columns.credits') }}</th>
                        <th style="width: 22%;">{{ __('kampus_berdampak.reports.student_krs.columns.weekly_schedule') }}</th>
                        <th style="width: 22%;">{{ __('kampus_berdampak.reports.student_krs.columns.lecturers') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student['courses'] as $course)
                        <tr>
                            <td class="text-center">{{ $course['no'] }}</td>
                            <td class="text-center">{{ $course['course_code'] }}</td>
                            <td class="text-left">{{ $course['course_name'] }}</td>
                            <td class="text-center">{{ $course['class_name'] }}</td>
                            <td class="text-center">{{ $course['credits'] }}</td>
                            <td class="text-left">
                                @forelse ($course['weekly_schedule_lines'] as $line)
                                    <div>{{ $line }}</div>
                                @empty
                                    -
                                @endforelse
                            </td>
                            <td class="text-left">
                                @forelse ($course['lecturers_lines'] as $lecturerName)
                                    <div>{{ $lecturerName }}</div>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">{{ __('kampus_berdampak.reports.student_krs.empty_courses') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background: #F4F4F5; font-weight: 700;">
                        <td colspan="4" class="text-right">{{ __('kampus_berdampak.reports.student_krs.summary.total_credits') }}</td>
                        <td class="text-center">{{ $student['total_credits'] }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>

            <table class="signature-table">
                <tr>
                    <td style="width: 50%;">
                        <div>&nbsp;</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ __('kampus_berdampak.reports.student_krs.signatures.student') }}</div>
                        <div style="height: 54px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $student['student_name'] }}</div>
                        <div style="margin-top: 2px;">{{ __('kampus_berdampak.reports.student_krs.signatures.nim_prefix', ['nim' => $student['nim']]) }}</div>
                    </td>
                    <td style="width: 50%;">
                        <div>{{ $student['kaprodi']['date_label'] ?? '' }}</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ $student['kaprodi']['title'] ?? '' }}</div>
                        <div style="height: 54px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $student['kaprodi']['name'] ?? '' }}</div>
                        <div style="margin-top: 2px;">{{ $student['kaprodi']['id_label'] ?? '' }}</div>
                    </td>
                </tr>
            </table>

            <div class="footer-meta">
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 600;">{{ __('kampus_berdampak.reports.student_krs.fields.academic_period') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['academic_period'] }}</td>
                    <td style="width: 18%; font-weight: 600;">{{ __('kampus_berdampak.reports.student_krs.fields.origin_university') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['origin_university'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('kampus_berdampak.reports.student_krs.fields.origin_study_program') }}</td>
                    <td>: {{ $report['meta']['origin_study_program'] }}</td>
                    <td style="font-weight: 600;">{{ __('kampus_berdampak.reports.student_krs.fields.student') }}</td>
                    <td>: {{ $report['meta']['student'] }}</td>
                </tr>
            </table>

            <div class="notice-box text-center">
                {{ __('kampus_berdampak.reports.student_krs.empty') }}
            </div>

            <div class="footer-meta">
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
