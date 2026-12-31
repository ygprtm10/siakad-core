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
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 10px;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Daftar Kurikulum Program Studi (rep-kurikulumprodi); logic-free Blade template -->
    <div class="sheet">
        @if ($report['is_empty'])
            <div class="empty-warning-banner">
                {{ __('academic_reports.curriculum_program.empty_banner') }}
            </div>
        @endif

        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.curriculum_program.meta.study_program') }}</td>
                <td style="width: 42%;">: {{ $report['study_program_name'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.curriculum_program.meta.total_sks') }}</td>
                <td style="width: 24%;">: {{ $report['total_sks'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.curriculum_program.meta.curriculum_year') }}</td>
                <td colspan="3">: {{ $report['curriculum_year'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic_reports.curriculum_program.columns.no') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.curriculum_program.columns.code') }}</th>
                    <th class="text-left">{{ __('academic_reports.curriculum_program.columns.course_name') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.curriculum_program.columns.concentration') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.curriculum_program.columns.sks') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.curriculum_program.columns.min_grade') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.curriculum_program.columns.semester') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.curriculum_program.columns.type') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.curriculum_program.columns.is_package') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td class="text-left">{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['concentration_name'] }}</td>
                        <td class="text-center">{{ $row['sks'] }}</td>
                        <td class="text-center">{{ $row['min_grade'] }}</td>
                        <td class="text-center">{{ $row['semester'] }}</td>
                        <td class="text-center">{{ $row['type_label'] }}</td>
                        <td class="text-center">{{ $row['is_package_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.curriculum_program.empty_row') }}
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
