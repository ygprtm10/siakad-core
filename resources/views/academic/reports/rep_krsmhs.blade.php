@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .krs-status-header {
            text-align: center;
            margin: 4px 0 10px 0;
        }

        .krs-status-line {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Status KRS Mahasiswa (rep-krsmhs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="krs-status-header">
            <div class="krs-status-line" style="font-size: 12px;">{{ $report['heading'] }}</div>
            <div class="krs-status-line">{{ $report['subheading_unit'] }}</div>
            <div class="krs-status-line">{{ $report['subheading_period'] }} · {{ $report['subheading_cohort'] }}</div>
            <div class="krs-status-line">{{ __('academic_reports.krs_status.fields.lecture_system') }}: {{ $report['subheading_system'] }}</div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4.5%;">{{ __('academic_reports.krs_status.columns.no') }}</th>
                    <th style="width: 11.5%;">{{ __('academic_reports.krs_status.columns.nim') }}</th>
                    <th class="text-left" style="width: 19%;">{{ __('academic_reports.krs_status.columns.name') }}</th>
                    <th class="text-left" style="width: 15%;">{{ __('academic_reports.krs_status.columns.study_program') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('academic_reports.krs_status.columns.advisor') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.krs_status.columns.student_status') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.krs_status.columns.semester_status') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.krs_status.columns.total_sks') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.krs_status.columns.max_sks') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-left">{{ $row['advisor_name'] }}</td>
                        <td class="text-center">{{ $row['student_status_code'] }}</td>
                        <td class="text-center">{{ $row['semester_status_code'] }}</td>
                        <td class="text-center">{{ $row['total_sks'] }}</td>
                        <td class="text-center">{{ $row['max_sks'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.krs_status.empty') }}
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
