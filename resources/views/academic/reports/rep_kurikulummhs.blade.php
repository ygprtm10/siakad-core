@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .curr-table th,
        .curr-table td {
            border: 1px solid #18181B;
            padding: 3px 4px;
            font-size: 8px;
            vertical-align: middle;
        }

        .curr-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .curr-sem-row td {
            background: #F4F4F5;
            font-weight: 700;
            font-size: 8.5px;
            padding: 3px 6px;
        }

        .pill-unlocked {
            display: inline-block;
            background: #E4E4E7;
            color: #3F3F46;
            border-radius: 3px;
            padding: 1px 4px;
            font-size: 7px;
            font-weight: 600;
            margin-left: 3px;
        }

        .pill-mandatory {
            display: inline-block;
            background: #DBEAFE;
            color: #1D4ED8;
            border-radius: 3px;
            padding: 1px 4px;
            font-size: 7px;
            font-weight: 700;
        }

        .pill-elective {
            display: inline-block;
            background: #E4E4E7;
            color: #3F3F46;
            border-radius: 3px;
            padding: 1px 4px;
            font-size: 7px;
            font-weight: 600;
        }

        .summary-box {
            border: 1px solid #18181B;
            width: 52%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        .summary-box th,
        .summary-box td {
            border: 1px solid #18181B;
            padding: 4px 6px;
            font-size: 8.5px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Multi-Student Kurikulum Mahasiswa (rep-kurikulummhs); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_curriculum.meta.nim') }}</td>
                    <td style="width: 35%;">: {{ $student['nim'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.student_curriculum.meta.study_program') }}</td>
                    <td style="width: 32%;">: {{ $student['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_curriculum.meta.name') }}</td>
                    <td>: {{ $student['full_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_curriculum.meta.advisor') }}</td>
                    <td>: {{ $student['advisor_name'] }}</td>
                </tr>
            </table>

            <table class="report-table curr-table">
                <thead>
                    <tr>
                        <th colspan="7" style="width: 58%;">{{ __('academic_reports.student_curriculum.left_heading') }}</th>
                        <th colspan="4" style="width: 42%;">{{ $student['right_heading'] }}</th>
                    </tr>
                    <tr>
                        <th style="width: 3%;">{{ __('academic_reports.student_curriculum.columns.no') }}</th>
                        <th style="width: 5%;">{{ __('academic_reports.student_curriculum.columns.curriculum') }}</th>
                        <th class="text-left" style="width: 26%;">{{ __('academic_reports.student_curriculum.columns.course') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.student_curriculum.columns.semester') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_curriculum.columns.sks') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.student_curriculum.columns.grade') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.student_curriculum.columns.source') }}</th>
                        <th class="text-left" style="width: 24%;">{{ __('academic_reports.student_curriculum.columns.course') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.student_curriculum.columns.type') }}</th>
                        <th style="width: 5%;">{{ __('academic_reports.student_curriculum.columns.sks') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.student_curriculum.columns.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student['semesters'] as $semesterGroup)
                        <tr class="curr-sem-row">
                            <td colspan="11">{{ $semesterGroup['semester_label'] }}</td>
                        </tr>
                        @foreach ($semesterGroup['rows'] as $row)
                            <tr>
                                <td class="text-center">{{ $row['no'] }}</td>
                                <td class="text-center">{{ $row['left_curriculum'] }}</td>
                                <td class="text-left">
                                    {{ $row['left_course'] }}
                                    @if ($row['left_unlocked'])
                                        <span class="pill-unlocked">{{ __('academic_reports.student_curriculum.unlocked_badge') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row['left_semester'] }}</td>
                                <td class="text-center">{{ $row['left_sks'] }}</td>
                                <td class="text-center" style="font-weight: 600;">{{ $row['left_grade'] }}</td>
                                <td class="text-center">{{ $row['left_source'] }}</td>
                                <td class="text-left">{{ $row['right_course'] }}</td>
                                <td class="text-center">
                                    @if ($row['right_type_label'] !== '')
                                        <span class="{{ $row['right_is_mandatory'] ? 'pill-mandatory' : 'pill-elective' }}">
                                            {{ $row['right_type_label'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row['right_sks'] }}</td>
                                <td class="text-center" style="font-weight: 600;">{{ $row['right_passed_label'] }}</td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="11" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.student_curriculum.empty_courses') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background: #E6F2F8; font-weight: 700;">
                        <td colspan="9" class="text-right">{{ __('academic_reports.student_curriculum.columns.total_sks') }}</td>
                        <td class="text-center">{{ $student['total_curriculum_sks'] }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Bottom Summary Box + Right Signature -->
            <table style="width: 100%; border-collapse: collapse; margin-top: 8px;">
                <tr>
                    <td style="width: 58%; vertical-align: top;">
                        <table class="summary-box" style="width: 92%;">
                            <thead>
                                <tr style="background: #E6F2F8;">
                                    <th colspan="2" class="text-left">{{ $student['summary_heading'] }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="width: 76%;">{{ __('academic_reports.student_curriculum.summary.min_required_sks') }}</td>
                                    <td class="text-center" style="font-weight: 700;">{{ $student['min_required_sks'] }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('academic_reports.student_curriculum.summary.passed_sks') }}</td>
                                    <td class="text-center" style="font-weight: 700;">{{ $student['passed_sks'] }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('academic_reports.student_curriculum.summary.remaining_sks') }}</td>
                                    <td class="text-center" style="font-weight: 700;">{{ $student['remaining_sks'] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                    <td style="width: 42%; vertical-align: top; text-align: center; font-size: 9.5px;">
                        <div>{{ $student['city_date_label'] }}</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ $student['study_program_head_title'] }}</div>
                        <div style="height: 46px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $student['study_program_head_name'] }}</div>
                        @if ($student['study_program_head_id_full'] !== '')
                            <div style="margin-top: 2px;">{{ $student['study_program_head_id_full'] }}</div>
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
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.student_curriculum.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
