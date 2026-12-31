@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .blocks-header-block {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .blocks-header-line {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Cekal Mahasiswa (rep-cekalmhs); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="blocks-header-block">
            <div class="blocks-header-line" style="font-size: 12.5px;">{{ $report['heading'] }}</div>
            <div class="blocks-header-line">{{ $report['subheading_program'] }}</div>
            <div class="blocks-header-line">{{ $report['subheading_period'] }}</div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 6%;">{{ __('academic_reports.student_blocks.columns.no') }}</th>
                    <th rowspan="2" class="text-left" style="width: 28%;">{{ __('academic_reports.student_blocks.columns.name') }}</th>
                    <th rowspan="2" style="width: 16%;">{{ __('academic_reports.student_blocks.columns.nim') }}</th>
                    <th colspan="4" style="width: 50%;">{{ __('academic_reports.student_blocks.columns.cekal') }}</th>
                </tr>
                <tr>
                    <th style="width: 12.5%;">{{ __('academic_reports.student_blocks.columns.academic') }}</th>
                    <th style="width: 12.5%;">{{ __('academic_reports.student_blocks.columns.student_affairs') }}</th>
                    <th style="width: 12.5%;">{{ __('academic_reports.student_blocks.columns.finance') }}</th>
                    <th style="width: 12.5%;">{{ __('academic_reports.student_blocks.columns.library') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['academic_label'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['student_affairs_label'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['finance_label'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['library_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.student_blocks.empty') }}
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
