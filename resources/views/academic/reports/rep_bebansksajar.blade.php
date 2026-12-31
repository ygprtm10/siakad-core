@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .sks-recap-table th,
        .sks-recap-table td {
            font-size: 9px;
            padding: 4px 6px;
        }

        .sks-recap-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Rekapitulasi Beban SKS Ajar Dosen (rep-bebansksajar, 5 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.lecturer_teaching_sks_recap.meta.period') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['period_label'] }}</td>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.lecturer_teaching_sks_recap.meta.unit') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['unit_label'] }}</td>
            </tr>
        </table>

        <table class="report-table sks-recap-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.lecturer_teaching_sks_recap.columns.no') }}</th>
                    <th style="width: 18%;">{{ __('academic_reports.lecturer_teaching_sks_recap.columns.nip') }}</th>
                    <th style="width: 16%;">{{ __('academic_reports.lecturer_teaching_sks_recap.columns.nidn') }}</th>
                    <th class="text-left">{{ __('academic_reports.lecturer_teaching_sks_recap.columns.name') }}</th>
                    <th style="width: 16%;">{{ __('academic_reports.lecturer_teaching_sks_recap.columns.total_sks') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-center">{{ $row['nidn'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-right">{{ $row['total_sks_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.lecturer_teaching_sks_recap.empty') }}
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
