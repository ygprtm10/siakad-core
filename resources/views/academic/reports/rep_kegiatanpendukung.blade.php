@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Kegiatan Pendukung (rep-kegiatanpendukung); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('supporting_activity.report.fields.period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('supporting_activity.report.fields.activity_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['activity_type'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('supporting_activity.report.fields.unit') }}</td>
                <td colspan="3">: {{ $report['meta']['unit'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('supporting_activity.report.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('supporting_activity.report.columns.period') }}</th>
                    <th style="width: 12%;">{{ __('supporting_activity.report.columns.unit_and_programs') }}</th>
                    <th style="width: 9%;">{{ __('supporting_activity.report.columns.activity_type') }}</th>
                    <th style="width: 13%;">{{ __('supporting_activity.report.columns.name') }}</th>
                    <th style="width: 7%;">{{ __('supporting_activity.report.columns.group_name') }}</th>
                    <th style="width: 11%;">{{ __('supporting_activity.report.columns.institution') }}</th>
                    <th style="width: 13%;">{{ __('supporting_activity.report.columns.supervisors') }}</th>
                    <th style="width: 5%;">{{ __('supporting_activity.report.columns.participants_count') }}</th>
                    <th style="width: 6%;">{{ __('supporting_activity.report.columns.start_date') }}</th>
                    <th style="width: 6%;">{{ __('supporting_activity.report.columns.end_date') }}</th>
                    <th style="width: 7%;">{{ __('supporting_activity.report.columns.sk_number') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['period'] }}</td>
                        <td class="text-left">{{ $row['unit_and_programs'] }}</td>
                        <td class="text-left">{{ $row['activity_type'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['group_name'] }}</td>
                        <td class="text-left">{{ $row['institution_name'] }}</td>
                        <td class="text-left" style="white-space: pre-line;">{{ $row['supervisors'] }}</td>
                        <td class="text-center">{{ $row['participants_count'] }}</td>
                        <td class="text-center">{{ $row['start_date'] }}</td>
                        <td class="text-center">{{ $row['end_date'] }}</td>
                        <td class="text-left">{{ $row['sk_number'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 10px;">
                            {{ __('supporting_activity.report.empty') }}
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
