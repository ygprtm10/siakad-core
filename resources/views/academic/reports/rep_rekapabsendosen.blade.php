@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .recap-table th,
        .recap-table td {
            font-size: 9.5px;
            padding: 4px 6px;
        }

        .legend-block {
            font-size: 9.5px;
            margin-bottom: 12px;
        }

        .legend-title {
            font-weight: 700;
            margin-bottom: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Rekap Presensi Dosen (rep-rekapabsendosen); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @if ($class['show_kop'])
                @include('academic.reports._kop')
            @endif

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 20%; font-weight: 700;">{{ __('academic_reports.lecturer_attendance_recap.meta.period') }}</td>
                    <td style="width: 30%;">: {{ $class['period_label'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.lecturer_attendance_recap.meta.study_program') }}</td>
                    <td style="width: 32%;">: {{ $class['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_attendance_recap.meta.course') }}</td>
                    <td>: {{ $class['course_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_attendance_recap.meta.class_name') }}</td>
                    <td>: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_attendance_recap.meta.lecture_dates') }}</td>
                    <td>: {{ $class['date_range_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_attendance_recap.meta.sks') }}</td>
                    <td>: {{ $class['sks'] }}</td>
                </tr>
            </table>

            <table class="report-table recap-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_attendance_recap.columns.no') }}</th>
                        <th style="width: 20%;">{{ __('academic_reports.lecturer_attendance_recap.columns.nip') }}</th>
                        <th class="text-left">{{ __('academic_reports.lecturer_attendance_recap.columns.name') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.lecturer_attendance_recap.columns.alfa') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.lecturer_attendance_recap.columns.hadir') }}</th>
                        <th style="width: 14%;">{{ __('academic_reports.lecturer_attendance_recap.columns.percentage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($class['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nip'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['alfa'] }}</td>
                            <td class="text-center">{{ $row['hadir'] }}</td>
                            <td class="text-right">{{ $row['percentage_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.lecturer_attendance_recap.empty_rows') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="legend-block">
                <div class="legend-title">{{ __('academic_reports.lecturer_attendance_recap.legend.title') }}</div>
                <div>{{ __('academic_reports.lecturer_attendance_recap.legend.alfa') }}</div>
                <div>{{ __('academic_reports.lecturer_attendance_recap.legend.hadir') }}</div>
            </div>

            <table class="signature-table">
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="width: 40%;">
                        <div>{{ $class['city_date_label'] }}</div>
                        <div style="font-weight: 600;">{{ $class['head_title'] }}</div>
                        <div style="height: 52px; display: flex; align-items: center; justify-content: center;">
                            @if (! empty($class['signature_data_uri']))
                                <img src="{{ $class['signature_data_uri'] }}" alt="TTD" class="signature-img">
                            @endif
                        </div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $class['head_name'] }}</div>
                        <div>{{ $class['head_id_label'] }} {{ $class['head_id_number'] }}</div>
                    </td>
                </tr>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.lecturer_attendance_recap.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
