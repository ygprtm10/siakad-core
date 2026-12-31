@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Monitoring Absensi Mahasiswa (rep-absensimhs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title" style="text-decoration: underline; text-transform: none;">{{ $report['heading'] }}</h1>

        <table class="meta-table" style="width: 58%; margin-bottom: 10px;">
            <tr>
                <td style="width: 34%; font-weight: 700;">{{ __('academic_reports.attendance_monitoring.meta.period') }}</td>
                <td>: {{ $report['meta']['period'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.attendance_monitoring.meta.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.attendance_monitoring.meta.up_to_meeting') }}</td>
                <td>: {{ $report['meta']['up_to_meeting'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic_reports.attendance_monitoring.columns.no') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.attendance_monitoring.columns.nim') }}</th>
                    <th class="text-left" style="width: 21%;">{{ __('academic_reports.attendance_monitoring.columns.name') }}</th>
                    <th class="text-left" style="width: 20%;">{{ __('academic_reports.attendance_monitoring.columns.email') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.attendance_monitoring.columns.phone') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.attendance_monitoring.columns.semester') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.attendance_monitoring.columns.alfa') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.attendance_monitoring.columns.hadir') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.attendance_monitoring.columns.ijin') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.attendance_monitoring.columns.sakit') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['email'] }}</td>
                        <td class="text-center">{{ $row['phone'] }}</td>
                        <td class="text-center">{{ $row['semester'] }}</td>
                        <td class="text-center">{{ $row['alfa'] }}</td>
                        <td class="text-center">{{ $row['hadir'] }}</td>
                        <td class="text-center">{{ $row['ijin'] }}</td>
                        <td class="text-center">{{ $row['sakit'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.attendance_monitoring.empty') }}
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
