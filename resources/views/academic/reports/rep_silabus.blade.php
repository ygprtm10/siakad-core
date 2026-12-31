@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .rps-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        .rps-table th,
        .rps-table td {
            border: 1px solid #18181B;
            padding: 4px 5px;
            font-size: 8.5px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .rps-tint {
            background-color: #DDEBF7 !important;
            font-weight: 700;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .rps-banner-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }

        .rps-banner-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }

        .rps-banner-sub {
            font-size: 9.5px;
            font-weight: 600;
            text-transform: uppercase;
            margin: 1px 0;
        }

        .rps-section-heading {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 8px 0 4px 0;
        }

        .rps-list {
            margin: 0;
            padding-left: 14px;
        }

        .rps-list li {
            margin-bottom: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Silabus Mata Kuliah / RPS (rep-silabus); logic-free Blade template -->
    @forelse ($report['courses'] as $course)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <!-- Boxed RPS Header & Metadata Table -->
            <table class="rps-table">
                <tr>
                    <td style="width: 10%; text-align: center; vertical-align: middle;">
                        @if (! empty($course['logo_data_uri']))
                            <img src="{{ $course['logo_data_uri'] }}" alt="Logo" class="rps-banner-logo">
                        @endif
                    </td>
                    <td colspan="5" style="text-align: center; vertical-align: middle;">
                        <p class="rps-banner-title">{{ $course['institution_upper'] }}</p>
                        <p class="rps-banner-sub">{{ $course['faculty_upper'] }}</p>
                        <p class="rps-banner-sub">{{ $course['level_program_upper'] }}</p>
                    </td>
                </tr>
                <tr>
                    <td colspan="6" class="rps-tint text-center" style="font-size: 10.5px; padding: 5px;">
                        {{ $report['heading'] }}
                    </td>
                </tr>
                <tr class="rps-tint text-center">
                    <td style="width: 26%;">{{ __('academic_reports.course_syllabus.sections.course_name') }}</td>
                    <td style="width: 12%;">{{ __('academic_reports.course_syllabus.sections.course_code') }}</td>
                    <td style="width: 22%;">{{ __('academic_reports.course_syllabus.sections.course_family') }}</td>
                    <td style="width: 12%;">{{ __('academic_reports.course_syllabus.sections.sks') }}</td>
                    <td style="width: 12%;">{{ __('academic_reports.course_syllabus.sections.semester') }}</td>
                    <td style="width: 16%;">{{ __('academic_reports.course_syllabus.sections.compiled_date') }}</td>
                </tr>
                <tr class="text-center">
                    <td class="text-left" style="font-weight: 700;">{{ $course['course_name'] }}</td>
                    <td>{{ $course['course_code'] }}</td>
                    <td>{{ $course['course_family'] }}</td>
                    <td>{{ $course['sks'] }}</td>
                    <td>{{ $course['semester'] }}</td>
                    <td>{{ $course['compiled_date_label'] }}</td>
                </tr>
                <tr>
                    <td rowspan="2" class="rps-tint text-center" style="vertical-align: middle;">
                        {{ __('academic_reports.course_syllabus.sections.authorization') }}
                    </td>
                    <td colspan="2" class="rps-tint text-center">{{ __('academic_reports.course_syllabus.sections.coordinator') }}</td>
                    <td colspan="3" class="rps-tint text-center">{{ __('academic_reports.course_syllabus.sections.head_of_program') }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="text-center">
                        <div style="height: 36px; display: flex; align-items: center; justify-content: center;">
                            @if (! empty($course['coordinator_sig_uri']))
                                <img src="{{ $course['coordinator_sig_uri'] }}" alt="TTD" style="max-height: 34px; max-width: 100px;">
                            @endif
                        </div>
                        <div style="font-weight: 700;">{{ $course['coordinator_name'] }}</div>
                    </td>
                    <td colspan="3" class="text-center">
                        <div style="height: 36px; display: flex; align-items: center; justify-content: center;">
                            @if (! empty($course['head_sig_uri']))
                                <img src="{{ $course['head_sig_uri'] }}" alt="TTD" style="max-height: 34px; max-width: 100px;">
                            @endif
                        </div>
                        <div style="font-weight: 700;">{{ $course['head_name'] }}</div>
                    </td>
                </tr>
                <tr>
                    <td rowspan="4" class="rps-tint" style="vertical-align: middle;">
                        {{ __('academic_reports.course_syllabus.sections.cp') }}
                    </td>
                    <td colspan="5" class="rps-tint">{{ __('academic_reports.course_syllabus.sections.cpl_prodi') }}</td>
                </tr>
                <tr>
                    <td colspan="5">
                        @if (count($course['cpls']) > 0)
                            <ul class="rps-list">
                                @foreach ($course['cpls'] as $cpl)
                                    <li><strong>{{ $cpl['code'] }}:</strong> {{ $cpl['description'] }}</li>
                                @endforeach
                            </ul>
                        @else
                            {{ __('academic_reports.course_syllabus.empty_data') }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td colspan="5" class="rps-tint">{{ __('academic_reports.course_syllabus.sections.cpmk') }}</td>
                </tr>
                <tr>
                    <td colspan="5">
                        @if (count($course['cpmks']) > 0)
                            <ul class="rps-list">
                                @foreach ($course['cpmks'] as $cpmk)
                                    <li><strong>{{ $cpmk['code'] }}:</strong> {{ $cpmk['description'] }}</li>
                                @endforeach
                            </ul>
                        @else
                            {{ __('academic_reports.course_syllabus.empty_data') }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.short_description') }}</td>
                    <td colspan="5">{{ $course['short_description'] }}</td>
                </tr>
                <tr>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.study_material') }}</td>
                    <td colspan="5">{{ $course['study_material'] }}</td>
                </tr>
                <tr>
                    <td rowspan="2" class="rps-tint">{{ __('academic_reports.course_syllabus.sections.references') }}</td>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.main_references') }}</td>
                    <td colspan="4">{{ $course['main_references'] }}</td>
                </tr>
                <tr>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.support_references') }}</td>
                    <td colspan="4">{{ $course['support_references'] }}</td>
                </tr>
                <tr>
                    <td rowspan="2" class="rps-tint">{{ __('academic_reports.course_syllabus.sections.media') }}</td>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.software_media') }}</td>
                    <td colspan="4">{{ $course['software_media'] }}</td>
                </tr>
                <tr>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.hardware_media') }}</td>
                    <td colspan="4">{{ $course['hardware_media'] }}</td>
                </tr>
                <tr>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.lecturers') }}</td>
                    <td colspan="5">{{ $course['lecturers_label'] }}</td>
                </tr>
                <tr>
                    <td class="rps-tint">{{ __('academic_reports.course_syllabus.sections.prerequisites') }}</td>
                    <td colspan="5">{{ $course['prerequisites_label'] }}</td>
                </tr>
            </table>

            <!-- Rencana Pembelajaran (8 numbered columns (1)..(8)) -->
            <div class="rps-section-heading">{{ __('academic_reports.course_syllabus.sections.learning_plan') }}</div>
            <table class="rps-table">
                <thead>
                    <tr class="rps-tint text-center">
                        <th rowspan="2" style="width: 5%;">{{ __('academic_reports.course_syllabus.plan_columns.week') }}</th>
                        <th rowspan="2" style="width: 15%;">{{ __('academic_reports.course_syllabus.plan_columns.cpmk') }}</th>
                        <th colspan="2" style="width: 24%;">{{ __('academic_reports.course_syllabus.plan_columns.assessment') }}</th>
                        <th colspan="2" style="width: 24%;">{{ __('academic_reports.course_syllabus.plan_columns.methods') }}</th>
                        <th rowspan="2" style="width: 24%;">{{ __('academic_reports.course_syllabus.plan_columns.material') }}</th>
                        <th rowspan="2" style="width: 8%;">{{ __('academic_reports.course_syllabus.plan_columns.weight') }}</th>
                    </tr>
                    <tr class="rps-tint text-center">
                        <th>{{ __('academic_reports.course_syllabus.plan_columns.indicator') }}</th>
                        <th>{{ __('academic_reports.course_syllabus.plan_columns.criteria') }}</th>
                        <th>{{ __('academic_reports.course_syllabus.plan_columns.offline') }}</th>
                        <th>{{ __('academic_reports.course_syllabus.plan_columns.online') }}</th>
                    </tr>
                    <tr class="rps-tint text-center">
                        <th>(1)</th>
                        <th>(2)</th>
                        <th>(3)</th>
                        <th>(4)</th>
                        <th>(5)</th>
                        <th>(6)</th>
                        <th>(7)</th>
                        <th>(8)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($course['weekly_plans'] as $plan)
                        <tr>
                            <td class="text-center">{{ $plan['week'] }}</td>
                            <td class="text-left">{{ $plan['cpmk'] }}</td>
                            <td class="text-left">{{ $plan['indicator'] }}</td>
                            <td class="text-left">{{ $plan['criteria'] }}</td>
                            <td class="text-left">{{ $plan['offline_method'] }}</td>
                            <td class="text-left">{{ $plan['online_method'] }}</td>
                            <td class="text-left">{{ $plan['material'] }}</td>
                            <td class="text-center">{{ $plan['weight'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.course_syllabus.empty_data') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <!-- Rencana Evaluasi -->
            <div class="rps-section-heading">{{ __('academic_reports.course_syllabus.sections.evaluation_plan') }}</div>
            <table class="rps-table">
                <thead>
                    <tr class="rps-tint text-center">
                        <th style="width: 30%;">{{ __('academic_reports.course_syllabus.eval_columns.component') }}</th>
                        <th style="width: 55%;">{{ __('academic_reports.course_syllabus.eval_columns.method') }}</th>
                        <th style="width: 15%;">{{ __('academic_reports.course_syllabus.eval_columns.weight') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($course['evaluations'] as $eval)
                        <tr>
                            <td class="text-left">{{ $eval['component'] }}</td>
                            <td class="text-left">{{ $eval['method'] }}</td>
                            <td class="text-center">{{ $eval['weight'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.course_syllabus.empty_data') }}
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
            <div class="notice-box text-center">{{ __('academic_reports.course_syllabus.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
