@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .monitoring-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .monitoring-meta-table td {
            padding: 2px 4px;
            font-size: 8.5px;
            vertical-align: top;
        }

        .monitoring-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        .monitoring-table th,
        .monitoring-table td {
            border: 1px solid #18181B;
            padding: 3px 3px;
            font-size: 6.8px;
            line-height: 1.25;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .monitoring-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .status-badge-yes {
            display: inline-block;
            background: #DCFCE7;
            color: #166534;
            border: 1px solid #86EFAC;
            border-radius: 3px;
            padding: 1px 5px;
            font-weight: 700;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .status-badge-no {
            display: inline-block;
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FCA5A5;
            border-radius: 3px;
            padding: 1px 5px;
            font-weight: 700;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .lecturer-list {
            margin: 0;
            padding-left: 10px;
        }

        .lecturer-list li {
            margin: 0 0 1px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Shared Printable A4 Landscape 17-Column Monitoring Syarat & Validasi Report (TA & Proposal); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['report_title'] }}</h1>

        <table class="monitoring-meta-table">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.thesis_requirement_monitoring.meta.start_period') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['start_period_label'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.thesis_requirement_monitoring.meta.requirement_status') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['requirement_status_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_requirement_monitoring.meta.study_program') }}</td>
                <td>: {{ $report['meta']['study_program_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_requirement_monitoring.meta.thesis_type') }}</td>
                <td>: {{ $report['meta']['thesis_type_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_requirement_monitoring.meta.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.thesis_requirement_monitoring.meta.stage') }}</td>
                <td>: {{ $report['meta']['stage_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ $report['meta']['status_meta_heading'] }}</td>
                <td>: {{ $report['meta']['status_label'] }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>

        <table class="report-table monitoring-table">
            <thead>
                <tr>
                    <th style="width: 2.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.no') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.entry_year') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.start_period') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.end_period') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.nim') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.name') }}</th>
                    <th style="width: 7.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.study_program') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.thesis_type') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.thesis_status') }}</th>
                    <th style="width: 6%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.stage') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.total_requirements') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.upload_requirements') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.non_upload_requirements') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.validated_requirements') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.all_validated') }}</th>
                    <th style="width: 9.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.examiners') }}</th>
                    <th style="width: 9.5%;">{{ __('academic_reports.thesis_requirement_monitoring.columns.advisors') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center">{{ $row['start_period'] }}</td>
                        <td class="text-center">{{ $row['end_period'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['thesis_type'] }}</td>
                        <td class="text-center">{{ $row['thesis_status'] }}</td>
                        <td class="text-left">{{ $row['stage'] }}</td>
                        <td class="text-center">{{ $row['total_requirements'] }}</td>
                        <td class="text-center">{{ $row['upload_requirements_count'] }}</td>
                        <td class="text-center">{{ $row['non_upload_requirements_count'] }}</td>
                        <td class="text-center">{{ $row['validated_ratio_label'] }}</td>
                        <td class="text-center">
                            @if ($row['is_all_validated'])
                                <span class="status-badge-yes">{{ $row['is_all_validated_label'] }}</span>
                            @else
                                <span class="status-badge-no">{{ $row['is_all_validated_label'] }}</span>
                            @endif
                        </td>
                        <td class="text-left">
                            @if (! empty($row['examiners']))
                                <ol class="lecturer-list">
                                    @foreach ($row['examiners'] as $examiner)
                                        <li>{{ $examiner }}</li>
                                    @endforeach
                                </ol>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-left">
                            @if (! empty($row['advisors']))
                                <ol class="lecturer-list">
                                    @foreach ($row['advisors'] as $advisor)
                                        <li>{{ $advisor }}</li>
                                    @endforeach
                                </ol>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="text-center">{{ __('academic_reports.thesis_requirement_monitoring.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
