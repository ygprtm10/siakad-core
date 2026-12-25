@extends('academic.reports._layout')

@section('content')
    <!-- Printable Berita Acara Ujian Tugas Akhir (rep-beritaacarata); logic-free Blade template -->
    @forelse ($report['sheets'] as $sheet)
        <div class="sheet {{ $sheet['is_last'] ? '' : 'page-break' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 22%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.nim') }}</td>
                    <td style="width: 28%;">: {{ $sheet['nim'] }}</td>
                    <td style="width: 20%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.thesis_type') }}</td>
                    <td style="width: 30%;">: {{ $sheet['thesis_type_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.student_name') }}</td>
                    <td>: {{ $sheet['student_name'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.stage') }}</td>
                    <td>: {{ $sheet['stage'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.study_program') }}</td>
                    <td>: {{ $sheet['study_program'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.exam_date') }}</td>
                    <td>: {{ $sheet['exam_date'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.room') }}</td>
                    <td>: {{ $sheet['room'] }} ({{ $sheet['exam_time'] }})</td>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.grade') }}</td>
                    <td>: {{ $sheet['grade_display'] }} ({{ $sheet['status_label'] }})</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.topic') }}</td>
                    <td colspan="3">: {{ $sheet['topic'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.title') }}</td>
                    <td colspan="3" style="font-weight: 600;">: {{ $sheet['title'] }}</td>
                </tr>
            </table>

            <p style="font-weight: 700; margin: 10px 0 6px 0; font-size: 10px;">
                {{ __('academic.reports_final_level.final_thesis_minutes.sections.advisors') }}
            </p>
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.no') }}</th>
                        <th style="width: 22%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.role') }}</th>
                        <th>{{ __('academic.reports_final_level.final_thesis_minutes.labels.lecturer_name') }}</th>
                        <th style="width: 22%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.nip') }}</th>
                        <th style="width: 20%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.signature_col') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sheet['advisors'] as $advisor)
                        <tr>
                            <td class="text-center">{{ $advisor['no'] }}</td>
                            <td class="text-left">{{ $advisor['role'] }}</td>
                            <td class="text-left">{{ $advisor['name'] }}</td>
                            <td class="text-center">{{ $advisor['nip'] }}</td>
                            <td style="height: 24px;"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                {{ __('academic.reports_final_level.final_thesis_minutes.labels.no_advisors') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <p style="font-weight: 700; margin: 10px 0 6px 0; font-size: 10px;">
                {{ __('academic.reports_final_level.final_thesis_minutes.sections.examiners') }}
            </p>
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.no') }}</th>
                        <th style="width: 22%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.role') }}</th>
                        <th>{{ __('academic.reports_final_level.final_thesis_minutes.labels.lecturer_name') }}</th>
                        <th style="width: 22%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.nip') }}</th>
                        <th style="width: 20%;">{{ __('academic.reports_final_level.final_thesis_minutes.labels.signature_col') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sheet['examiners'] as $examiner)
                        <tr>
                            <td class="text-center">{{ $examiner['no'] }}</td>
                            <td class="text-left">{{ $examiner['role'] }}</td>
                            <td class="text-left">{{ $examiner['name'] }}</td>
                            <td class="text-center">{{ $examiner['nip'] }}</td>
                            <td style="height: 24px;"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                {{ __('academic.reports_final_level.final_thesis_minutes.labels.no_examiners') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <p style="font-weight: 700; margin: 10px 0 6px 0; font-size: 10px;">
                {{ __('academic.reports_final_level.final_thesis_minutes.sections.assessment_notes') }}
            </p>
            <table class="report-table">
                <tbody>
                    @foreach ($sheet['assessment_lines'] as $lineNumber)
                        <tr>
                            <td style="height: 22px;">&nbsp;</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="signature-table">
                <tr>
                    <td style="width: 33%;">
                        <div>{{ $sheet['signatures']['chair_label'] }}</div>
                        <div style="height: 48px;"></div>
                        <div style="font-weight: 700;">{{ $sheet['signatures']['chair_name'] }}</div>
                    </td>
                    <td style="width: 34%;">
                        <div>{{ $sheet['signatures']['supervisor_label'] }}</div>
                        <div style="height: 48px;"></div>
                        <div style="font-weight: 700;">{{ $sheet['signatures']['supervisor_name'] }}</div>
                    </td>
                    <td style="width: 33%;">
                        <div>{{ $sheet['signatures']['student_label'] }}</div>
                        <div style="height: 48px;"></div>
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
                    <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.fields.unit') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['unit'] }}</td>
                    <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_minutes.fields.thesis_type') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['thesis_type'] }}</td>
                </tr>
            </table>

            <div class="notice-box text-center">
                {{ __('academic.reports_final_level.final_thesis_minutes.empty') }}
            </div>

            <div class="footer-meta">
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
