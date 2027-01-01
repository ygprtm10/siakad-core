@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .recap-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .recap-meta td {
            padding: 2px 4px;
            font-size: 9.5px;
            vertical-align: top;
        }

        .recap-table {
            table-layout: fixed;
            width: 100%;
        }

        .recap-table th,
        .recap-table td {
            font-size: 9px;
            padding: 4px 6px;
            word-wrap: break-word;
        }

        .recap-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Daftar Mahasiswa Tugas Akhir (rep-mhsskripsi, 6 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="recap-meta">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.thesis_student_recap.meta.period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['period_label'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.thesis_student_recap.meta.thesis_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['thesis_type_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_student_recap.meta.unit') }}</td>
                <td>: {{ $report['meta']['unit_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_student_recap.meta.thesis_stage') }}</td>
                <td>: {{ $report['meta']['thesis_stage_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_student_recap.meta.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year_label'] }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>

        <table class="report-table recap-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.thesis_student_recap.columns.no') }}</th>
                    <th style="width: 15%;">{{ __('academic_reports.thesis_student_recap.columns.nim') }}</th>
                    <th class="text-left" style="width: 26%;">{{ __('academic_reports.thesis_student_recap.columns.name') }}</th>
                    <th class="text-left" style="width: 25%;">{{ __('academic_reports.thesis_student_recap.columns.study_program') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.thesis_student_recap.columns.entry_year') }}</th>
                    <th style="width: 17%;">{{ __('academic_reports.thesis_student_recap.columns.stage') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['study_program_label'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center">{{ $row['stage_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_student_recap.empty') }}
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
