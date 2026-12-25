@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Nilai Uji Tugas Akhir (rep-nilaiujiskripsi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_grades.fields.unit') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_grades.fields.stage') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['stage'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_grades.fields.start_period') }}</td>
                <td>: {{ $report['meta']['start_period'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_grades.fields.status') }}</td>
                <td>: {{ $report['meta']['status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_grades.fields.entry_period') }}</td>
                <td colspan="3">: {{ $report['meta']['entry_period'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.nim') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.student_name') }}</th>
                    <th style="width: 11%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.study_program') }}</th>
                    <th style="width: 20%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.title') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.stage') }}</th>
                    <th style="width: 11%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.advisors') }}</th>
                    <th style="width: 10%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.examiners') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.numeric_score') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.grade_letter') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports_final_level.final_thesis_exam_grades.columns.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-left">{{ $row['title'] }}</td>
                        <td class="text-left">{{ $row['stage'] }}</td>
                        <td class="text-left">
                            @forelse ($row['advisor_lines'] as $line)
                                <div>{{ $line }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="text-left">
                            @forelse ($row['examiner_lines'] as $line)
                                <div>{{ $line }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="text-center">{{ $row['final_score'] }}</td>
                        <td class="text-center" style="font-weight: 700;">{{ $row['grade_letter'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">
                            {{ __('academic.reports_final_level.final_thesis_exam_grades.empty') }}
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
