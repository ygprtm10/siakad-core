@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Rekap Angket Mahasiswa (rep-rekapedommhs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.edom_recap.meta.period') }}</td>
                <td style="width: 34%;">: {{ $report['period_label'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.edom_recap.meta.unit') }}</td>
                <td style="width: 34%;">: {{ $report['unit_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.edom_recap.meta.status') }}</td>
                <td colspan="3">: {{ $report['status_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic_reports.edom_recap.columns.no') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.edom_recap.columns.nim') }}</th>
                    <th class="text-left" style="width: 19%;">{{ __('academic_reports.edom_recap.columns.name') }}</th>
                    <th class="text-left" style="width: 16%;">{{ __('academic_reports.edom_recap.columns.study_program') }}</th>
                    <th class="text-left" style="width: 20%;">{{ __('academic_reports.edom_recap.columns.class') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.edom_recap.columns.lecturer_count') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.edom_recap.columns.filled_count') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.edom_recap.columns.valid_count') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.edom_recap.columns.invalid_count') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['study_program_name'] }}</td>
                        <td class="text-left">{{ $row['class_label'] }}</td>
                        <td class="text-center">{{ $row['lecturer_count'] }}</td>
                        <td class="text-center">{{ $row['filled_count'] }}</td>
                        <td class="text-center">{{ $row['valid_count'] }}</td>
                        <td class="text-center">{{ $row['invalid_count'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.edom_recap.empty') }}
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
