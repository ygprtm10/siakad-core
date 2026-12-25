@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Bimbingan Tugas Akhir Mahasiswa (rep-bimbinganta); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_supervisions.fields.study_program') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['study_program'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_supervisions.fields.report_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['report_type'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_supervisions.fields.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_supervisions.fields.status') }}</td>
                <td>: {{ $report['meta']['status'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.nim') }}</th>
                    <th style="width: 13%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.student_name') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.study_program') }}</th>
                    <th style="width: 20%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.title') }}</th>
                    <th style="width: 14%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.advisors') }}</th>
                    <th style="width: 4%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.session') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.date') }}</th>
                    <th style="width: 10%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.topic') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports_final_level.final_thesis_supervisions.columns.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-left">{{ $row['title'] }}</td>
                        <td class="text-left">
                            @forelse ($row['advisor_lines'] as $line)
                                <div>{{ $line }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="text-center">{{ $row['session_number'] }}</td>
                        <td class="text-center" style="white-space: nowrap;">{{ $row['supervision_date'] }}</td>
                        <td class="text-left">{{ $row['topic'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">
                            {{ __('academic.reports_final_level.final_thesis_supervisions.empty') }}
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
