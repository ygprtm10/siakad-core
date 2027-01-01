@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .ipk-sign-block {
            width: 100%;
            margin-top: 18px;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.5;
        }

        .ipk-sign-block .ipk-sign-prodi {
            font-weight: 700;
            margin-top: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait IPK Mahasiswa (rep-ipk, 7 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.student_gpa.meta.study_program') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['study_program_name'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.student_gpa.meta.entry_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['entry_period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_gpa.meta.admission_path') }}</td>
                <td>: {{ $report['meta']['admission_path_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.student_gpa.meta.admission_wave') }}</td>
                <td>: {{ $report['meta']['admission_wave_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_gpa.meta.study_system') }}</td>
                <td>: {{ $report['meta']['study_system_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.student_gpa.meta.student_status') }}</td>
                <td>: {{ $report['meta']['student_status_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_gpa.meta.semester_status') }}</td>
                <td colspan="3">: {{ $report['meta']['semester_status_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.student_gpa.columns.no') }}</th>
                    <th style="width: 15%;">{{ __('academic_reports.student_gpa.columns.nim') }}</th>
                    <th class="text-left" style="width: 27%;">{{ __('academic_reports.student_gpa.columns.name') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.student_gpa.columns.admission_path') }}</th>
                    <th style="width: 13%;">{{ __('academic_reports.student_gpa.columns.admission_wave') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.student_gpa.columns.study_system') }}</th>
                    <th style="width: 11%;">{{ $report['meta']['gpa_column_label'] }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center" style="font-family: monospace;">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['admission_path'] }}</td>
                        <td class="text-center">{{ $row['admission_wave'] }}</td>
                        <td class="text-center">{{ $row['study_system'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['gpa_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.student_gpa.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="ipk-sign-block">
            <div>{{ $report['city_date_label'] }}</div>
            <div class="ipk-sign-prodi">{{ $report['meta']['study_program_name'] }}</div>
        </div>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
