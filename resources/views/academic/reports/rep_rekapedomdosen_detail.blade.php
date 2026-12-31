@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .edom-detail-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: 700;
            margin: 4px 0 10px 0;
        }

        .edom-detail-table th,
        .edom-detail-table td {
            font-size: 8.5px;
            padding: 3.5px 4.5px;
            line-height: 1.3;
        }

        .edom-detail-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .edom-summary-row td {
            background: #F4F4F5;
            font-weight: 700;
        }

        .edom-legend {
            margin-top: 8px;
            font-size: 8.5px;
            line-height: 1.45;
            color: #27272A;
        }

        .edom-legend-title {
            font-weight: 700;
            margin-bottom: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan EDOM Per Dosen (rep-rekapedomdosen?template=detail); logic-free Blade template -->
    @forelse ($report['lecturers'] as $lecturer)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="edom-detail-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.lecturer_edom.meta.period') }}</td>
                    <td style="width: 36%;">: {{ $lecturer['period_label'] }}</td>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.lecturer_edom.meta.nip') }}</td>
                    <td style="width: 35%;">: {{ $lecturer['nip'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_edom.meta.homebase') }}</td>
                    <td>: {{ $lecturer['homebase_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_edom.meta.lecturer_name') }}</td>
                    <td>: {{ $lecturer['lecturer_name'] }}</td>
                </tr>
            </table>

            <table class="report-table edom-detail-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_edom.detail_category_columns.no') }}</th>
                        <th class="text-left">{{ __('academic_reports.lecturer_edom.detail_category_columns.category') }}</th>
                        <th style="width: 22%;">{{ __('academic_reports.lecturer_edom.detail_category_columns.avg') }}</th>
                        <th style="width: 20%;">{{ __('academic_reports.lecturer_edom.detail_category_columns.predicate') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lecturer['categories'] as $cat)
                        <tr>
                            <td class="text-center">{{ $cat['no'] }}</td>
                            <td class="text-left">{{ $cat['category_name'] }}</td>
                            <td class="text-right">{{ $cat['avg_label'] }}</td>
                            <td class="text-center">{{ $cat['predicate'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="report-table edom-detail-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.no') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.code') }}</th>
                        <th class="text-left">{{ __('academic_reports.lecturer_edom.detail_class_columns.course_name') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.curriculum') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.class_name') }}</th>
                        <th class="text-left" style="width: 17%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.study_program') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.respondents') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.fill_percentage') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.lecturer_edom.detail_class_columns.class_avg') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lecturer['classes'] as $cls)
                        <tr>
                            <td class="text-center">{{ $cls['no'] }}</td>
                            <td class="text-center">{{ $cls['course_code'] }}</td>
                            <td class="text-left">{{ $cls['course_name'] }}</td>
                            <td class="text-center">{{ $cls['curriculum_year'] }}</td>
                            <td class="text-center">{{ $cls['class_name'] }}</td>
                            <td class="text-left">{{ $cls['class_study_program'] }}</td>
                            <td class="text-center">{{ $cls['respondent_label'] }}</td>
                            <td class="text-right">{{ $cls['fill_pct_label'] }}</td>
                            <td class="text-right">{{ $cls['class_avg_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.lecturer_edom.empty_classes') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="edom-summary-row">
                        <td colspan="8" class="text-right">{{ __('academic_reports.lecturer_edom.detail_footer.all_classes_avg') }}</td>
                        <td class="text-right">{{ $lecturer['all_classes_avg_label'] }}</td>
                    </tr>
                    <tr class="edom-summary-row">
                        <td colspan="8" class="text-right">{{ __('academic_reports.lecturer_edom.detail_footer.predicate') }}</td>
                        <td class="text-center">{{ $lecturer['overall_predicate'] }}</td>
                    </tr>
                </tfoot>
            </table>

            <div class="edom-legend">
                <div class="edom-legend-title">{{ __('academic_reports.lecturer_edom.legend.title') }}</div>
                <div>{{ __('academic_reports.lecturer_edom.legend.category_formula') }}</div>
                <div>{{ __('academic_reports.lecturer_edom.legend.class_formula') }}</div>
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="edom-detail-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.lecturer_edom.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
