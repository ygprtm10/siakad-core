@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .perq-table th,
        .perq-table td {
            font-size: 9px;
            padding: 4px 5px;
        }

        .perq-total-row td {
            font-weight: 700;
            background: #F4F4F5;
        }

        .perq-open-heading {
            font-size: 11px;
            font-weight: 700;
            margin: 14px 0 6px 0;
            color: #18181B;
        }

        .perq-sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .perq-sign-table td {
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait REKAP KUESIONER PER PERTANYAAN (rep-rekapangketperpertanyaan); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.questionnaire_per_question.meta.unit') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['unit_label'] }}</td>
                <td style="width: 24%; font-weight: 700;">{{ __('academic_reports.questionnaire_per_question.meta.education_level') }}</td>
                <td style="width: 26%;">: {{ $report['meta']['education_level_label'] }}</td>
            </tr>
        </table>

        <table class="report-table perq-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic_reports.questionnaire_per_question.columns.no') }}</th>
                    <th class="text-left">{{ __('academic_reports.questionnaire_per_question.columns.question') }}</th>
                    @foreach ($report['scale_columns'] as $col)
                        <th style="width: 10%;">{{ $col['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['scale_rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['question_text'] }}</td>
                        @foreach ($row['option_counts'] as $countLabel)
                            <td class="text-right">{{ $countLabel }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['scale_colspan'] }}" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.questionnaire_per_question.empty_scale') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="perq-total-row">
                    <td colspan="2" class="text-center">{{ __('academic_reports.questionnaire_per_question.total_label') }}</td>
                    @foreach ($report['scale_totals'] as $totalLabel)
                        <td class="text-right">{{ $totalLabel }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>

        <div class="perq-open-heading">{{ __('academic_reports.questionnaire_per_question.open_question_heading') }}</div>

        <table class="report-table perq-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.questionnaire_per_question.columns.open_no') }}</th>
                    <th class="text-left" style="width: 44%;">{{ __('academic_reports.questionnaire_per_question.columns.open_question') }}</th>
                    <th class="text-left" style="width: 50%;">{{ __('academic_reports.questionnaire_per_question.columns.open_answer') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['open_answer_rows'] as $openRow)
                    <tr>
                        @if ($openRow['is_first_answer'])
                            <td rowspan="{{ $openRow['row_span'] }}" class="text-center" style="vertical-align: top;">{{ $openRow['no'] }}</td>
                            <td rowspan="{{ $openRow['row_span'] }}" class="text-left" style="vertical-align: top;">{{ $openRow['question_text'] }}</td>
                        @endif
                        <td class="text-left">{{ $openRow['answer_display'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.questionnaire_per_question.empty_open') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="perq-sign-table">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: right;">
                    <div>{{ $report['city_date_label'] }}</div>
                    <div style="font-weight: 700; margin-top: 2px;">{{ $report['signer_unit_label'] }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
