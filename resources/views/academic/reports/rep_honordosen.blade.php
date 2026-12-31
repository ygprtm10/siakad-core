@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .honor-table {
            table-layout: fixed;
            width: 100%;
        }

        .honor-table th,
        .honor-table td {
            font-size: 7.5px;
            padding: 3px 3px;
            line-height: 1.25;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .honor-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .total-row td {
            background: #F4F4F5;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Honorarium Dosen (rep-honordosen, 17 leaf columns); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 12%; font-weight: 700;">{{ __('academic_reports.lecturer_honorarium.meta.date') }}</td>
                <td>: {{ $report['date_range_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_honorarium.meta.unit') }}</td>
                <td>: {{ $report['unit_label'] }}</td>
            </tr>
        </table>

        <table class="report-table honor-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 2.8%;">{{ __('academic_reports.lecturer_honorarium.columns.no') }}</th>
                    <th rowspan="2" class="text-left" style="width: 11%;">{{ __('academic_reports.lecturer_honorarium.columns.lecturer_name') }}</th>
                    <th rowspan="2" class="text-left" style="width: 13%;">{{ __('academic_reports.lecturer_honorarium.columns.course') }}</th>
                    <th rowspan="2" style="width: 5.5%;">{{ __('academic_reports.lecturer_honorarium.columns.education') }}</th>
                    <th rowspan="2" style="width: 7.5%;">{{ __('academic_reports.lecturer_honorarium.columns.functional_position') }}</th>
                    <th rowspan="2" style="width: 6.2%;">{{ __('academic_reports.lecturer_honorarium.columns.honor_per_sks') }}</th>
                    <th colspan="2" style="width: 6.4%;">{{ __('academic_reports.lecturer_honorarium.columns.sks') }}</th>
                    <th colspan="2" style="width: 7.2%;">{{ __('academic_reports.lecturer_honorarium.columns.attendance') }}</th>
                    <th colspan="2" style="width: 7.2%;">{{ __('academic_reports.lecturer_honorarium.columns.realization') }}</th>
                    <th rowspan="2" style="width: 6.8%;">{{ __('academic_reports.lecturer_honorarium.columns.amount') }}</th>
                    <th rowspan="2" style="width: 5.8%;">{{ __('academic_reports.lecturer_honorarium.columns.pph_5') }}</th>
                    <th rowspan="2" style="width: 6.2%;">{{ __('academic_reports.lecturer_honorarium.columns.transport') }}</th>
                    <th rowspan="2" style="width: 7.2%;">{{ __('academic_reports.lecturer_honorarium.columns.total_received') }}</th>
                    <th rowspan="2" style="width: 7.2%;">{{ __('academic_reports.lecturer_honorarium.columns.grand_received') }}</th>
                </tr>
                <tr>
                    <th>{{ __('academic_reports.lecturer_honorarium.columns.t') }}</th>
                    <th>{{ __('academic_reports.lecturer_honorarium.columns.p') }}</th>
                    <th>{{ __('academic_reports.lecturer_honorarium.columns.t') }}</th>
                    <th>{{ __('academic_reports.lecturer_honorarium.columns.p') }}</th>
                    <th>{{ __('academic_reports.lecturer_honorarium.columns.t') }}</th>
                    <th>{{ __('academic_reports.lecturer_honorarium.columns.p') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        @if ($row['is_first_row'])
                            <td rowspan="{{ $row['row_count'] }}" class="text-center">{{ $row['lecturer_no'] }}</td>
                            <td rowspan="{{ $row['row_count'] }}" class="text-left">{{ $row['lecturer_name'] }}</td>
                        @endif
                        <td class="text-left">{{ $row['course_label'] }}</td>
                        <td class="text-center">{{ $row['education_label'] }}</td>
                        <td class="text-center">{{ $row['functional_position_label'] }}</td>
                        <td class="text-right">{{ $row['honor_per_sks_label'] }}</td>
                        <td class="text-center">{{ $row['sks_t_label'] }}</td>
                        <td class="text-center">{{ $row['sks_p_label'] }}</td>
                        <td class="text-center">{{ $row['att_t'] }}</td>
                        <td class="text-center">{{ $row['att_p'] }}</td>
                        <td class="text-center">{{ $row['real_t_label'] }}</td>
                        <td class="text-center">{{ $row['real_p_label'] }}</td>
                        <td class="text-right">{{ $row['amount_label'] }}</td>
                        <td class="text-right">{{ $row['pph_5_label'] }}</td>
                        <td class="text-right">{{ $row['transport_label'] }}</td>
                        <td class="text-right">{{ $row['total_received_label'] }}</td>
                        @if ($row['is_first_row'])
                            <td rowspan="{{ $row['row_count'] }}" class="text-right" style="font-weight: 700;">{{ $row['lecturer_total_received_label'] }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.lecturer_honorarium.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="12" class="text-right">{{ __('academic_reports.lecturer_honorarium.columns.total') }}</td>
                    <td class="text-right">{{ $report['grand_amount_label'] }}</td>
                    <td class="text-right">{{ $report['grand_pph_5_label'] }}</td>
                    <td class="text-right">{{ $report['grand_transport_label'] }}</td>
                    <td class="text-right">{{ $report['grand_total_received_label'] }}</td>
                    <td class="text-right">{{ $report['grand_total_received_label'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
