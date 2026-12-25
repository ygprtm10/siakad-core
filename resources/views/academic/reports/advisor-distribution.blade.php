@extends('academic.reports._layout')

@section('content')
    <!-- Printable Distribusi Dosen Wali report (rep-distribusidosenwali); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports.advisor_distribution.fields.period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.reports.advisor_distribution.fields.unit') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['unit'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic.reports.advisor_distribution.columns.no') }}</th>
                    <th style="width: 14%;">{{ __('academic.reports.advisor_distribution.columns.nip') }}</th>
                    <th style="width: 24%;">{{ __('academic.reports.advisor_distribution.columns.lecturer_name') }}</th>
                    <th style="width: 22%;">{{ __('academic.reports.advisor_distribution.columns.homebase') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports.advisor_distribution.columns.active') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.advisor_distribution.columns.inactive') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports.advisor_distribution.columns.leave') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports.advisor_distribution.columns.other') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports.advisor_distribution.columns.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['homebase'] }}</td>
                        <td class="text-right">{{ $row['active'] }}</td>
                        <td class="text-right">{{ $row['inactive'] }}</td>
                        <td class="text-right">{{ $row['leave'] }}</td>
                        <td class="text-right">{{ $row['other'] }}</td>
                        <td class="text-right" style="font-weight: 700;">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">
                            {{ __('academic.reports.advisor_distribution.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #E6F2F8; font-weight: 700;">
                    <td colspan="4" class="text-right">{{ __('academic.reports.admin_reports.total_label') }}</td>
                    <td class="text-right">{{ $report['totals']['active'] }}</td>
                    <td class="text-right">{{ $report['totals']['inactive'] }}</td>
                    <td class="text-right">{{ $report['totals']['leave'] }}</td>
                    <td class="text-right">{{ $report['totals']['other'] }}</td>
                    <td class="text-right">{{ $report['totals']['total'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
