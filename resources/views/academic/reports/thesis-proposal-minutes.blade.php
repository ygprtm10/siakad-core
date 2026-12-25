@extends('academic.reports._layout')

@section('content')
    <!-- Printable Berita Acara Ujian Proposal Tugas Akhir (rep-beritaacaraajuta); logic-free Blade template -->
    @forelse ($report['sheets'] as $sheet)
        <div class="sheet {{ $sheet['is_last'] ? '' : 'page-break' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 24%; font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.nim') }}</td>
                    <td style="width: 26%;">: {{ $sheet['nim'] }}</td>
                    <td style="width: 20%; font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.thesis_type') }}</td>
                    <td style="width: 30%;">: {{ $sheet['thesis_type_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.student_name') }}</td>
                    <td>: {{ $sheet['student_name'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.exam_date') }}</td>
                    <td>: {{ $sheet['exam_date'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.study_program') }}</td>
                    <td>: {{ $sheet['study_program'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.status') }}</td>
                    <td>: {{ $sheet['status_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.topic') }}</td>
                    <td colspan="3">: {{ $sheet['topic'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.title') }}</td>
                    <td colspan="3" style="font-weight: 600;">: {{ $sheet['title'] }}</td>
                </tr>
            </table>

            <p style="font-weight: 700; margin: 10px 0 6px 0; font-size: 10px;">
                {{ __('academic.reports_final_level.thesis_proposal_minutes.sections.supervisors') }}
            </p>
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.no') }}</th>
                        <th style="width: 22%;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.role') }}</th>
                        <th>{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.lecturer_name') }}</th>
                        <th style="width: 22%;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.nip') }}</th>
                        <th style="width: 20%;">{{ __('academic.reports_final_level.thesis_proposal_minutes.labels.signature_col') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sheet['supervisors'] as $supervisor)
                        <tr>
                            <td class="text-center">{{ $supervisor['no'] }}</td>
                            <td class="text-left">{{ $supervisor['role'] }}</td>
                            <td class="text-left">{{ $supervisor['name'] }}</td>
                            <td class="text-center">{{ $supervisor['nip'] }}</td>
                            <td style="height: 26px;"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                {{ __('academic.reports_final_level.thesis_proposal_minutes.labels.no_supervisors') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <p style="font-weight: 700; margin: 10px 0 6px 0; font-size: 10px;">
                {{ __('academic.reports_final_level.thesis_proposal_minutes.sections.assessment_notes') }}
            </p>
            <table class="report-table">
                <tbody>
                    @foreach ($sheet['assessment_lines'] as $lineNumber)
                        <tr>
                            <td style="height: 24px;">&nbsp;</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="signature-table">
                <tr>
                    <td style="width: 33%;">
                        <div>{{ $sheet['signatures']['chair_label'] }}</div>
                        <div style="height: 52px;"></div>
                        <div style="font-weight: 700;">{{ $sheet['signatures']['chair_name'] }}</div>
                    </td>
                    <td style="width: 34%;">
                        <div>{{ $sheet['signatures']['supervisor_label'] }}</div>
                        <div style="height: 52px;"></div>
                        <div style="font-weight: 700;">{{ $sheet['signatures']['supervisor_name'] }}</div>
                    </td>
                    <td style="width: 33%;">
                        <div>{{ $sheet['signatures']['student_label'] }}</div>
                        <div style="height: 52px;"></div>
                        <div style="font-weight: 700;">{{ $sheet['signatures']['student_name'] }}</div>
                    </td>
                </tr>
            </table>

            <div class="footer-meta">
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.fields.unit') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['unit'] }}</td>
                    <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.thesis_proposal_minutes.fields.thesis_type') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['thesis_type'] }}</td>
                </tr>
            </table>

            <div class="notice-box text-center">
                {{ __('academic.reports_final_level.thesis_proposal_minutes.empty') }}
            </div>

            <div class="footer-meta">
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
