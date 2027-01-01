@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .weekly-schedule-table th,
        .weekly-schedule-table td {
            font-size: 8.5px;
            padding: 3.5px 4.5px;
            word-wrap: break-word;
        }

        .weekly-schedule-date-footer {
            margin-top: 14px;
            text-align: right;
            font-size: 9.5px;
            font-weight: 600;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape LAPORAN JADWAL MINGGUAN PRODI (rep-jadwalmingguanprodi, 11 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.weekly_program_schedule.meta.study_program') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['study_program_label'] }}</td>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.weekly_program_schedule.meta.curriculum') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['curriculum_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.weekly_program_schedule.meta.semester') }}</td>
                <td>: {{ $report['meta']['semester_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.weekly_program_schedule.meta.period') }}</td>
                <td>: {{ $report['meta']['period_label'] }}</td>
            </tr>
        </table>

        <table class="report-table weekly-schedule-table">
            <thead>
                <tr>
                    <th style="width: 3.5%;">{{ __('academic_reports.weekly_program_schedule.columns.no') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.weekly_program_schedule.columns.day') }}</th>
                    <th class="text-left" style="width: 22%;">{{ __('academic_reports.weekly_program_schedule.columns.course') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.weekly_program_schedule.columns.class_name') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.weekly_program_schedule.columns.curriculum_year') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.weekly_program_schedule.columns.sks') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.weekly_program_schedule.columns.semester') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.weekly_program_schedule.columns.start_time') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.weekly_program_schedule.columns.end_time') }}</th>
                    <th class="text-left" style="width: 11%;">{{ __('academic_reports.weekly_program_schedule.columns.room') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('academic_reports.weekly_program_schedule.columns.lecturer') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['day_name'] }}</td>
                        <td class="text-left">{{ $row['course_label'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td class="text-center">{{ $row['curriculum_year'] }}</td>
                        <td class="text-center">{{ $row['sks'] }}</td>
                        <td class="text-center">{{ $row['semester'] }}</td>
                        <td class="text-center">{{ $row['start_time'] }}</td>
                        <td class="text-center">{{ $row['end_time'] }}</td>
                        <td class="text-left">{{ $row['room_name'] }}</td>
                        <td class="text-left">{{ $row['lecturer_names'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.weekly_program_schedule.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="weekly-schedule-date-footer">
            {{ $report['city_date_label'] }}
        </div>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
