@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .ratio-title {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            margin: 6px 0 12px 0;
        }

        .ratio-table th,
        .ratio-table td {
            font-size: 10px;
            padding: 5px 7px;
        }

        .total-row td {
            background: #F4F4F5;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Rasio Dosen (rep-rasiodosenins); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="ratio-title">{{ $report['heading'] }}</h1>

        <table class="report-table ratio-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 6%;">{{ __('academic_reports.lecturer_ratio.columns.no') }}</th>
                    <th rowspan="2" class="text-left">{{ __('academic_reports.lecturer_ratio.columns.unit') }}</th>
                    <th colspan="2">{{ __('academic_reports.lecturer_ratio.columns.count') }}</th>
                    <th rowspan="2" style="width: 15%;">{{ __('academic_reports.lecturer_ratio.columns.percentage') }}</th>
                    <th rowspan="2" style="width: 18%;">{{ __('academic_reports.lecturer_ratio.columns.ratio') }}</th>
                </tr>
                <tr>
                    <th style="width: 12%;">{{ __('academic_reports.lecturer_ratio.columns.lecturers') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.lecturer_ratio.columns.students') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['unit_name'] }}</td>
                        <td class="text-right">{{ $row['lecturer_count'] }}</td>
                        <td class="text-right">{{ $row['student_count'] }}</td>
                        <td class="text-right">{{ $row['percentage_label'] }}</td>
                        <td class="text-center">{{ $row['ratio_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.lecturer_ratio.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="2" class="text-center">{{ __('academic_reports.lecturer_ratio.columns.total') }}</td>
                    <td class="text-right">{{ $report['total_lecturers'] }}</td>
                    <td class="text-right">{{ $report['total_students'] }}</td>
                    <td class="text-right">{{ $report['total_percentage_label'] }}</td>
                    <td class="text-center">{{ $report['total_ratio_label'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
