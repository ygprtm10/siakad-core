@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .empty-warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 12px;
            border-radius: 3px;
        }

        .service-q-table th,
        .service-q-table td {
            font-size: 9px;
            padding: 4px 5px;
        }

        .service-q-notes-heading {
            font-size: 9.5px;
            font-weight: 700;
            margin: 12px 0 4px 0;
            color: #18181B;
        }

        .service-q-notes-list {
            margin: 0 0 10px 16px;
            padding: 0;
            font-size: 9px;
            color: #27272A;
            line-height: 1.5;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait REKAP KUESIONER LAYANAN (rep-kuesionerlayanan); logic-free Blade template -->
    <div class="sheet">
        @if ($report['is_empty'])
            <div class="empty-warning-banner">
                {{ __('academic_reports.service_questionnaire_recap.empty_banner') }}
            </div>
        @endif

        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.service_questionnaire_recap.meta.unit') }}</td>
                <td style="width: 33%;">: {{ $report['meta']['unit_label'] }}</td>
                <td style="width: 22%; font-weight: 700;">{{ __('academic_reports.service_questionnaire_recap.meta.respondents') }}</td>
                <td style="width: 28%;">: {{ $report['meta']['respondent_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.service_questionnaire_recap.meta.questionnaire') }}</td>
                <td>: {{ $report['meta']['questionnaire_name'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.service_questionnaire_recap.meta.fill_percentage') }}</td>
                <td>: {{ $report['meta']['fill_pct_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.service_questionnaire_recap.meta.answer_type') }}</td>
                <td colspan="3">: {{ $report['meta']['answer_type_label'] }}</td>
            </tr>
        </table>

        <table class="report-table service-q-table">
            <thead>
                @if (! $report['is_essay'] && count($report['scale_columns']) > 0)
                    <tr>
                        <th rowspan="2" style="width: 6%;">{{ __('academic_reports.service_questionnaire_recap.columns.no') }}</th>
                        <th rowspan="2" class="text-left">{{ __('academic_reports.service_questionnaire_recap.columns.question_list') }}</th>
                        <th colspan="{{ $report['scale_colspan'] }}">{{ __('academic_reports.service_questionnaire_recap.columns.scale_respondents') }}</th>
                    </tr>
                    <tr>
                        @foreach ($report['scale_columns'] as $col)
                            <th style="width: 9%;">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                @else
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.service_questionnaire_recap.columns.no') }}</th>
                        <th class="text-left">{{ __('academic_reports.service_questionnaire_recap.columns.question_list') }}</th>
                        <th style="width: 34%;">
                            {{ $report['is_essay']
                                ? __('academic_reports.service_questionnaire_recap.columns.essay_answers')
                                : __('academic_reports.service_questionnaire_recap.columns.scale_respondents') }}
                        </th>
                    </tr>
                @endif
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['question_text'] }}</td>
                        @if ($report['is_essay'])
                            <td class="text-left">{{ $row['essay_answers'] }}</td>
                        @elseif (count($report['scale_columns']) > 0)
                            @foreach ($row['option_counts'] as $cnt)
                                <td class="text-right">{{ $cnt }}</td>
                            @endforeach
                        @else
                            <td class="text-center">-</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['table_colspan'] }}" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.service_questionnaire_recap.empty_row') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="service-q-notes-heading">{{ __('academic_reports.service_questionnaire_recap.notes_heading') }}</div>
        <ol class="service-q-notes-list">
            @foreach ($report['notes'] as $noteLine)
                <li>{{ $noteLine }}</li>
            @endforeach
        </ol>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
