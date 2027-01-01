@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .neutral-header-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
        }

        .neutral-header-table th,
        .neutral-header-table td {
            font-size: 9px;
            padding: 4px 5px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait LAPORAN KAPASITAS KELAS (rep-kapasitaskelas, 8 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.class_capacity.meta.lecturer') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['lecturer_label'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.class_capacity.meta.academic_year') }}</td>
                <td style="width: 30%;">: {{ $report['meta']['period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.class_capacity.meta.study_program') }}</td>
                <td>: {{ $report['meta']['unit_label'] }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>

        <table class="report-table neutral-header-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic_reports.class_capacity.columns.no') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.class_capacity.columns.curriculum_year') }}</th>
                    <th style="width: 13%;">{{ __('academic_reports.class_capacity.columns.course_code') }}</th>
                    <th class="text-left" style="width: 27%;">{{ __('academic_reports.class_capacity.columns.course_name') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.class_capacity.columns.class_name') }}</th>
                    <th class="text-left" style="width: 15%;">{{ __('academic_reports.class_capacity.columns.room') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.class_capacity.columns.capacity') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.class_capacity.columns.participants') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['curriculum_year'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td class="text-left">{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td class="text-left">{{ $row['room_code_name'] }}</td>
                        <td class="text-right">{{ $row['capacity'] }}</td>
                        <td class="text-right">{{ $row['participants'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.class_capacity.empty') }}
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
