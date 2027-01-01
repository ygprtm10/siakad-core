@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .count-table th,
        .count-table td {
            font-size: 9.5px;
            padding: 5px 6px;
        }

        .count-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
        }

        .total-row td {
            font-weight: 700;
            background: #F9FAFB;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Jumlah Mahasiswa Tugas Akhir (rep-totalmhsskripsi, 5 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.thesis_student_count.meta.period') }}</td>
                <td>: {{ $report['meta']['period_label'] }}</td>
            </tr>
        </table>

        <table class="report-table count-table">
            <thead>
                <tr>
                    <th style="width: 7%;">{{ __('academic_reports.thesis_student_count.columns.no') }}</th>
                    <th class="text-left" style="width: 41%;">{{ __('academic_reports.thesis_student_count.columns.study_program') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.thesis_student_count.columns.entry_year') }}</th>
                    <th style="width: 22%;">{{ __('academic_reports.thesis_student_count.columns.study_system') }}</th>
                    <th style="width: 16%;">{{ __('academic_reports.thesis_student_count.columns.student_count') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['study_program_name'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center">{{ $row['study_system_label'] }}</td>
                        <td class="text-right">{{ $row['student_count'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_student_count.empty') }}
                        </td>
                    </tr>
                @endforelse
                <tr class="total-row">
                    <td colspan="4" class="text-center">{{ __('academic_reports.thesis_student_count.total_label') }}</td>
                    <td class="text-right">{{ $report['total_count'] }}</td>
                </tr>
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
