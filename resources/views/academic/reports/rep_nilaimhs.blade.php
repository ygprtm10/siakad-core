@extends('academic.reports._layout')

@push('styles')
    <style>
        .nilaimhs-title-wrap {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .nilaimhs-title {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .nilaimhs-sub {
            font-size: 10.5px;
            font-weight: 600;
            margin: 1px 0;
        }

        .comp-weight {
            font-size: 8.5px;
            font-weight: 400;
            color: #27272A;
            margin-top: 1px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 LAPORAN DAFTAR NILAI MAHASISWA (rep-nilaimhs) with dynamic components; logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="nilaimhs-title-wrap">
                <h1 class="nilaimhs-title">{{ $report['heading'] }}</h1>
                <div class="nilaimhs-sub">
                    {{ __('academic_reports.student_grade_list.program_prefix', ['program' => $class['study_program_label']]) }}
                </div>
                <div class="nilaimhs-sub">
                    {{ __('academic_reports.student_grade_list.period_prefix', ['period' => $class['period_label']]) }}
                </div>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_grade_list.meta.course') }}</td>
                    <td style="width: 40%;">: {{ $class['course_name'] }}</td>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.student_grade_list.meta.class_name') }}</td>
                    <td style="width: 30%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_grade_list.meta.lecturer') }}</td>
                    <td>: {{ $class['lecturer_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.student_grade_list.meta.study_system') }}</td>
                    <td>: {{ $class['study_system_label'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.student_grade_list.columns.no') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.student_grade_list.columns.nim') }}</th>
                        <th class="text-left" style="width: 24%;">{{ __('academic_reports.student_grade_list.columns.name') }}</th>
                        @foreach ($class['components'] as $component)
                            <th>
                                <div>{{ $component['label'] }}</div>
                                <div class="comp-weight">{{ $component['weight_label'] }}</div>
                            </th>
                        @endforeach
                        <th style="width: 8%;">{{ __('academic_reports.student_grade_list.columns.score') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.student_grade_list.columns.grade_point') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.student_grade_list.columns.grade_letter') }}</th>
                        <th class="text-left" style="width: 11%;">{{ __('academic_reports.student_grade_list.columns.notes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($class['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center" style="font-family: monospace;">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            @foreach ($row['component_scores'] as $compScore)
                                <td class="text-center">{{ $compScore }}</td>
                            @endforeach
                            <td class="text-center" style="font-weight: 600;">{{ $row['numeric_score_label'] }}</td>
                            <td class="text-center">{{ $row['grade_point_label'] }}</td>
                            <td class="text-center" style="font-weight: 700;">{{ $row['grade_letter'] }}</td>
                            <td class="text-left">{{ $row['notes'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 7 + count($class['components']) }}" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.student_grade_list.empty_students') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box">{{ __('academic_reports.student_grade_list.empty_classes') }}</div>
        </div>
    @endforelse
@endsection
