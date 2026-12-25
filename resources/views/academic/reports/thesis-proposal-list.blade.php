@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Daftar Proposal Tugas Akhir (rep-proposalskripsi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_list.fields.unit') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['unit'] }}</td>
                <td style="width: 20%; font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_list.fields.status') }}</td>
                <td style="width: 30%;">: {{ $report['meta']['status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_list.fields.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_list.fields.supervisor_status') }}</td>
                <td>: {{ $report['meta']['supervisor_status'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.nim') }}</th>
                    <th style="width: 13%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.student_name') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.study_program') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.entry_year') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.topic') }}</th>
                    <th style="width: 18%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.title') }}</th>
                    <th style="width: 13%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.supervisors') }}</th>
                    <th style="width: 7%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.submission_date') }}</th>
                    <th style="width: 6%;">{{ __('academic.reports_final_level.thesis_proposal_list.columns.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-left">{{ $row['topic'] }}</td>
                        <td class="text-left">{{ $row['title'] }}</td>
                        <td class="text-left">
                            @if ($row['has_supervisors'])
                                @foreach ($row['supervisors_lines'] as $line)
                                    <div>{{ $line }}</div>
                                @endforeach
                            @else
                                <span style="color: #b45309; font-weight: 600;">{{ $row['supervisors_display'] }}</span>
                            @endif
                        </td>
                        <td class="text-center" style="white-space: nowrap;">{{ $row['submission_date'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">
                            {{ __('academic.reports_final_level.thesis_proposal_list.empty') }}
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
