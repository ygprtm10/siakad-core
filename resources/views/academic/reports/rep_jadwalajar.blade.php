@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .lecturer-schedule-table th,
        .lecturer-schedule-table td {
            font-size: 9.5px;
            padding: 4px 6px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Jadwal Mengajar Semester Dosen (rep-jadwalajar); logic-free Blade template -->
    @forelse ($report['lecturers'] as $lecturer)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.lecturer_semester_schedule.meta.nip') }}</td>
                    <td style="width: 44%;">: {{ $lecturer['nip'] }}</td>
                    <td style="width: 12%; font-weight: 700;">{{ __('academic_reports.lecturer_semester_schedule.meta.nidn') }}</td>
                    <td style="width: 28%;">: {{ $lecturer['nidn'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_semester_schedule.meta.lecturer_name') }}</td>
                    <td colspan="3">: {{ $lecturer['name'] }}</td>
                </tr>
            </table>

            <table class="report-table lecturer-schedule-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('academic_reports.lecturer_semester_schedule.columns.no') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.lecturer_semester_schedule.columns.date') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.lecturer_semester_schedule.columns.day') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.lecturer_semester_schedule.columns.start_time') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.lecturer_semester_schedule.columns.end_time') }}</th>
                        <th class="text-left" style="width: 34%;">{{ __('academic_reports.lecturer_semester_schedule.columns.course') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.lecturer_semester_schedule.columns.room') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lecturer['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['date_label'] }}</td>
                            <td class="text-center">{{ $row['day_name'] }}</td>
                            <td class="text-center">{{ $row['start_time'] }}</td>
                            <td class="text-center">{{ $row['end_time'] }}</td>
                            <td class="text-left">{{ $row['course_label'] }}</td>
                            <td class="text-center">{{ $row['room_name'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.lecturer_semester_schedule.empty_rows') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.lecturer_semester_schedule.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
