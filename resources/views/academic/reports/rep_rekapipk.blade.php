@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .empty-warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 12px;
            border-radius: 3px;
        }

        .rekap-sub-label {
            font-size: 8.5px;
            color: #3F3F46;
            font-weight: 400;
        }

        .rekap-total-row td {
            background: #F4F4F5;
            font-weight: 700;
        }

        .rekap-sign-block {
            width: 100%;
            margin-top: 18px;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.5;
        }

        .rekap-sign-block .rekap-sign-prodi {
            font-weight: 700;
            margin-top: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Rekap Laporan IPK (rep-rekapipk, 2-row grouped header, 7 leaf cols); logic-free Blade template -->
    <div class="sheet">
        @if (empty($report['rows']))
            <div class="empty-warning-banner">
                {{ __('academic_reports.gpa_recap.empty_banner') }}
            </div>
        @endif

        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.unit') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['study_program_name'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.curriculum') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['curriculum_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.education_level') }}</td>
                <td>: {{ $report['meta']['education_level_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.entry_period') }}</td>
                <td>: {{ $report['meta']['entry_period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.admission_path') }}</td>
                <td>: {{ $report['meta']['admission_path_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.admission_wave') }}</td>
                <td>: {{ $report['meta']['admission_wave_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_recap.meta.study_system') }}</td>
                <td colspan="3">: {{ $report['meta']['study_system_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 14%;">{{ __('academic_reports.gpa_recap.columns.no') }}</th>
                    <th colspan="4">{{ __('academic_reports.gpa_recap.columns.gpa_range') }}</th>
                    <th rowspan="2" style="width: 15%;">{{ __('academic_reports.gpa_recap.columns.total_students') }}</th>
                    <th rowspan="2" style="width: 15%;">{{ __('academic_reports.gpa_recap.columns.avg_gpa') }}</th>
                </tr>
                <tr>
                    <th style="width: 14%;">{{ __('academic_reports.gpa_recap.columns.b1') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.gpa_recap.columns.b2') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.gpa_recap.columns.b3') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.gpa_recap.columns.b4') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="{{ $report['show_row_labels'] ? 'text-left' : 'text-center' }}">
                            <span>{{ $row['no'] }}</span>
                            @if ($report['show_row_labels'])
                                <div class="rekap-sub-label">{{ $row['label'] }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $row['b1'] }}</td>
                        <td class="text-center">{{ $row['b2'] }}</td>
                        <td class="text-center">{{ $row['b3'] }}</td>
                        <td class="text-center">{{ $row['b4'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['total_students'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['avg_gpa_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.gpa_recap.empty_banner') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="rekap-total-row">
                    <td class="text-center">{{ __('academic_reports.gpa_recap.columns.total_label') }}</td>
                    <td class="text-center">{{ $report['totals']['total_b1'] }}</td>
                    <td class="text-center">{{ $report['totals']['total_b2'] }}</td>
                    <td class="text-center">{{ $report['totals']['total_b3'] }}</td>
                    <td class="text-center">{{ $report['totals']['total_b4'] }}</td>
                    <td class="text-center">{{ $report['totals']['grand_total_students'] }}</td>
                    <td class="text-center">{{ $report['totals']['overall_avg_gpa_label'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="rekap-sign-block">
            <div>{{ $report['city_date_label'] }}</div>
            <div class="rekap-sign-prodi">{{ $report['meta']['study_program_name'] }}</div>
        </div>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
