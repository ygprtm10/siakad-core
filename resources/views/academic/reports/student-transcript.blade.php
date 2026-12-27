@extends('academic.reports._layout')

<!-- Printable A4 TRANSKRIP AKADEMIK report (rep-transkrip) supporting 1 student or batch per yudisium period; logic-free Blade template -->
@section('content')
    @forelse ($report['sheets'] ?? [] as $sheet)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop', ['report' => $report])

            <div class="report-title">{{ $report['heading'] }}</div>

            <!-- 2-Column Official Student & Transcript Document Metadata -->
            <table class="meta-table" style="margin-bottom: 10px;">
                <tr>
                    <td style="width: 20%; font-weight: 700;">{{ __('yudisium.reports.student_transcript.meta.transcript_number') }}</td>
                    <td style="width: 30%;">: {{ $sheet['yudisium_meta']['transcript_number'] }}</td>
                    <td style="width: 22%; font-weight: 700;">{{ __('yudisium.reports.student_transcript.meta.transcript_date') }}</td>
                    <td style="width: 28%;">: {{ $sheet['yudisium_meta']['transcript_date'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('yudisium.reports.student_transcript.meta.diploma_number') }}</td>
                    <td>: {{ $sheet['yudisium_meta']['diploma_number'] }}</td>
                    <td style="font-weight: 700;">{{ __('yudisium.reports.student_transcript.meta.pisn_number') }}</td>
                    <td>: {{ $sheet['yudisium_meta']['pisn_number'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.full_name') }}</td>
                    <td>: {{ $sheet['student_meta']['full_name'] ?? '-' }}</td>
                    <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.study_program') }}</td>
                    <td>: {{ $sheet['student_meta']['study_program'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.nim') }}</td>
                    <td>: {{ $sheet['student_meta']['nim'] ?? '-' }}</td>
                    <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.education_level') }}</td>
                    <td>: {{ $sheet['student_meta']['education_level'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.birth_place') }}</td>
                    <td>: {{ $sheet['student_meta']['birth_place'] ?? '-' }}</td>
                    <td style="font-weight: 700;">{{ __('yudisium.reports.student_transcript.meta.graduation_date') }}</td>
                    <td>: {{ $sheet['yudisium_meta']['graduation_date'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.birth_date') }}</td>
                    <td>: {{ $sheet['student_meta']['birth_date'] ?? '-' }}</td>
                    <td style="font-weight: 700;">{{ __('yudisium.reports.student_transcript.meta.predicate') }}</td>
                    <td style="font-weight: 700;">: {{ $sheet['yudisium_meta']['predicate'] }}</td>
                </tr>
            </table>

            <!-- Transcript Courses Table -->
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic.student_transcript.print.columns.no') }}</th>
                        <th style="width: 13%;">{{ __('academic.student_transcript.print.columns.course_code') }}</th>
                        <th>{{ __('academic.student_transcript.print.columns.course_name') }}</th>
                        <th style="width: 9%;">{{ __('academic.student_transcript.print.columns.grade') }}</th>
                        <th style="width: 9%;">{{ __('academic.student_transcript.print.columns.am') }}</th>
                        <th style="width: 8%;">{{ __('academic.student_transcript.print.columns.credits') }}</th>
                        <th style="width: 10%;">{{ __('academic.student_transcript.print.columns.bobot') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sheet['rows'] ?? [] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['course_code'] }}</td>
                            <td class="text-left">{{ $row['course_name'] }}</td>
                            <td class="text-center" style="font-weight: 600;">{{ $row['grade_letter'] }}</td>
                            <td class="text-center">{{ $row['grade_point_formatted'] }}</td>
                            <td class="text-center">{{ $row['credits'] }}</td>
                            <td class="text-center">{{ $row['bobot_formatted'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 10px;">
                                {{ __('academic.student_transcript.print.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <!-- Thesis Title Strip -->
            <div style="border: 1px solid #18181B; padding: 6px 8px; margin-bottom: 10px; font-size: 9.5px;">
                <span style="font-weight: 700;">{{ __('academic.student_transcript.print.thesis_title') }}</span>
                <span>{{ $sheet['thesis_title'] ?? '' }}</span>
            </div>

            <!-- Left Legend + Right Academic Summary Totals -->
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
                <tr>
                    <td style="width: 48%; vertical-align: top; padding-right: 12px; font-size: 9.5px;">
                        <div style="font-weight: 700; margin-bottom: 3px;">{{ __('academic.student_transcript.print.legend_heading') }}</div>
                        @foreach (__('academic.student_transcript.print.legend_items') as $legendLine)
                            <div>{{ $legendLine }}</div>
                        @endforeach
                    </td>
                    <td style="width: 52%; vertical-align: top;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 9.5px;">
                            <tr>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                    {{ __('academic.student_transcript.print.totals.total_sks') }}
                                </td>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; width: 28%;">
                                    {{ $sheet['total_sks'] ?? 0 }}
                                </td>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                    {{ __('academic.student_transcript.print.totals.total_bobot') }}
                                </td>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center;">
                                    {{ $sheet['total_bobot_formatted'] ?? '0,00' }}
                                </td>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                    {{ __('academic.student_transcript.print.totals.ipk') }}
                                </td>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; font-weight: 700;">
                                    {{ $sheet['ipk_formatted'] ?? '0,00' }}
                                </td>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                    {{ __('yudisium.reports.student_transcript.meta.predicate') }}
                                </td>
                                <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; font-weight: 700;">
                                    {{ $sheet['yudisium_meta']['predicate'] }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <!-- Dual Bottom Signature Block: Dekan & Ketua Prodi -->
            <table class="signature-table">
                <tr>
                    <td style="width: 50%; padding: 0 10px;">
                        <div>&nbsp;</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ $sheet['dean']['title'] ?? '' }}</div>
                        <div style="height: 54px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $sheet['dean']['name'] ?? '' }}</div>
                        <div style="margin-top: 2px;">{{ $sheet['dean']['id_label'] ?? '' }}</div>
                    </td>
                    <td style="width: 50%; padding: 0 10px;">
                        <div>{{ $sheet['kaprodi']['date_label'] ?? '' }}</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ $sheet['kaprodi']['title'] ?? '' }}</div>
                        <div style="height: 54px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $sheet['kaprodi']['name'] ?? '' }}</div>
                        <div style="margin-top: 2px;">{{ $sheet['kaprodi']['id_label'] ?? '' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop', ['report' => $report])
            <div class="report-title">{{ $report['heading'] }}</div>
            <p class="text-center" style="padding: 18px 0;">{{ __('yudisium.reports.student_transcript.empty') }}</p>
        </div>
    @endforelse
@endsection
