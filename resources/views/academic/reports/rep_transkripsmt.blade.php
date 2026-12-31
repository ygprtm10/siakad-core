@extends('academic.reports._layout')

<!-- Printable A4 TRANSKRIP SEMENTARA report with dual Dean & Kaprodi signatures; logic-free Blade template -->
@section('content')
    @if (! empty($report['is_batch_report']))
        <!-- Printable A4 Portrait Multi-Student TRANSKRIP SEMENTARA (rep-transkripsmt); logic-free Blade template -->
        @forelse ($report['students'] as $student)
            <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
                @include('academic.reports._kop', ['report' => $report])

                <div class="report-title">{{ $report['heading'] }}</div>

                <!-- 2-Column Student Identity Metadata -->
                <table class="meta-table" style="margin-bottom: 10px;">
                    <tr>
                        <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.study_program') }}</td>
                        <td style="width: 32%;">: {{ $student['study_program'] }}</td>
                        <td style="width: 22%; font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.education_level') }}</td>
                        <td style="width: 28%;">: {{ $student['education_level'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.nim') }}</td>
                        <td>: {{ $student['nim'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.full_name') }}</td>
                        <td>: {{ $student['full_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.birth_place') }}</td>
                        <td>: {{ $student['birth_place'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.entry_year') }}</td>
                        <td>: {{ $student['entry_year'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.temporary_transcript.meta.birth_date') }}</td>
                        <td colspan="3">: {{ $student['birth_date'] }}</td>
                    </tr>
                </table>

                <!-- Single 7-Column Course Table -->
                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ __('academic_reports.temporary_transcript.columns.no') }}</th>
                            <th style="width: 13%;">{{ __('academic_reports.temporary_transcript.columns.code') }}</th>
                            <th class="text-left">{{ __('academic_reports.temporary_transcript.columns.course_name') }}</th>
                            <th style="width: 9%;">{{ __('academic_reports.temporary_transcript.columns.grade') }}</th>
                            <th style="width: 9%;">{{ __('academic_reports.temporary_transcript.columns.am') }}</th>
                            <th style="width: 8%;">{{ __('academic_reports.temporary_transcript.columns.sks') }}</th>
                            <th style="width: 10%;">{{ __('academic_reports.temporary_transcript.columns.bobot') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($student['rows'] as $row)
                            <tr>
                                <td class="text-center">{{ $row['no'] }}</td>
                                <td class="text-center">{{ $row['code'] }}</td>
                                <td class="text-left">{{ $row['name'] }}</td>
                                <td class="text-center" style="font-weight: 600;">{{ $row['hm'] }}</td>
                                <td class="text-center">{{ $row['am'] }}</td>
                                <td class="text-center">{{ $row['sks'] }}</td>
                                <td class="text-center">{{ $row['bobot'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center" style="padding: 10px;">
                                    {{ __('academic_reports.temporary_transcript.empty_courses') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Thesis Title Strip -->
                <div style="border: 1px solid #18181B; padding: 6px 8px; margin-bottom: 10px; font-size: 9.5px;">
                    <span style="font-weight: 700;">{{ __('academic_reports.temporary_transcript.thesis_label') }}</span>
                    <span>{{ $student['thesis_title'] }}</span>
                </div>

                <!-- Left Legend (KETERANGAN) + Right Totals -->
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
                    <tr>
                        <td style="width: 48%; vertical-align: top; padding-right: 12px; font-size: 9.5px;">
                            <div style="font-weight: 700; margin-bottom: 3px;">{{ __('academic_reports.temporary_transcript.legend_title') }}</div>
                            <div>{{ __('academic_reports.temporary_transcript.legend.sks') }}</div>
                            <div>{{ __('academic_reports.temporary_transcript.legend.nilai') }}</div>
                            <div>{{ __('academic_reports.temporary_transcript.legend.am') }}</div>
                            <div>{{ __('academic_reports.temporary_transcript.legend.bobot') }}</div>
                        </td>
                        <td style="width: 52%; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 9.5px;">
                                <tr>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                        {{ __('academic_reports.temporary_transcript.totals.sks_taken') }}
                                    </td>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; width: 24%;">
                                        {{ $student['total_sks_taken'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                        {{ __('academic_reports.temporary_transcript.totals.sks_passed') }}
                                    </td>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center;">
                                        {{ $student['total_sks_passed'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                        {{ __('academic_reports.temporary_transcript.totals.quality_points') }}
                                    </td>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center;">
                                        {{ $student['total_quality_points'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                        {{ __('academic_reports.temporary_transcript.totals.ipk') }}
                                    </td>
                                    <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; font-weight: 700;">
                                        {{ $student['ipk'] }}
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
                            <div>{{ $student['city_date_label'] }}</div>
                            <div style="font-weight: 600; margin-top: 2px;">{{ $student['dean']['title'] }}</div>
                            @if (! empty($student['dean']['signature_url']))
                                <div style="margin: 6px 0;">
                                    <img src="{{ $student['dean']['signature_url'] }}" alt="Signature" class="signature-img">
                                </div>
                            @else
                                <div style="height: 50px;"></div>
                            @endif
                            <div style="font-weight: 700; text-decoration: underline;">{{ $student['dean']['name'] }}</div>
                            @if (! empty($student['dean']['id_label']))
                                <div style="margin-top: 2px;">{{ $student['dean']['id_label'] }}</div>
                            @endif
                        </td>
                        <td style="width: 50%; padding: 0 10px;">
                            <div>&nbsp;</div>
                            <div style="font-weight: 600; margin-top: 2px;">{{ $student['kaprodi']['title'] }}</div>
                            @if (! empty($student['kaprodi']['signature_url']))
                                <div style="margin: 6px 0;">
                                    <img src="{{ $student['kaprodi']['signature_url'] }}" alt="Signature" class="signature-img">
                                </div>
                            @else
                                <div style="height: 50px;"></div>
                            @endif
                            <div style="font-weight: 700; text-decoration: underline;">{{ $student['kaprodi']['name'] }}</div>
                            @if (! empty($student['kaprodi']['id_label']))
                                <div style="margin-top: 2px;">{{ $student['kaprodi']['id_label'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>

                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            </div>
        @empty
            <div class="sheet">
                @include('academic.reports._kop', ['report' => $report])
                <div class="report-title">{{ $report['heading'] }}</div>
                <div class="notice-box text-center">{{ __('academic_reports.temporary_transcript.empty') }}</div>
                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            </div>
        @endforelse
    @else
    <div class="sheet">
        @include('academic.reports._kop', ['report' => $report])

        <div class="report-title">{{ $report['heading'] }}</div>

        <!-- 2-Column Student Identity Metadata -->
        <table class="meta-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic.student_transcript.print.meta.study_program') }}</td>
                <td style="width: 32%;">: {{ $report['student_meta']['study_program'] ?? '-' }}</td>
                <td style="width: 22%; font-weight: 700;">{{ __('academic.student_transcript.print.meta.education_level') }}</td>
                <td style="width: 28%;">: {{ $report['student_meta']['education_level'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.nim') }}</td>
                <td>: {{ $report['student_meta']['nim'] ?? '-' }}</td>
                <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.full_name') }}</td>
                <td>: {{ $report['student_meta']['full_name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.birth_place') }}</td>
                <td>: {{ $report['student_meta']['birth_place'] ?? '-' }}</td>
                <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.entry_year') }}</td>
                <td>: {{ $report['student_meta']['entry_year'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_transcript.print.meta.birth_date') }}</td>
                <td colspan="3">: {{ $report['student_meta']['birth_date'] ?? '-' }}</td>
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
                @forelse ($report['rows'] ?? [] as $row)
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
            <span>{{ $report['thesis_title'] ?? '' }}</span>
        </div>

        <!-- Left Legend (KETERANGAN) + Right Totals (SKS / Mutu / IPK) -->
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
                            <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; width: 24%;">
                                {{ $report['total_sks'] ?? 0 }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                {{ __('academic.student_transcript.print.totals.total_passed_sks') }}
                            </td>
                            <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center;">
                                {{ $report['total_passed_sks'] ?? 0 }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                {{ __('academic.student_transcript.print.totals.total_bobot') }}
                            </td>
                            <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center;">
                                {{ $report['total_bobot_formatted'] ?? '0,00' }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #18181B; padding: 3px 6px; font-weight: 700; background: #E6F2F8;">
                                {{ __('academic.student_transcript.print.totals.ipk') }}
                            </td>
                            <td style="border: 1px solid #18181B; padding: 3px 6px; text-align: center; font-weight: 700;">
                                {{ $report['ipk_formatted'] ?? '0,00' }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Dual Bottom Signature Block: Dekan (Left) & Ketua Prodi (Right) -->
        <table class="signature-table">
            <tr>
                <td style="width: 50%; padding: 0 10px;">
                    <div>&nbsp;</div>
                    <div style="font-weight: 600; margin-top: 2px;">{{ $report['dean']['title'] ?? '' }}</div>
                    <div style="height: 54px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $report['dean']['name'] ?? '' }}</div>
                    <div style="margin-top: 2px;">{{ $report['dean']['id_label'] ?? '' }}</div>
                </td>
                <td style="width: 50%; padding: 0 10px;">
                    <div>{{ $report['kaprodi']['date_label'] ?? '' }}</div>
                    <div style="font-weight: 600; margin-top: 2px;">{{ $report['kaprodi']['title'] ?? '' }}</div>
                    <div style="height: 54px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $report['kaprodi']['name'] ?? '' }}</div>
                    <div style="margin-top: 2px;">{{ $report['kaprodi']['id_label'] ?? '' }}</div>
                </td>
            </tr>
        </table>
    </div>
    @endif
@endsection
