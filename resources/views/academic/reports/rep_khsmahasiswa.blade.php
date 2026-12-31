@extends('academic.reports._layout')

<!-- Printable A4 single-period KARTU HASIL STUDI (KHS); logic-free Blade template -->
@section('content')
    @if (! empty($report['is_batch_report']))
        <!-- Printable A4 Portrait KARTU HASIL STUDI (KHS) Batch Report (rep-khsmahasiswa); logic-free Blade template -->
        @forelse ($report['students'] as $student)
            <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
                @include('academic.reports._kop', ['report' => $report])

                <div class="report-title" style="margin-bottom: 2px; text-decoration: underline;">{{ $report['heading'] }}</div>
                <div style="text-align: center; font-size: 10.5px; font-weight: 600; margin-bottom: 10px;">
                    {{ $student['period_name'] }}
                </div>

                <!-- 2-Column Student Metadata -->
                <table class="meta-table" style="margin-bottom: 10px;">
                    <tr>
                        <td style="width: 22%; font-weight: 700;">{{ __('academic_reports.khs.meta.semester') }}</td>
                        <td style="width: 28%;">: {{ $student['semester'] }}</td>
                        <td style="width: 20%; font-weight: 700;">{{ __('academic_reports.khs.meta.study_program') }}</td>
                        <td style="width: 30%;">: {{ $student['study_program_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.khs.meta.nim') }}</td>
                        <td>: {{ $student['nim'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.khs.meta.name') }}</td>
                        <td>: {{ $student['full_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.khs.meta.advisor') }}</td>
                        <td colspan="3">: {{ $student['advisor_name'] }}</td>
                    </tr>
                </table>

                <!-- KHS Course Grades Table -->
                <table class="report-table">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 5%;">{{ __('academic_reports.khs.columns.no') }}</th>
                            <th rowspan="2">{{ __('academic_reports.khs.columns.course_name') }}</th>
                            <th rowspan="2" style="width: 11%;">{{ __('academic_reports.khs.columns.course_code') }}</th>
                            <th rowspan="2" style="width: 7%;">{{ __('academic_reports.khs.columns.sks') }}</th>
                            <th colspan="3" style="width: 22%;">{{ __('academic_reports.khs.columns.final_grade') }}</th>
                            <th rowspan="2" style="width: 14%;">{{ __('academic_reports.khs.columns.ket') }}</th>
                        </tr>
                        <tr>
                            <th style="width: 7%;">{{ __('academic_reports.khs.columns.hm') }}</th>
                            <th style="width: 7%;">{{ __('academic_reports.khs.columns.nm') }}</th>
                            <th style="width: 8%;">{{ __('academic_reports.khs.columns.kn') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($student['rows'] as $row)
                            <tr>
                                <td class="text-center">{{ $row['no'] }}</td>
                                <td class="text-left">{{ $row['course_name'] }}</td>
                                <td class="text-center">{{ $row['course_code'] }}</td>
                                <td class="text-center">{{ $row['sks'] }}</td>
                                <td class="text-center" style="font-weight: 600;">{{ $row['hm'] }}</td>
                                <td class="text-center">{{ $row['nm'] }}</td>
                                <td class="text-center">{{ $row['kn'] }}</td>
                                <td class="text-center">{{ $row['ket'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center" style="padding: 10px;">
                                    {{ __('academic_reports.khs.empty_courses') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: #E6F2F8; font-weight: 700;">
                            <td colspan="3" class="text-right">{{ __('academic_reports.khs.columns.total') }}</td>
                            <td class="text-center">{{ $student['total_sks'] }}</td>
                            <td colspan="2"></td>
                            <td class="text-center">{{ $student['total_kn'] }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>

                <!-- Bottom Left Summary + Bottom Right Ketua Prodi Signature -->
                <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
                    <tr>
                        <td style="width: 55%; vertical-align: top; padding-right: 12px;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 10px;">
                                <tr>
                                    <td style="width: 68%; padding: 2px 4px; font-weight: 700;">{{ __('academic_reports.khs.summary.ips') }}</td>
                                    <td style="padding: 2px 4px;">: {{ $student['ips'] }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 2px 4px; font-weight: 700;">{{ __('academic_reports.khs.summary.ipk') }}</td>
                                    <td style="padding: 2px 4px;">: {{ $student['ipk'] }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 2px 4px; font-weight: 700;">{{ __('academic_reports.khs.summary.max_next_sks') }}</td>
                                    <td style="padding: 2px 4px;">: {{ $student['max_next_sks'] }}</td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 45%; vertical-align: top; text-align: center; font-size: 10px;">
                            <div>{{ $student['sign_date_label'] }}</div>
                            <div style="font-weight: 600; margin-top: 2px;">{{ $student['study_program_head_title'] }}</div>
                            @if (! empty($student['study_program_head_signature_url']))
                                <div style="margin: 6px 0;">
                                    <img src="{{ $student['study_program_head_signature_url'] }}" alt="Signature" class="signature-img">
                                </div>
                            @else
                                <div style="height: 52px;"></div>
                            @endif
                            <div style="font-weight: 700; text-decoration: underline;">{{ $student['study_program_head_name'] }}</div>
                            <div style="margin-top: 2px;">{{ $student['study_program_head_id_label'] }}</div>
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
                <div class="report-title" style="text-decoration: underline;">{{ $report['heading'] }}</div>
                <div class="notice-box text-center">{{ __('academic_reports.khs.empty') }}</div>
                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            </div>
        @endforelse
    @else
    <div class="sheet">
        @include('academic.reports._kop', ['report' => $report])

        <div class="report-title" style="margin-bottom: 2px;">{{ $report['heading'] }}</div>
        <div style="text-align: center; font-size: 10.5px; font-weight: 600; margin-bottom: 10px;">
            {{ $report['khs']['period_name'] ?? '-' }}
        </div>

        <!-- 2-Column Student Metadata -->
        <table class="meta-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 22%; font-weight: 700;">{{ __('academic.student_khs.print.meta.semester') }}</td>
                <td style="width: 28%;">: {{ $report['khs']['semester_number'] ?? '-' }}</td>
                <td style="width: 20%; font-weight: 700;">{{ __('academic.student_khs.print.meta.study_program') }}</td>
                <td style="width: 30%;">: {{ $report['summary']['study_program'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_khs.print.meta.nim') }}</td>
                <td>: {{ $report['summary']['nim'] ?? '-' }}</td>
                <td style="font-weight: 700;">{{ __('academic.student_khs.print.meta.full_name') }}</td>
                <td>: {{ $report['summary']['full_name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_khs.print.meta.academic_advisor') }}</td>
                <td colspan="3">: {{ $report['summary']['academic_advisor'] ?? '-' }}</td>
            </tr>
        </table>

        <!-- KHS Course Grades Table -->
        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 5%;">{{ __('academic.student_khs.print.columns.no') }}</th>
                    <th rowspan="2">{{ __('academic.student_khs.print.columns.course_name') }}</th>
                    <th rowspan="2" style="width: 11%;">{{ __('academic.student_khs.print.columns.course_code') }}</th>
                    <th rowspan="2" style="width: 7%;">{{ __('academic.student_khs.print.columns.credits') }}</th>
                    <th colspan="3" style="width: 22%;">{{ __('academic.student_khs.print.columns.final_grade') }}</th>
                    <th rowspan="2" style="width: 14%;">{{ __('academic.student_khs.print.columns.notes') }}</th>
                </tr>
                <tr>
                    <th style="width: 7%;">{{ __('academic.student_khs.print.columns.hm') }}</th>
                    <th style="width: 7%;">{{ __('academic.student_khs.print.columns.nm') }}</th>
                    <th style="width: 8%;">{{ __('academic.student_khs.print.columns.kn') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['khs']['rows'] ?? [] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td class="text-center">{{ $row['credits'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['grade_letter_raw'] }}</td>
                        <td class="text-center">{{ $row['grade_point_id'] }}</td>
                        <td class="text-center">{{ $row['bobot_id'] }}</td>
                        <td class="text-center">{{ $row['notes'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 10px;">
                            {{ __('academic.student_khs.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #E6F2F8; font-weight: 700;">
                    <td colspan="3" class="text-right">{{ __('academic.student_khs.print.summary.total') }}</td>
                    <td class="text-center">{{ $report['khs']['total_sks'] ?? 0 }}</td>
                    <td colspan="2"></td>
                    <td class="text-center">{{ $report['khs']['total_bobot_id'] ?? '0,00' }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Bottom Left Summary + Bottom Right Ketua Prodi Signature -->
        <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
            <tr>
                <td style="width: 55%; vertical-align: top; padding-right: 12px;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 10px;">
                        <tr>
                            <td style="width: 68%; padding: 2px 4px; font-weight: 700;">{{ __('academic.student_khs.print.summary.ips') }}</td>
                            <td style="padding: 2px 4px;">: {{ $report['khs']['ips_id'] ?? '0,00' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 4px; font-weight: 700;">{{ __('academic.student_khs.print.summary.ipk') }}</td>
                            <td style="padding: 2px 4px;">: {{ $report['khs']['ipk_id'] ?? '0,00' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 4px; font-weight: 700;">{{ __('academic.student_khs.print.summary.next_max_sks') }}</td>
                            <td style="padding: 2px 4px;">: {{ $report['khs']['next_max_sks'] ?? 24 }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 45%; vertical-align: top; text-align: center; font-size: 10px;">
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
