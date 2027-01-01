@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .scores-title {
            text-align: center;
            font-size: 11.5px;
            font-weight: 700;
            margin: 4px 0 2px 0;
        }

        .scores-subtitle {
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .scores-table {
            table-layout: fixed;
            width: 100%;
        }

        .scores-table th,
        .scores-table td {
            font-size: 7px;
            padding: 2.5px 3px;
            line-height: 1.25;
            word-wrap: break-word;
            vertical-align: top;
        }

        .scores-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Daftar Laporan Nilai Uji Tugas Akhir (rep-nilaiujiskripsi, 16 leaf cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="scores-title">{{ $report['heading'] }}</h1>
        <p class="scores-subtitle">{{ $report['unit_upper'] }}</p>

        <table class="meta-table">
            <tr>
                <td style="width: 8%; font-weight: 700; font-size: 8.5px;">{{ __('academic_reports.thesis_exam_scores.meta.unit') }}</td>
                <td style="font-size: 8.5px;">: {{ $report['unit_label'] }}</td>
            </tr>
        </table>

        <table class="report-table scores-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 2.5%;">{{ __('academic_reports.thesis_exam_scores.columns.no') }}</th>
                    <th rowspan="2" style="width: 6.5%;">{{ __('academic_reports.thesis_exam_scores.columns.nim') }}</th>
                    <th rowspan="2" style="width: 8.5%;">{{ __('academic_reports.thesis_exam_scores.columns.name') }}</th>
                    <th rowspan="2" style="width: 7.5%;">{{ __('academic_reports.thesis_exam_scores.columns.study_program') }}</th>
                    <th rowspan="2" style="width: 6%;">{{ __('academic_reports.thesis_exam_scores.columns.stage') }}</th>
                    <th rowspan="2" style="width: 14%;">{{ __('academic_reports.thesis_exam_scores.columns.title') }}</th>
                    <th rowspan="2" style="width: 5.5%;">{{ __('academic_reports.thesis_exam_scores.columns.exam_attempt') }}</th>
                    <th rowspan="2" style="width: 5.5%;">{{ __('academic_reports.thesis_exam_scores.columns.advising_period') }}</th>
                    <th colspan="2" style="width: 14.5%;">{{ __('academic_reports.thesis_exam_scores.columns.examiners_group') }}</th>
                    <th colspan="2" style="width: 14.5%;">{{ __('academic_reports.thesis_exam_scores.columns.supervisors_group') }}</th>
                    <th rowspan="2" style="width: 4%;">{{ __('academic_reports.thesis_exam_scores.columns.final_score') }}</th>
                    <th rowspan="2" style="width: 3%;">{{ __('academic_reports.thesis_exam_scores.columns.grade_letter') }}</th>
                    <th rowspan="2" style="width: 4.5%;">{{ __('academic_reports.thesis_exam_scores.columns.passed') }}</th>
                    <th rowspan="2" style="width: 3.5%;">{{ __('academic_reports.thesis_exam_scores.columns.postponed') }}</th>
                </tr>
                <tr>
                    <th style="width: 10.5%;">{{ __('academic_reports.thesis_exam_scores.columns.examiner_name') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.thesis_exam_scores.columns.score') }}</th>
                    <th style="width: 10.5%;">{{ __('academic_reports.thesis_exam_scores.columns.supervisor_name') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.thesis_exam_scores.columns.score') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['entries'] as $entry)
                    @foreach ($entry['sub_rows'] as $subRow)
                        <tr>
                            @if ($subRow['is_first_row'])
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['no'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['nim'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-left">{{ $entry['name'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-left">{{ $entry['study_program_label'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['stage_label'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-left">{{ $entry['title'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['exam_attempt_label'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['advising_period_code'] }}</td>
                            @endif

                            <td class="text-left">{{ $subRow['examiner_name'] }}</td>
                            <td class="text-right">{{ $subRow['examiner_score_label'] }}</td>
                            <td class="text-left">{{ $subRow['supervisor_label'] }}</td>
                            <td class="text-right">{{ $subRow['supervisor_score_label'] }}</td>

                            @if ($subRow['is_first_row'])
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-right">{{ $entry['final_score_label'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['grade_letter'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['passed_label'] }}</td>
                                <td rowspan="{{ $subRow['row_span'] }}" class="text-center">{{ $entry['postponed_label'] }}</td>
                            @endif
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="16" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_exam_scores.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
