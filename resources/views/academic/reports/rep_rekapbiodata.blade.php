@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .biodata-recap-table th,
        .biodata-recap-table td {
            font-size: 8.5px;
            padding: 3.5px 5px;
        }

        .biodata-recap-table tr.lvl-0 td {
            font-weight: 700;
            background: #F4F4F5;
        }

        .biodata-recap-table tr.lvl-1 td {
            font-weight: 700;
            background: #FAFAFA;
        }

        .biodata-recap-table tr.lvl-0 td.unit-cell {
            padding-left: 6px;
        }

        .biodata-recap-table tr.lvl-1 td.unit-cell {
            padding-left: 16px;
        }

        .biodata-recap-table tr.lvl-2 td.unit-cell {
            padding-left: 28px;
            font-weight: 400;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape REKAP BIODATA MAHASISWA (rep-rekapbiodata, 13 leaf cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_biodata_recap.meta.unit') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['unit_label'] }}</td>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_biodata_recap.meta.entry_period') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['entry_period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_biodata_recap.meta.study_system') }}</td>
                <td>: {{ $report['meta']['study_system_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.student_biodata_recap.meta.student_status') }}</td>
                <td>: {{ $report['meta']['student_status_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_biodata_recap.meta.semester_status') }}</td>
                <td colspan="3">: {{ $report['meta']['semester_status_label'] }}</td>
            </tr>
        </table>

        <table class="report-table biodata-recap-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">{{ __('academic_reports.student_biodata_recap.columns.no') }}</th>
                    <th rowspan="2" class="text-left" style="width: 24%;">{{ __('academic_reports.student_biodata_recap.columns.study_program') }}</th>
                    <th rowspan="2" style="width: 7%;">{{ __('academic_reports.student_biodata_recap.columns.total_students') }}</th>
                    <th colspan="2">{{ __('academic_reports.student_biodata_recap.columns.address') }}</th>
                    <th colspan="2">{{ __('academic_reports.student_biodata_recap.columns.email') }}</th>
                    <th colspan="2">{{ __('academic_reports.student_biodata_recap.columns.phone') }}</th>
                    <th colspan="2">{{ __('academic_reports.student_biodata_recap.columns.nik') }}</th>
                    <th colspan="2">{{ __('academic_reports.student_biodata_recap.columns.biodata_update') }}</th>
                </tr>
                <tr>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.count') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.percent') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.count') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.percent') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.count') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.percent') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.count') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.percent') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.count') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.student_biodata_recap.columns.percent') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr class="{{ $row['css_class'] }}">
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left unit-cell">{{ $row['name'] }}</td>
                        <td class="text-right">{{ $row['total_students'] }}</td>
                        <td class="text-right">{{ $row['address_count'] }}</td>
                        <td class="text-right">{{ $row['address_pct_label'] }}</td>
                        <td class="text-right">{{ $row['email_count'] }}</td>
                        <td class="text-right">{{ $row['email_pct_label'] }}</td>
                        <td class="text-right">{{ $row['phone_count'] }}</td>
                        <td class="text-right">{{ $row['phone_pct_label'] }}</td>
                        <td class="text-right">{{ $row['nik_count'] }}</td>
                        <td class="text-right">{{ $row['nik_pct_label'] }}</td>
                        <td class="text-right">{{ $row['biodata_update_count'] }}</td>
                        <td class="text-right">{{ $row['biodata_update_pct_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.student_biodata_recap.empty') }}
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
