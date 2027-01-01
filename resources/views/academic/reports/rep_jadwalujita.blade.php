@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .schedule-header-line {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            margin: 0 0 3px 0;
        }

        .schedule-date-line {
            text-align: center;
            font-size: 10px;
            font-weight: 600;
            margin: 0 0 10px 0;
        }

        .schedule-table {
            table-layout: fixed;
            width: 100%;
        }

        .schedule-table th,
        .schedule-table td {
            font-size: 8.5px;
            padding: 4px 5px;
            word-wrap: break-word;
            vertical-align: top;
        }

        .schedule-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .member-line {
            margin: 0 0 2px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Jadwal Ujian Tugas Akhir (rep-jadwalujita, 8 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title" style="margin-bottom: 3px;">{{ $report['heading'] }}</h1>
        <p class="schedule-header-line">{{ $report['unit_upper'] }}</p>
        <p class="schedule-date-line">{{ $report['date_range_label'] }}</p>

        <table class="report-table schedule-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic_reports.thesis_exam_schedule.columns.no') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.thesis_exam_schedule.columns.exam_date') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.thesis_exam_schedule.columns.time_range') }}</th>
                    <th style="width: 16%;">{{ __('academic_reports.thesis_exam_schedule.columns.student') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.thesis_exam_schedule.columns.stage') }}</th>
                    <th style="width: 22%;">{{ __('academic_reports.thesis_exam_schedule.columns.title') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.thesis_exam_schedule.columns.supervisors') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.thesis_exam_schedule.columns.examiners') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['exam_date_label'] }}</td>
                        <td class="text-center">{{ $row['time_range'] }}</td>
                        <td class="text-left">{{ $row['student_label'] }}</td>
                        <td class="text-center">{{ $row['stage_label'] }}</td>
                        <td class="text-left">{{ $row['title'] }}</td>
                        <td class="text-left">
                            @forelse ($row['supervisors'] as $supervisorName)
                                <p class="member-line">{{ $supervisorName }}</p>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="text-left">
                            @forelse ($row['examiners'] as $examinerName)
                                <p class="member-line">{{ $examinerName }}</p>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_exam_schedule.empty') }}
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
