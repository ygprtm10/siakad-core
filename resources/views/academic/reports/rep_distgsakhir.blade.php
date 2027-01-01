@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        .dist-table thead th {
            background: #F4F4F5;
            color: #18181B;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Distribusi Dosen Tugas Akhir (rep-distgsakhir, 8 leaf cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 22%; font-weight: 700;">{{ __('academic_reports.thesis_lecturer_distribution.meta.unit') }}</td>
                <td>: {{ $report['meta']['unit_upper'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_lecturer_distribution.meta.lecturer') }}</td>
                <td>: {{ $report['meta']['lecturer_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_lecturer_distribution.meta.thesis_status') }}</td>
                <td>: {{ $report['meta']['status_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_lecturer_distribution.meta.date_range') }}</td>
                <td>: {{ $report['meta']['date_range_label'] }}</td>
            </tr>
        </table>

        <table class="report-table dist-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 6%;">{{ __('academic_reports.thesis_lecturer_distribution.columns.no') }}</th>
                    <th rowspan="2" style="width: 46%;">{{ __('academic_reports.thesis_lecturer_distribution.columns.lecturer_name') }}</th>
                    <th colspan="3" style="width: 24%;">{{ __('academic_reports.thesis_lecturer_distribution.columns.supervisor_group') }}</th>
                    <th colspan="3" style="width: 24%;">{{ __('academic_reports.thesis_lecturer_distribution.columns.examiner_group') }}</th>
                </tr>
                <tr>
                    <th style="width: 8%;">1</th>
                    <th style="width: 8%;">2</th>
                    <th style="width: 8%;">3</th>
                    <th style="width: 8%;">1</th>
                    <th style="width: 8%;">2</th>
                    <th style="width: 8%;">3</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['lecturer_label'] }}</td>
                        <td class="text-center">{{ $row['sup_1'] }}</td>
                        <td class="text-center">{{ $row['sup_2'] }}</td>
                        <td class="text-center">{{ $row['sup_3'] }}</td>
                        <td class="text-center">{{ $row['ex_1'] }}</td>
                        <td class="text-center">{{ $row['ex_2'] }}</td>
                        <td class="text-center">{{ $row['ex_3'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_lecturer_distribution.empty') }}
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
