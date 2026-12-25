@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Daftar Tugas Akhir (rep-skripsi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_list.fields.start_period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['start_period'] }}</td>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_list.fields.thesis_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['thesis_type'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_list.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_list.fields.stage') }}</td>
                <td>: {{ $report['meta']['stage'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_list.fields.entry_periods') }}</td>
                <td>: {{ $report['meta']['entry_periods'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_list.fields.status') }}</td>
                <td>: {{ $report['meta']['status'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic.reports_final_level.final_thesis_list.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_list.columns.nim') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.final_thesis_list.columns.student_name') }}</th>
                    <th style="width: 11%;">{{ __('academic.reports_final_level.final_thesis_list.columns.study_program') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports_final_level.final_thesis_list.columns.entry_period') }}</th>
                    <th style="width: 18%;">{{ __('academic.reports_final_level.final_thesis_list.columns.title') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.final_thesis_list.columns.advisors') }}</th>
                    <th style="width: 10%;">{{ __('academic.reports_final_level.final_thesis_list.columns.examiners') }}</th>
                    <th style="width: 8%;">{{ __('academic.reports_final_level.final_thesis_list.columns.stage') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports_final_level.final_thesis_list.columns.grade') }}</th>
                    <th style="width: 5%;">{{ __('academic.reports_final_level.final_thesis_list.columns.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['entry_period'] }}</td>
                        <td class="text-left">
                            <div style="font-weight: 700;">{{ $row['thesis_type'] }}</div>
                            <div>{{ $row['title'] }}</div>
                        </td>
                        <td class="text-left">
                            @forelse ($row['advisor_lines'] as $line)
                                <div>{{ $line }}</div>
                            @empty
                                <span style="color: #b45309;">{{ __('academic.final_theses.missing_supervisor') }}</span>
                            @endforelse
                        </td>
                        <td class="text-left">
                            @forelse ($row['examiner_lines'] as $line)
                                <div>{{ $line }}</div>
                            @empty
                                <span style="color: #b45309;">{{ __('academic.final_theses.missing_examiner') }}</span>
                            @endforelse
                        </td>
                        <td class="text-left">{{ $row['stage'] }}</td>
                        <td class="text-center">
                            @if ($row['has_grade'])
                                {{ $row['grade'] }}
                            @else
                                <span style="color: #b45309;">{{ $row['grade'] }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div>{{ $row['status_label'] }}</div>
                            @if ($row['is_rule_changed'])
                                <div style="color: #b45309; font-size: 8.5px; font-weight: 600;">{{ __('academic.final_theses.rule_changed_badge') }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">
                            {{ __('academic.reports_final_level.final_thesis_list.empty') }}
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
