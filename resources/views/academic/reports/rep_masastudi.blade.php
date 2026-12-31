@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .duration-table th,
        .duration-table td {
            border: 1px solid #18181B;
            padding: 3px 4px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .duration-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Masa Studi (rep-masastudi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.study_duration.fields.period') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.study_duration.fields.student_status') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['student_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.study_duration.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.study_duration.fields.semester_status') }}</td>
                <td>: {{ $report['meta']['semester_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.study_duration.fields.entry_year') }}</td>
                <td colspan="3">: {{ $report['meta']['entry_year'] }}</td>
            </tr>
        </table>

        <table class="report-table duration-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic_reports.study_duration.columns.no') }}</th>
                    <th style="width: 8.5%;">{{ __('academic_reports.study_duration.columns.nim') }}</th>
                    <th class="text-left" style="width: 15%;">{{ __('academic_reports.study_duration.columns.name') }}</th>
                    <th style="width: 8.5%;">{{ __('academic_reports.study_duration.columns.student_status') }}</th>
                    <th style="width: 8.5%;">{{ __('academic_reports.study_duration.columns.semester_status') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.study_duration.columns.entry_period') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.study_duration.columns.latest_period') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.study_duration.columns.entry_date') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.study_duration.columns.exit_date') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.study_duration.columns.semester') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.study_duration.columns.ipk') }}</th>
                    <th class="text-left" style="width: 12.5%;">{{ __('academic_reports.study_duration.columns.study_duration') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['student_status_label'] }}</td>
                        <td class="text-center">{{ $row['semester_status_label'] }}</td>
                        <td class="text-center">{{ $row['entry_period_label'] }}</td>
                        <td class="text-center">{{ $row['latest_period_label'] }}</td>
                        <td class="text-center">{{ $row['entry_date_label'] }}</td>
                        <td class="text-center">{{ $row['exit_date_label'] }}</td>
                        <td class="text-center">{{ $row['semester'] }}</td>
                        <td class="text-center">{{ $row['ipk'] }}</td>
                        <td class="text-left">{{ $row['study_duration_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.study_duration.empty') }}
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
