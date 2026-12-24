@extends('academic.reports._layout')

@section('content')
    <!-- Printable LAPORAN NILAI PERKULIAHAN MAHASISWA (rep-nilaikuliah); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div style="text-align: center; margin: 6px 0 12px 0;">
                <h1 class="report-title" style="margin: 0 0 2px 0;">{{ $report['title'] }}</h1>
                <div style="font-size: 11px; font-weight: 600;">
                    {{ __('academic.reports.lecture_grades.program_prefix', ['program' => $class['program_title']]) }}
                </div>
                <div style="font-size: 10.5px;">
                    {{ __('academic.reports.lecture_grades.period_prefix', ['period' => $class['period']]) }}
                </div>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 600;">{{ __('academic.reports.lecture_grades.meta.course') }}</td>
                    <td style="width: 38%;">: {{ $class['course_name'] }}</td>
                    <td style="width: 16%; font-weight: 600;">{{ __('academic.reports.lecture_grades.meta.class_name') }}</td>
                    <td style="width: 28%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports.lecture_grades.meta.class_group') }}</td>
                    <td>: {{ $class['student_class'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.reports.lecture_grades.meta.credits') }}</td>
                    <td>: {{ $class['credits'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.reports.lecture_grades.meta.course_code') }}</td>
                    <td colspan="3">: {{ $class['course_code'] }}</td>
                </tr>
            </table>

            <table class="report-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('academic.reports.lecture_grades.columns.no') }}</th>
                        <th style="width: 14%;">{{ __('academic.reports.lecture_grades.columns.nim') }}</th>
                        <th class="text-left" style="width: 27%;">{{ __('academic.reports.lecture_grades.columns.student_name') }}</th>
                        <th style="width: 9%;">{{ __('academic.reports.lecture_grades.columns.score') }}</th>
                        <th style="width: 8%;">{{ __('academic.reports.lecture_grades.columns.grade') }}</th>
                        <th style="width: 8%;">{{ __('academic.reports.lecture_grades.columns.passed') }}</th>
                        <th style="width: 11%;">{{ __('academic.reports.lecture_grades.columns.krs_edited') }}</th>
                        <th class="text-left">{{ __('academic.reports.lecture_grades.columns.info') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($class['students'] as $student)
                        <tr>
                            <td class="text-center">{{ $student['no'] }}</td>
                            <td class="text-center" style="font-family: monospace;">{{ $student['nim'] }}</td>
                            <td class="text-left">{{ $student['name'] }}</td>
                            <td class="text-center">{{ $student['score'] }}</td>
                            <td class="text-center" style="font-weight: 600;">{{ $student['grade'] }}</td>
                            <td class="text-center" style="font-weight: 700;">{{ $student['passed'] }}</td>
                            <td class="text-center">{{ $student['krs_edited'] }}</td>
                            <td class="text-left">{{ $student['info'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 12px;">
                                {{ $report['empty_grades_notice'] }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <!-- Attached Footer Box: Tanggal Cetak + Paraf Dosen -->
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #18181B; border-top: none;">
                <tr>
                    <td style="width: 60%; padding: 8px 10px; vertical-align: top; border-right: 1px solid #18181B; font-size: 9.5px;">
                        <strong>{{ __('academic.reports.lecture_grades.footer.print_date') }} :</strong>
                        {{ $report['print_timestamp'] }}
                    </td>
                    <td style="width: 40%; padding: 8px 10px; vertical-align: top; text-align: center; font-size: 9.5px;">
                        <div style="font-weight: 600; margin-bottom: 6px;">
                            {{ __('academic.reports.lecture_grades.footer.lecturer_sign') }} :
                        </div>
                        @if (! empty($class['signature_src']))
                            <div style="min-height: 46px; display: flex; align-items: center; justify-content: center;">
                                <img src="{{ $class['signature_src'] }}" alt="TTD" class="signature-img">
                            </div>
                        @else
                            <div style="height: 46px;"></div>
                        @endif
                        <div style="font-weight: 700; text-decoration: underline;">
                            {{ $class['primary_lecturer_name'] }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['title'] }}</h1>
            <div class="notice-box">{{ __('academic.reports.common.empty_classes') }}</div>
        </div>
    @endforelse
@endsection
