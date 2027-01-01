@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .status-sem-table th,
        .status-sem-table td {
            font-size: 8.5px;
            padding: 3.5px 4.5px;
        }

        .status-sem-sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .status-sem-sign-table td {
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape LAPORAN STATUS SEMESTER MAHASISWA (rep-statussemester, 14 cols); logic-free Blade template -->
    @foreach ($report['pages'] as $pageRows)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_semester_status.meta.study_program') }}</td>
                    <td style="width: 35%;">: {{ $report['meta']['study_program_name'] }}</td>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_semester_status.meta.semester_status') }}</td>
                    <td style="width: 35%;">: {{ $report['meta']['semester_status_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_semester_status.meta.academic_period') }}</td>
                    <td>: {{ $report['meta']['period_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_semester_status.meta.krs_status') }}</td>
                    <td>: {{ $report['meta']['krs_status_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_semester_status.meta.entry_year') }}</td>
                    <td>: {{ $report['meta']['entry_year_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_semester_status.meta.study_system') }}</td>
                    <td>: {{ $report['meta']['study_system_label'] }}</td>
                </tr>
            </table>

            <table class="report-table status-sem-table">
                <thead>
                    <tr>
                        <th style="width: 3%;">{{ __('academic_reports.student_semester_status.columns.no') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.student_semester_status.columns.nim') }}</th>
                        <th class="text-left" style="width: 14%;">{{ __('academic_reports.student_semester_status.columns.name') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.student_semester_status.columns.entry_year') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.student_semester_status.columns.study_system') }}</th>
                        <th class="text-left" style="width: 14%;">{{ __('academic_reports.student_semester_status.columns.advisor') }}</th>
                        <th style="width: 5%;">{{ __('academic_reports.student_semester_status.columns.semester') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.student_semester_status.columns.semester_status') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.student_semester_status.columns.krs_status') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.student_semester_status.columns.sks_semester') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_semester_status.columns.max_sks') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_semester_status.columns.sks_taken') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_semester_status.columns.sks_passed') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_semester_status.columns.ips') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pageRows as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['entry_year'] }}</td>
                            <td class="text-center">{{ $row['study_system_label'] }}</td>
                            <td class="text-left">{{ $row['advisor_name'] }}</td>
                            <td class="text-center">{{ $row['semester'] }}</td>
                            <td class="text-center">{{ $row['semester_status_label'] }}</td>
                            <td class="text-center">{{ $row['krs_status_label'] }}</td>
                            <td class="text-right">{{ $row['sks_semester'] }}</td>
                            <td class="text-right">{{ $row['max_sks'] }}</td>
                            <td class="text-right">{{ $row['sks_taken'] }}</td>
                            <td class="text-right">{{ $row['sks_passed'] }}</td>
                            <td class="text-right">{{ $row['ips_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.student_semester_status.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($loop->last)
                <table class="status-sem-sign-table">
                    <tr>
                        <td style="width: 68%;"></td>
                        <td style="width: 32%; text-align: right;">
                            <div>{{ $report['city_date_label'] }}</div>
                            <div style="margin-top: 2px; font-weight: 700;">{{ $report['study_program_name'] }}</div>
                        </td>
                    </tr>
                </table>

                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            @endif
        </div>
    @endforeach
@endsection
