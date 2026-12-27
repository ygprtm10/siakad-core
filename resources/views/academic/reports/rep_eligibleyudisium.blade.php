@extends('academic.reports._layout')

@section('content')
    <!-- Printable A4 MAHASISWA ELIGIBLE YUDISIUM report (rep-eligibleyudisium); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('yudisium.eligibility.filters.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['academic_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('yudisium.eligibility.filters.eligibility_status') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['eligibility_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('yudisium.eligibility.filters.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('yudisium.eligibility.filters.participant_status') }}</td>
                <td>: {{ $report['meta']['participant_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('yudisium.eligibility.filters.entry_period') }}</td>
                <td colspan="3">: {{ $report['meta']['entry_period'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('yudisium.eligibility.report.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('yudisium.eligibility.report.columns.nim') }}</th>
                    <th style="width: 13%;">{{ __('yudisium.eligibility.report.columns.student_name') }}</th>
                    <th style="width: 12%;">{{ __('yudisium.eligibility.report.columns.study_program') }}</th>
                    <th style="width: 11%;">{{ __('yudisium.eligibility.report.columns.study_duration') }}</th>
                    <th style="width: 5%;">{{ __('yudisium.eligibility.report.columns.passed_credits') }}</th>
                    <th style="width: 5%;">{{ __('yudisium.eligibility.report.columns.passed_ipk') }}</th>
                    <th style="width: 8%;">{{ __('yudisium.eligibility.report.columns.thesis') }}</th>
                    <th style="width: 5%;">{{ __('yudisium.eligibility.report.columns.remaining_mandatory') }}</th>
                    <th style="width: 7%;">{{ __('yudisium.eligibility.report.columns.bill_free') }}</th>
                    <th style="width: 8%;">{{ __('yudisium.eligibility.report.columns.status') }}</th>
                    <th style="width: 14%;">{{ __('yudisium.eligibility.report.columns.notes') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-left">{{ $row['study_duration'] }}</td>
                        <td class="text-center">{{ $row['passed_credits'] }}</td>
                        <td class="text-center">{{ $row['ipk_formatted'] }}</td>
                        <td class="text-center">{{ $row['thesis_status'] }}</td>
                        <td class="text-center">{{ $row['remaining_mandatory'] }}</td>
                        <td class="text-center">{{ $row['bill_free_label'] }}</td>
                        <td class="text-center" style="font-weight: 700;">{{ $row['status_label'] }}</td>
                        <td class="text-left">
                            @foreach ($row['reasons'] as $reason)
                                <div>- {{ $reason }}</div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center">
                            {{ __('yudisium.eligibility.report.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
