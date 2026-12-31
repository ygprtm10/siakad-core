@extends('academic.reports._layout')

@push('styles')
    <style>
        .krs-title-box {
            border: 1.5px solid #18181B;
            padding: 6px 12px;
            text-align: center;
            margin: 10px auto 10px auto;
            max-width: 72%;
        }

        .krs-title-main {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0;
        }

        .krs-title-period {
            font-size: 10.5px;
            font-weight: 600;
            margin: 2px 0 0 0;
        }

        .krs-caption {
            font-style: italic;
            font-size: 10px;
            margin: 6px 0 6px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Kartu Rencana Studi (rep-krsmahasiswa); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <table class="meta-table" style="margin-bottom: 8px;">
                <tr>
                    <td style="width: 28%; font-weight: 700;">{{ __('academic_reports.krs.meta.student_name') }}</td>
                    <td style="width: 27%;">: {{ $student['full_name'] }}</td>
                    <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.krs.meta.major') }}</td>
                    <td style="width: 28%;">: {{ $student['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.krs.meta.nim') }}</td>
                    <td>: {{ $student['nim'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.krs.meta.semester') }}</td>
                    <td>: {{ $student['semester'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.krs.meta.credits_obtained') }}</td>
                    <td>: {{ $student['total_sks'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.krs.meta.ipk') }}</td>
                    <td>: {{ $student['ipk'] }}</td>
                </tr>
            </table>

            <div class="krs-title-box">
                <p class="krs-title-main">{{ $report['heading'] }}</p>
                <p class="krs-title-period">{{ $student['period_name'] }}</p>
            </div>

            <p class="krs-caption">{{ __('academic_reports.krs.caption') }}</p>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.krs.columns.no') }}</th>
                        <th style="width: 14%;">{{ __('academic_reports.krs.columns.course_code') }}</th>
                        <th class="text-left" style="width: 34%;">{{ __('academic_reports.krs.columns.course_name') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.krs.columns.sks') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.krs.columns.class_name') }}</th>
                        <th class="text-left" style="width: 27%;">{{ __('academic_reports.krs.columns.lecturer') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student['courses'] as $course)
                        <tr>
                            <td class="text-center">{{ $course['no'] }}</td>
                            <td class="text-center">{{ $course['course_code'] }}</td>
                            <td class="text-left">{{ $course['course_name'] }}</td>
                            <td class="text-center">{{ $course['sks'] }}</td>
                            <td class="text-center">{{ $course['class_name'] }}</td>
                            <td class="text-left">{{ $course['lecturer_name'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.krs.empty_courses') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background: #E6F2F8; font-weight: 700;">
                        <td colspan="3" class="text-right">{{ __('academic_reports.krs.columns.total') }}</td>
                        <td class="text-center">{{ $student['total_sks'] }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>

            <table class="signature-table">
                <tr>
                    <td style="width: 58%;"></td>
                    <td style="width: 42%;">
                        <div>{{ $student['sign_date_label'] }}</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ __('academic_reports.krs.advisor_title') }}</div>
                        @if (! empty($student['advisor_signature_url']))
                            <div style="margin: 6px 0;">
                                <img src="{{ $student['advisor_signature_url'] }}" alt="Signature" class="signature-img">
                            </div>
                        @else
                            <div style="height: 52px;"></div>
                        @endif
                        <div style="font-weight: 700; text-decoration: underline;">{{ $student['advisor_name'] }}</div>
                        <div style="margin-top: 2px;">{{ __('academic_reports.krs.nip_prefix', ['nip' => $student['advisor_nip']]) }}</div>
                    </td>
                </tr>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <div class="krs-title-box">
                <p class="krs-title-main">{{ $report['heading'] }}</p>
                <p class="krs-title-period">{{ $report['period_name'] }}</p>
            </div>
            <div class="notice-box text-center">{{ __('academic_reports.krs.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
