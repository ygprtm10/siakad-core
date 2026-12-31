@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .transfer-header-block {
            text-align: center;
            margin: 4px 0 10px 0;
        }

        .transfer-header-line {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
        }

        .transfer-table th,
        .transfer-table td {
            border: 1px solid #18181B;
            padding: 3.5px 5px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .transfer-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Daftar Mahasiswa Pindahan (rep-daftarmhstransfer); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="transfer-header-block">
            <div class="transfer-header-line" style="font-size: 12.5px;">{{ $report['heading'] }}</div>
            <div class="transfer-header-line">{{ $report['subheading_registration'] }}</div>
            <div class="transfer-header-line">{{ $report['subheading_unit'] }}</div>
            <div class="transfer-header-line">{{ $report['subheading_cohort'] }}</div>
        </div>

        <table class="report-table transfer-table">
            <thead>
                <tr>
                    <th style="width: 3.5%;">{{ __('academic_reports.transfer_students.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.transfer_students.columns.nim') }}</th>
                    <th class="text-left" style="width: 15%;">{{ __('academic_reports.transfer_students.columns.name') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.transfer_students.columns.entry_period') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.transfer_students.columns.education_level') }}</th>
                    <th class="text-left" style="width: 12%;">{{ __('academic_reports.transfer_students.columns.study_program') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.transfer_students.columns.registration_type') }}</th>
                    <th class="text-left" style="width: 14%;">{{ __('academic_reports.transfer_students.columns.origin_university') }}</th>
                    <th class="text-left" style="width: 11.5%;">{{ __('academic_reports.transfer_students.columns.origin_study_program') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.transfer_students.columns.origin_gpa') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.transfer_students.columns.recognized_credits') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['entry_period_code'] }}</td>
                        <td class="text-center">{{ $row['education_level'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['registration_type'] }}</td>
                        <td class="text-left">{{ $row['origin_university'] }}</td>
                        <td class="text-left">{{ $row['origin_study_program'] }}</td>
                        <td class="text-center">{{ $row['origin_gpa'] }}</td>
                        <td class="text-center">{{ $row['recognized_credits'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.transfer_students.empty') }}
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
