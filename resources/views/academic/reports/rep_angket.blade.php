@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .report-title-stack {
            text-align: center;
            margin: 4px 0 10px 0;
        }

        .report-title-stack h1 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .report-title-stack p {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
        }

        .respondent-line {
            font-size: 10px;
            font-weight: 700;
            margin: 6px 0 8px 0;
        }

        .category-row td {
            background: #F4F4F5;
            font-weight: 700;
            text-align: left;
        }

        .avg-row td {
            background: #FAFAFA;
            font-weight: 700;
        }

        .legend-box {
            margin-top: 10px;
            font-size: 9px;
            line-height: 1.5;
            color: #27272A;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Kuesioner (rep-angket); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="report-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <p>{{ $class['study_program_upper'] }}</p>
                <p>{{ $class['period_upper'] }}</p>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.questionnaire.meta.course') }}</td>
                    <td style="width: 44%;">: {{ $class['course_name'] }}</td>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.questionnaire.meta.credits') }}</td>
                    <td style="width: 24%;">: {{ $class['credits_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.questionnaire.meta.class_name') }}</td>
                    <td>: {{ $class['class_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.questionnaire.meta.lecturer') }}</td>
                    <td>: {{ $class['lecturer_name'] }}</td>
                </tr>
            </table>

            <div class="respondent-line">
                {{ __('academic_reports.questionnaire.respondent_count', ['filled' => $class['responded_count'], 'total' => $class['enrolled_count']]) }}
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.questionnaire.columns.no') }}</th>
                        <th class="text-left">{{ __('academic_reports.questionnaire.columns.question') }}</th>
                        @if ($class['has_questions'])
                            @foreach ($class['answer_options'] as $opt)
                                <th style="width: 7%;">{{ $opt['score'] }}</th>
                            @endforeach
                            <th style="width: 12%;">{{ __('academic_reports.questionnaire.columns.scale_score') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @if ($class['has_questions'])
                        @foreach ($class['questions'] as $group)
                            <tr class="category-row">
                                <td colspan="{{ $class['table_colspan'] }}">{{ $group['category_name'] }}</td>
                            </tr>
                            @foreach ($group['items'] as $item)
                                <tr>
                                    <td class="text-center">{{ $item['no'] }}</td>
                                    <td class="text-left">{{ $item['question_text'] }}</td>
                                    @foreach ($item['option_counts'] as $cnt)
                                        <td class="text-center">{{ $cnt }}</td>
                                    @endforeach
                                    <td class="text-center" style="font-weight: 600;">{{ $item['scale_score'] }}</td>
                                </tr>
                            @endforeach
                            <tr class="avg-row">
                                <td colspan="{{ max(2, $class['table_colspan'] - 1) }}" class="text-right">
                                    {{ __('academic_reports.questionnaire.columns.category_average') }}
                                </td>
                                <td class="text-center">{{ $group['category_average'] }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="2" class="text-center" style="padding: 14px; font-style: italic;">
                                {{ __('academic_reports.questionnaire.empty_questions') }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <div class="legend-box">
                <div style="font-weight: 700;">{{ __('academic_reports.questionnaire.legend_title') }}</div>
                <div>{{ __('academic_reports.questionnaire.legend_scale_formula') }}</div>
                <div>{{ __('academic_reports.questionnaire.legend_category_formula') }}</div>
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.questionnaire.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
