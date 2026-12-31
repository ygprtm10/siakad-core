@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .edom-recap-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: 700;
            margin: 4px 0 10px 0;
        }

        .edom-recap-table {
            table-layout: fixed;
            width: 100%;
        }

        .edom-recap-table th,
        .edom-recap-table td {
            font-size: 7.8px;
            padding: 3px 3px;
            line-height: 1.25;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .edom-recap-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Rekapitulasi EDOM Dosen (rep-rekapedomdosen?template=recap, 12 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="edom-recap-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.lecturer_edom.meta.homebase_lecturer') }}</td>
                <td>: {{ $report['homebase_unit_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_edom.meta.period_academic') }}</td>
                <td>: {{ $report['period_label'] }}</td>
            </tr>
        </table>

        <table class="report-table edom-recap-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic_reports.lecturer_edom.recap_columns.no') }}</th>
                    <th style="width: 7.5%;">{{ __('academic_reports.lecturer_edom.recap_columns.period') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.lecturer_edom.recap_columns.nip') }}</th>
                    <th class="text-left" style="width: 13%;">{{ __('academic_reports.lecturer_edom.recap_columns.lecturer') }}</th>
                    <th class="text-left" style="width: 10.5%;">{{ __('academic_reports.lecturer_edom.recap_columns.homebase') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.lecturer_edom.recap_columns.curriculum') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.lecturer_edom.recap_columns.course_code') }}</th>
                    <th class="text-left" style="width: 13.5%;">{{ __('academic_reports.lecturer_edom.recap_columns.course_name') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.lecturer_edom.recap_columns.class_name') }}</th>
                    <th class="text-left" style="width: 13%;">{{ __('academic_reports.lecturer_edom.recap_columns.category') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.lecturer_edom.recap_columns.category_avg') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.lecturer_edom.recap_columns.category_predicate') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['recap_rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['period_label'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-left">{{ $row['lecturer_name'] }}</td>
                        <td class="text-left">{{ $row['homebase_name'] }}</td>
                        <td class="text-center">{{ $row['curriculum_year'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td class="text-left">{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td class="text-left">{{ $row['category_name'] }}</td>
                        <td class="text-right">{{ $row['category_avg_label'] }}</td>
                        <td class="text-center">{{ $row['category_predicate'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.lecturer_edom.empty') }}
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
