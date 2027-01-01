@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .rekap-class-heading {
            font-size: 10px;
            font-weight: 700;
            margin: 10px 0 4px 0;
            color: #18181B;
        }

        .rekap-summary-row td {
            font-weight: 700;
            background: #FAFAFA;
        }

        .rekap-lecturer-total-row td {
            font-weight: 700;
            background: #F4F4F5;
        }

        .rekap-notes-heading {
            font-size: 9.5px;
            font-weight: 700;
            margin: 10px 0 4px 0;
            color: #18181B;
        }

        .rekap-notes-list {
            margin: 0 0 10px 14px;
            padding: 0;
            font-size: 9px;
            color: #27272A;
            line-height: 1.45;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait LAPORAN REKAP KUESIONER (rep-rekapangket); logic-free Blade template -->
    @forelse ($report['lecturers'] as $lecturer)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.questionnaire_recap.meta.period') }}</td>
                    <td style="width: 36%;">: {{ $lecturer['period_label'] }}</td>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.questionnaire_recap.meta.nip') }}</td>
                    <td style="width: 34%;">: {{ $lecturer['nip'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.questionnaire_recap.meta.homebase') }}</td>
                    <td>: {{ $lecturer['homebase_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.questionnaire_recap.meta.lecturer_name') }}</td>
                    <td>: {{ $lecturer['lecturer_name'] }}</td>
                </tr>
            </table>

            @forelse ($lecturer['classes'] as $class)
                <div class="rekap-class-heading">{{ $class['class_heading'] }}</div>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ __('academic_reports.questionnaire_recap.columns.no') }}</th>
                            <th class="text-left">{{ __('academic_reports.questionnaire_recap.columns.question') }}</th>
                            @if ($class['has_scale_columns'])
                                @foreach ($class['scale_columns'] as $col)
                                    <th style="width: 9%;">{{ $col['label'] !== '' ? $col['label'] : $col['score'] }}</th>
                                @endforeach
                            @else
                                <th style="width: 18%;"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($class['questions'] as $question)
                            <tr>
                                <td class="text-center">{{ $question['no'] }}</td>
                                <td class="text-left">{{ $question['question_text'] }}</td>
                                @if ($class['has_scale_columns'])
                                    @foreach ($question['option_counts'] as $count)
                                        <td class="text-center">{{ $count }}</td>
                                    @endforeach
                                @else
                                    <td class="text-center"></td>
                                @endif
                            </tr>
                        @endforeach

                        <tr class="rekap-summary-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.total_answers') }}</td>
                            <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $class['total_answers'] }}</td>
                        </tr>
                        <tr class="rekap-summary-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.total_score') }}</td>
                            <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $class['total_score'] }}</td>
                        </tr>
                        <tr class="rekap-summary-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.class_value') }}</td>
                            <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $class['class_value_label'] }}</td>
                        </tr>
                        <tr class="rekap-summary-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.class_avg') }}</td>
                            <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $class['class_avg_label'] }}</td>
                        </tr>

                        @if ($loop->last)
                            <tr class="rekap-lecturer-total-row">
                                <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.total_value') }}</td>
                                <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $lecturer['total_value_label'] }}</td>
                            </tr>
                            <tr class="rekap-lecturer-total-row">
                                <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.overall_avg') }}</td>
                                <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $lecturer['overall_avg_label'] }}</td>
                            </tr>
                            <tr class="rekap-lecturer-total-row">
                                <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.predicate') }}</td>
                                <td colspan="{{ $class['value_colspan'] }}" class="text-center">{{ $lecturer['predicate'] }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @empty
                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ __('academic_reports.questionnaire_recap.columns.no') }}</th>
                            <th class="text-left">{{ __('academic_reports.questionnaire_recap.columns.question') }}</th>
                            <th style="width: 18%;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="rekap-summary-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.total_answers') }}</td>
                            <td class="text-center"></td>
                        </tr>
                        <tr class="rekap-summary-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.total_score') }}</td>
                            <td class="text-center"></td>
                        </tr>
                        <tr class="rekap-lecturer-total-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.total_value') }}</td>
                            <td class="text-center">{{ $lecturer['total_value_label'] }}</td>
                        </tr>
                        <tr class="rekap-lecturer-total-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.overall_avg') }}</td>
                            <td class="text-center">{{ $lecturer['overall_avg_label'] }}</td>
                        </tr>
                        <tr class="rekap-lecturer-total-row">
                            <td colspan="2" class="text-right">{{ __('academic_reports.questionnaire_recap.summary.predicate') }}</td>
                            <td class="text-center">{{ $lecturer['predicate'] }}</td>
                        </tr>
                    </tbody>
                </table>
            @endforelse

            <div class="rekap-notes-heading">{{ __('academic_reports.questionnaire_recap.notes_heading') }}</div>
            <ul class="rekap-notes-list">
                <li>{{ __('academic_reports.questionnaire_recap.note_class_avg') }}</li>
                <li>{{ __('academic_reports.questionnaire_recap.note_overall_avg') }}</li>
            </ul>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 8%;">{{ __('academic_reports.questionnaire_recap.columns.no') }}</th>
                        <th class="text-left">{{ __('academic_reports.questionnaire_recap.columns.comments') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lecturer['comments'] as $comment)
                        <tr>
                            <td class="text-center">{{ $comment['no'] }}</td>
                            <td class="text-left">{{ $comment['comment_text'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="text-center">{{ __('academic_reports.questionnaire_recap.empty_comments') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.questionnaire_recap.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
