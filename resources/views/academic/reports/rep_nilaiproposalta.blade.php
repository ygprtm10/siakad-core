@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 10px 14px;
            font-size: 10.5px;
            font-weight: 600;
            text-align: center;
            margin: 10px 0 12px 0;
        }

        .proposal-scores-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-size: 9px;
        }

        .proposal-scores-table td {
            font-size: 8.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Nilai Uji Proposal Tugas Akhir (rep-nilaiproposalta, 8 leaf cols with pre-computed sub_rows rowspan); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title" style="text-transform: none;">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.proposal_exam_scores.meta.unit') }}</td>
                <td>: {{ $report['meta']['unit_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.proposal_exam_scores.meta.cohort') }}</td>
                <td>: {{ $report['meta']['cohort_label'] }}</td>
            </tr>
        </table>

        @if (! $report['has_data'])
            <div class="warning-banner">
                {{ __('academic_reports.proposal_exam_scores.empty') }}
            </div>
        @endif

        <table class="report-table proposal-scores-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">{{ __('academic_reports.proposal_exam_scores.columns.no') }}</th>
                    <th rowspan="2" style="width: 10%;">{{ __('academic_reports.proposal_exam_scores.columns.nim') }}</th>
                    <th rowspan="2" style="width: 14%;">{{ __('academic_reports.proposal_exam_scores.columns.name') }}</th>
                    <th rowspan="2" style="width: 24%;">{{ __('academic_reports.proposal_exam_scores.columns.title') }}</th>
                    <th colspan="2" style="width: 24%;">{{ __('academic_reports.proposal_exam_scores.columns.examiner_group') }}</th>
                    <th colspan="2" style="width: 24%;">{{ __('academic_reports.proposal_exam_scores.columns.supervisor_group') }}</th>
                </tr>
                <tr>
                    <th style="width: 18%;">{{ __('academic_reports.proposal_exam_scores.columns.lecturer_name') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.proposal_exam_scores.columns.score') }}</th>
                    <th style="width: 18%;">{{ __('academic_reports.proposal_exam_scores.columns.lecturer_name') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.proposal_exam_scores.columns.score') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['students'] as $student)
                    @foreach ($student['sub_rows'] as $sub)
                        <tr>
                            @if ($sub['is_first_row'])
                                <td class="text-center" rowspan="{{ $sub['row_span'] }}">{{ $student['no'] }}</td>
                                <td class="text-center" rowspan="{{ $sub['row_span'] }}">{{ $student['nim'] }}</td>
                                <td class="text-left" rowspan="{{ $sub['row_span'] }}">{{ $student['name'] }}</td>
                                <td class="text-left" rowspan="{{ $sub['row_span'] }}">{{ $student['title'] }}</td>
                            @endif
                            <td class="text-left">{{ $sub['examiner_name'] }}</td>
                            <td class="text-center">{{ $sub['examiner_score_label'] }}</td>
                            <td class="text-left">{{ $sub['supervisor_name'] }}</td>
                            <td class="text-center">{{ $sub['supervisor_score_label'] }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
