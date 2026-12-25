@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Jadwal Ujian Tugas Akhir (rep-jadwalujita); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.fields.unit') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.fields.date_range') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['date_range'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.exam_date') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.exam_time') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.room') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.nim') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.student_name') }}</th>
                    <th style="width: 11%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.study_program') }}</th>
                    <th style="width: 17%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.title') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.stage') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.advisors') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports_final_level.final_thesis_exam_schedules.columns.examiners') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center" style="white-space: nowrap;">{{ $row['exam_date'] }}</td>
                        <td class="text-center" style="white-space: nowrap;">{{ $row['exam_time'] }}</td>
                        <td class="text-left">{{ $row['room'] }}</td>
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
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">
                            {{ __('academic.reports_final_level.final_thesis_exam_schedules.empty') }}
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
