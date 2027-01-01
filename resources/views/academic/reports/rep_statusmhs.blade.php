@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .status-mhs-total-row td {
            font-weight: 700;
            background: #F4F4F5;
        }

        .status-mhs-sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }

        .status-mhs-sign-table td {
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait REKAPITULASI MAHASISWA BERDASARKAN STATUS AKADEMIK (rep-statusmhs, 5 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.student_status_recap.meta.study_program') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['study_program_name'] }}</td>
                <td style="width: 20%; font-weight: 700;">{{ __('academic_reports.student_status_recap.meta.student_status') }}</td>
                <td style="width: 28%;">: {{ $report['meta']['student_status_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_status_recap.meta.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year_label'] }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 7%;">{{ __('academic_reports.student_status_recap.columns.no') }}</th>
                    <th class="text-left" style="width: 41%;">{{ __('academic_reports.student_status_recap.columns.study_program') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.student_status_recap.columns.entry_year') }}</th>
                    <th style="width: 24%;">{{ __('academic_reports.student_status_recap.columns.student_status') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.student_status_recap.columns.count') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['study_program_name'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                        <td class="text-right">{{ $row['count'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.student_status_recap.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="status-mhs-total-row">
                    <td colspan="4" class="text-right">{{ __('academic_reports.student_status_recap.columns.total') }}</td>
                    <td class="text-right">{{ $report['total_count'] }}</td>
                </tr>
            </tfoot>
        </table>

        <table class="status-mhs-sign-table">
            <tr>
                <td style="width: 62%;"></td>
                <td style="width: 38%; text-align: right;">
                    <div>{{ $report['city_date_label'] }}</div>
                    <div style="margin-top: 2px; font-weight: 700;">{{ $report['study_program_name'] }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
