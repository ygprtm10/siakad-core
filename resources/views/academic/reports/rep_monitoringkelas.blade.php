@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .neutral-header-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
        }

        .neutral-header-table th,
        .neutral-header-table td {
            font-size: 8.8px;
            padding: 4px 5px;
            vertical-align: top;
        }

        .stacked-line {
            margin: 0 0 2px 0;
        }

        .stacked-line:last-child {
            margin-bottom: 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape LAPORAN MONITORING KELAS (rep-monitoringkelas, 9 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.class_monitoring.meta.curriculum_year') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['curriculum_label'] }}</td>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.class_monitoring.meta.academic_year') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.class_monitoring.meta.study_program') }}</td>
                <td>: {{ $report['meta']['unit_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.class_monitoring.meta.class_name') }}</td>
                <td>: {{ $report['meta']['class_label'] }}</td>
            </tr>
        </table>

        <table class="report-table neutral-header-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic_reports.class_monitoring.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.class_monitoring.columns.curriculum_year') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.class_monitoring.columns.course_code') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('academic_reports.class_monitoring.columns.course_name') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.class_monitoring.columns.class_name') }}</th>
                    <th class="text-left" style="width: 19%;">{{ __('academic_reports.class_monitoring.columns.lecturers') }}</th>
                    <th class="text-left" style="width: 21%;">{{ __('academic_reports.class_monitoring.columns.schedule') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.class_monitoring.columns.capacity') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.class_monitoring.columns.participants') }}</th>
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
                        <td class="text-left">
                            @forelse ($row['lecturers'] as $lecturerName)
                                <div class="stacked-line">{{ $lecturerName }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="text-left">
                            @forelse ($row['schedule_lines'] as $scheduleLine)
                                <div class="stacked-line">{{ $scheduleLine }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="text-right">{{ $row['capacity'] }}</td>
                        <td class="text-right">{{ $row['participants'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.class_monitoring.empty') }}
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
