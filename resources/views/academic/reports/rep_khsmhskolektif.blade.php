@extends('academic.reports._layout')

<!-- Printable A4 multi-semester KARTU HASIL STUDI (KHS) Kolektif; logic-free Blade template -->
@section('content')
    <div class="sheet">
        @include('academic.reports._kop', ['report' => $report])

        <div class="report-title">{{ $report['heading'] }}</div>

        <!-- 2-Column Student Metadata -->
        <table class="meta-table" style="margin-bottom: 12px;">
            <tr>
                <td style="width: 14%; font-weight: 700;">{{ __('academic.student_khs.print.meta.nim') }}</td>
                <td style="width: 34%;">: {{ $report['summary']['nim'] ?? '-' }}</td>
                <td style="width: 22%; font-weight: 700;">{{ __('academic.student_khs.print.meta.study_program') }}</td>
                <td style="width: 30%;">: {{ $report['summary']['study_program'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_khs.print.meta.full_name') }}</td>
                <td>: {{ $report['summary']['full_name'] ?? '-' }}</td>
                <td style="font-weight: 700;">{{ __('academic.student_khs.print.meta.academic_advisor') }}</td>
                <td>: {{ $report['summary']['academic_advisor'] ?? '-' }}</td>
            </tr>
        </table>

        <!-- Chronologically Stacked Semester KHS Tables -->
        @forelse ($report['semesters'] ?? [] as $semester)
            <div style="font-weight: 700; font-size: 10.5px; margin: 10px 0 4px 0;">
                {{ $semester['heading'] }}
            </div>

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
                    @forelse ($semester['rows'] ?? [] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-left">{{ $row['course_name'] }}</td>
                            <td class="text-center">{{ $row['course_code'] }}</td>
                            <td class="text-center">{{ $row['credits'] }}</td>
                            <td class="text-center" style="font-weight: 600;">{{ $row['grade_letter'] }}</td>
                            <td class="text-center">{{ $row['grade_point_id'] }}</td>
                            <td class="text-center">{{ $row['bobot_id'] }}</td>
                            <td class="text-center">{{ $row['notes'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 8px;">
                                {{ __('academic.student_khs.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background: #E6F2F8; font-weight: 700;">
                        <td colspan="3" class="text-right">{{ __('academic.student_khs.print.summary.total') }}</td>
                        <td class="text-center">{{ $semester['total_sks'] ?? 0 }}</td>
                        <td colspan="2"></td>
                        <td class="text-center">{{ $semester['total_bobot_id'] ?? '0,00' }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-left" style="font-weight: 700;">
                            {{ __('academic.student_khs.print.summary.ips') }} : {{ $semester['ips_id'] ?? '0,00' }}
                        </td>
                        <td colspan="4" class="text-left" style="font-weight: 700;">
                            {{ __('academic.student_khs.print.summary.ipk') }} : {{ $semester['ipk_id'] ?? '0,00' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        @empty
            <div class="notice-box" style="text-align: center;">
                {{ __('academic.student_khs.print.empty_semesters') }}
            </div>
        @endforelse

        <!-- Bottom Right Ketua Prodi Signature -->
        <table class="signature-table">
            <tr>
                <td style="width: 55%;"></td>
                <td style="width: 45%;">
                    <div>{{ $report['kaprodi']['date_label'] ?? '' }}</div>
                    <div style="font-weight: 600; margin-top: 2px;">{{ $report['kaprodi']['title'] ?? '' }}</div>
                    <div style="height: 54px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $report['kaprodi']['name'] ?? '' }}</div>
                    <div style="margin-top: 2px;">{{ $report['kaprodi']['id_label'] ?? '' }}</div>
                </td>
            </tr>
        </table>
    </div>
@endsection
