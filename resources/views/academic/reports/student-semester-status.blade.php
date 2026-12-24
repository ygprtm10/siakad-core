@extends('academic.reports._layout')

@section('content')
    <!-- Printable Status Semester Mahasiswa report (rep-statussemester); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.reports.student_semester_status.fields.period') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.reports.student_semester_status.fields.entry_year') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['entry_year'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports.student_semester_status.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports.student_semester_status.fields.status') }}</td>
                <td>: {{ $report['meta']['status'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic.reports.admin_reports.columns.no') }}</th>
                    <th style="width: 11%;">{{ __('academic.reports.admin_reports.columns.nim') }}</th>
                    <th>{{ __('academic.reports.admin_reports.columns.name') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports.admin_reports.columns.entry_year') }}</th>
                    @if ($report['show_contact'])
                        <th style="width: 18%;">{{ __('academic.reports.admin_reports.columns.contact') }}</th>
                    @endif
                    <th style="width: 11%;">{{ __('academic.reports.admin_reports.columns.status') }}</th>
                    <th style="width: 11%;">{{ __('academic.reports.admin_reports.columns.krs') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.admin_reports.columns.semester_credits') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports.admin_reports.columns.ips') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports.admin_reports.columns.ipk') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.admin_reports.columns.max_credit_limit') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        @if ($report['show_contact'])
                            <td class="text-left">{{ $row['contact'] }}</td>
                        @endif
                        <td class="text-center">{{ $row['status'] }}</td>
                        <td class="text-center">{{ $row['krs_status'] }}</td>
                        <td class="text-right">{{ $row['semester_credits'] }}</td>
                        <td class="text-right">{{ $row['ips'] }}</td>
                        <td class="text-right">{{ $row['ipk'] }}</td>
                        <td class="text-right">{{ $row['max_credit_limit'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['show_contact'] ? 11 : 10 }}" class="text-center">
                            {{ __('academic.reports.admin_reports.empty') }}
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
