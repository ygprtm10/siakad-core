@extends('academic.reports._layout')

@section('content')
    <!-- Printable Daftar Mahasiswa Bimbingan report (rep-mhspa); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.reports.advisor_list.meta.study_program') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.reports.advisor_list.meta.advisor_status') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['advisor_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports.advisor_list.meta.krs_status') }}</td>
                <td>: {{ $report['meta']['krs_status'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports.advisor_list.meta.period') }}</td>
                <td>: {{ $report['meta']['period'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic.reports.advisor_list.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports.advisor_list.columns.nim') }}</th>
                    <th style="width: 14%;">{{ __('academic.reports.advisor_list.columns.name') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports.advisor_list.columns.study_program') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports.advisor_list.columns.entry_year') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports.advisor_list.columns.status_short') }}</th>
                    <th style="width: 4%;">{{ __('academic.reports.advisor_list.columns.semester') }}</th>
                    <th style="width: 4%;">{{ __('academic.reports.advisor_list.columns.sks') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports.advisor_list.columns.max_credits') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports.advisor_list.columns.total_sks') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports.advisor_list.columns.ips') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports.advisor_list.columns.ipk') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.advisor_list.columns.krs_approved') }}</th>
                    <th style="width: 16%;">{{ __('academic.reports.advisor_list.columns.advisor') }}</th>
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
                        <td class="text-center">{{ $row['status_short'] }}</td>
                        <td class="text-center">{{ $row['semester_number'] }}</td>
                        <td class="text-right">{{ $row['semester_credits'] }}</td>
                        <td class="text-right">{{ $row['max_credit_limit'] }}</td>
                        <td class="text-right">{{ $row['total_credits'] }}</td>
                        <td class="text-right">{{ $row['ips'] }}</td>
                        <td class="text-right">{{ $row['ipk'] }}</td>
                        <td class="text-center">
                            @if ($row['is_krs_approved'])
                                <span style="color: #15803D; font-weight: 700;">&#10003;</span>
                            @else
                                <span style="color: #B91C1C; font-weight: 700;">&#10007;</span>
                            @endif
                        </td>
                        <td class="text-left">{{ $row['advisor'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="text-center">
                            {{ __('academic.reports.advisor_list.empty') }}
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
