@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .do-table th,
        .do-table td {
            border: 1px solid #18181B;
            padding: 3.5px 5px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .do-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .criteria-strip {
            border: 1px solid #D4D4D8;
            background: #F4F4F5;
            padding: 5px 8px;
            font-size: 9px;
            margin-bottom: 8px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Mahasiswa Rekomendasi DO (rep-terancamdo); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.dropout_risk.fields.unit') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.dropout_risk.fields.period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['period'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.dropout_risk.fields.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.dropout_risk.summary.total') }}</td>
                <td>: {{ $report['summary']['total'] }}</td>
            </tr>
        </table>

        <div class="criteria-strip">
            <strong>{{ __('academic_reports.dropout_risk.criteria.label') }}:</strong>
            {{ $report['meta']['criteria'] }}
        </div>

        <table class="report-table do-table">
            <thead>
                <tr>
                    <th style="width: 3.5%;">{{ __('academic_reports.dropout_risk.columns.no') }}</th>
                    <th style="width: 9.5%;">{{ __('academic_reports.dropout_risk.columns.nim') }}</th>
                    <th class="text-left" style="width: 15%;">{{ __('academic_reports.dropout_risk.columns.name') }}</th>
                    <th class="text-left" style="width: 13%;">{{ __('academic_reports.dropout_risk.columns.study_program') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.dropout_risk.columns.entry_year') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.dropout_risk.columns.semester') }}</th>
                    <th style="width: 7.5%;">{{ __('academic_reports.dropout_risk.columns.status') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.dropout_risk.columns.leave_count') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.dropout_risk.columns.study_duration') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.dropout_risk.columns.passed_sks') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.dropout_risk.columns.ipk') }}</th>
                    <th class="text-left" style="width: 13.5%;">{{ __('academic_reports.dropout_risk.columns.reason') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center">{{ $row['semester'] }}</td>
                        <td class="text-center">{{ $row['status'] }}</td>
                        <td class="text-center">{{ $row['leave_count'] }}</td>
                        <td class="text-center">{{ $row['study_duration_label'] }}</td>
                        <td class="text-center">{{ $row['passed_sks'] }}</td>
                        <td class="text-center">{{ $row['ipk'] }}</td>
                        <td class="text-left">{{ $row['reason'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.dropout_risk.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="signature-table">
            <tr>
                <td style="width: 66%;"></td>
                <td style="width: 34%;">
                    <div>{{ $report['footer_date_label'] }}</div>
                    <div style="font-weight: 600; margin-top: 2px;">{{ $report['meta']['unit'] }}</div>
                    <div style="height: 44px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">
                        {{ $report['kop']['signatory']['name'] ?: '........................................' }}
                    </div>
                    @if (! empty($report['kop']['signatory']['id_number']))
                        <div>{{ __('academic_reports.krs.nip_prefix', ['nip' => $report['kop']['signatory']['id_number']]) }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
