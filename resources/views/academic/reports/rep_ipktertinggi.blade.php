@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait DAFTAR IPK PER PRODI (rep-ipktertinggi, 8 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.gpa_ranking.meta.study_program') }}</td>
                <td style="width: 33%;">: {{ $report['meta']['study_program_name'] }}</td>
                <td style="width: 19%; font-weight: 700;">{{ __('academic_reports.gpa_ranking.meta.academic_year') }}</td>
                <td style="width: 31%;">: {{ $report['meta']['period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_ranking.meta.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_ranking.meta.limit') }}</td>
                <td>: {{ $report['meta']['limit_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_ranking.meta.concentration') }}</td>
                <td>: {{ $report['meta']['concentration_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.gpa_ranking.meta.class_group') }}</td>
                <td>: {{ $report['meta']['class_group_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic_reports.gpa_ranking.columns.no') }}</th>
                    <th style="width: 14%;">{{ __('academic_reports.gpa_ranking.columns.nim') }}</th>
                    <th class="text-left" style="width: 24%;">{{ __('academic_reports.gpa_ranking.columns.name') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.gpa_ranking.columns.gender') }}</th>
                    <th class="text-left" style="width: 21%;">{{ __('academic_reports.gpa_ranking.columns.major') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.gpa_ranking.columns.entry_year') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.gpa_ranking.columns.ipk') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.gpa_ranking.columns.ips') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center" style="font-family: monospace;">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['gender_code'] }}</td>
                        <td class="text-left">{{ $row['study_program_name'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['ipk_label'] }}</td>
                        <td class="text-center">{{ $row['ips_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.gpa_ranking.empty') }}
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
