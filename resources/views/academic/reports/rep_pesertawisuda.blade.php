@extends('academic.reports._layout')

@section('content')
    <!-- Printable A4 DAFTAR PESERTA WISUDA report (rep-pesertawisuda); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('graduation_participant.filters.graduation_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['graduation_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('graduation_participant.filters.study_program') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['unit'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('graduation_participant.filters.graduation_group') }}</td>
                <td>: {{ $report['meta']['graduation_group'] }}</td>
                <td style="font-weight: 600;">{{ __('graduation_participant.filters.agrees_to_attend') }}</td>
                <td>: {{ $report['meta']['agrees_to_attend'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('graduation_participant.filters.yudisium_period') }}</td>
                <td>: {{ $report['meta']['yudisium_period'] }}</td>
                <td style="font-weight: 600;">{{ __('graduation_participant.filters.is_present') }}</td>
                <td>: {{ $report['meta']['is_present'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('graduation_participant.report.columns.no') }}</th>
                    <th style="width: 10%;">{{ __('graduation_participant.report.columns.nim') }}</th>
                    <th style="width: 16%;">{{ __('graduation_participant.report.columns.name') }}</th>
                    <th style="width: 7%;">{{ __('graduation_participant.report.columns.cohort') }}</th>
                    <th style="width: 16%;">{{ __('graduation_participant.report.columns.study_program') }}</th>
                    <th style="width: 12%;">{{ __('graduation_participant.report.columns.yudisium_period') }}</th>
                    <th style="width: 10%;">{{ __('graduation_participant.report.columns.graduation_group') }}</th>
                    <th style="width: 5%;">{{ __('graduation_participant.report.columns.ipk') }}</th>
                    <th style="width: 5%;">{{ __('graduation_participant.report.columns.agrees') }}</th>
                    <th style="width: 5%;">{{ __('graduation_participant.report.columns.validated') }}</th>
                    <th style="width: 5%;">{{ __('graduation_participant.report.columns.present') }}</th>
                    <th style="width: 5%;">{{ __('graduation_participant.report.columns.invitations') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-center">{{ $row['cohort'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-left">{{ $row['yudisium_period'] }}</td>
                        <td class="text-left">{{ $row['graduation_group'] }}</td>
                        <td class="text-center">{{ $row['ipk'] }}</td>
                        <td class="text-center">{{ $row['agrees_label'] }}</td>
                        <td class="text-center">{{ $row['validated_label'] }}</td>
                        <td class="text-center">{{ $row['present_label'] }}</td>
                        <td class="text-center">{{ $row['total_invitations'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center">
                            {{ __('graduation_participant.report.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="font-weight: 700;">
                    <td colspan="8" class="text-right">
                        {{ __('graduation_participant.report.summary.total_participants') }}: {{ $report['totals']['participants'] }}
                    </td>
                    <td class="text-center">-</td>
                    <td class="text-center">{{ $report['totals']['validated'] }}</td>
                    <td class="text-center">{{ $report['totals']['present'] }}</td>
                    <td class="text-center">{{ $report['totals']['invitations'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
