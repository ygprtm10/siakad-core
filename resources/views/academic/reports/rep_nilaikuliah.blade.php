@extends('academic.reports._layout')

@push('styles')
    <style>
        .lecture-grades-title-wrap {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .lecture-grades-title {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .lecture-grades-sub {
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

        .sym-ok {
            font-family: 'DejaVu Sans', sans-serif;
            color: #16a34a;
            font-weight: 700;
            font-size: 10.5px;
        }

        .sym-no {
            font-family: 'DejaVu Sans', sans-serif;
            color: #dc2626;
            font-weight: 700;
            font-size: 10.5px;
        }

        .attached-footer-box {
            width: 100%;
            border: 1px solid #18181B;
            border-top: none;
            padding: 8px 10px 10px 10px;
            font-size: 9.5px;
            line-height: 1.45;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .attached-footer-space {
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .attached-footer-lecturer {
            font-weight: 700;
            text-align: left;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 LAPORAN NILAI PERKULIAHAN MAHASISWA (rep-nilaikuliah) with dynamic components; logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="lecture-grades-title-wrap">
                <h1 class="lecture-grades-title">{{ $report['heading'] }}</h1>
                <div class="lecture-grades-sub">
                    {{ __('academic_reports.lecture_grades.program_prefix', ['program' => $class['study_program_label']]) }}
                </div>
                <div class="lecture-grades-sub">
                    {{ __('academic_reports.lecture_grades.period_prefix', ['period' => $class['period_label']]) }}
                </div>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.lecture_grades.meta.course_name') }}</td>
                    <td style="width: 39%;">: {{ $class['course_name'] }}</td>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.lecture_grades.meta.class_name') }}</td>
                    <td style="width: 29%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecture_grades.meta.class_group') }}</td>
                    <td>: {{ $class['class_group_label'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecture_grades.meta.sks') }}</td>
                    <td>: {{ $class['sks'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecture_grades.meta.course_code') }}</td>
                    <td colspan="3">: {{ $class['course_code'] }}</td>
                </tr>
            </table>

            <table class="report-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.lecture_grades.columns.no') }}</th>
                        <th style="width: 12%;">{{ __('academic_reports.lecture_grades.columns.nim') }}</th>
                        <th class="text-left" style="width: 22%;">{{ __('academic_reports.lecture_grades.columns.name') }}</th>
                        @foreach ($class['components'] as $component)
                            <th>
                                <div>{{ $component['name'] }}</div>
                                <div class="comp-weight">{{ $component['weight_label'] }}</div>
                            </th>
                        @endforeach
                        <th style="width: 7%;">{{ __('academic_reports.lecture_grades.columns.final_score') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecture_grades.columns.grade') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecture_grades.columns.passed') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.lecture_grades.columns.krs_edited') }}</th>
                        <th class="text-left" style="width: 14%;">{{ __('academic_reports.lecture_grades.columns.info') }}</th>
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
                            <td class="text-center" style="font-weight: 600;">{{ $row['final_score_label'] }}</td>
                            <td class="text-center" style="font-weight: 700;">{{ $row['grade_letter'] }}</td>
                            <td class="text-center">
                                @if ($row['is_passed'] === true)
                                    <span class="sym-ok">&#10003;</span>
                                @elseif ($row['is_passed'] === false)
                                    <span class="sym-no">&#215;</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $row['krs_edited_label'] }}</td>
                            <td class="text-left">{{ $row['info_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 8 + count($class['components']) }}" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.lecture_grades.empty_students') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="attached-footer-box">
                <div>
                    <strong>{{ __('academic_reports.lecture_grades.footer.printed_at') }} :</strong>
                    {{ $class['printed_at_label'] }}
                </div>
                <div style="margin-top: 4px; font-weight: 700;">
                    {{ __('academic_reports.lecture_grades.footer.lecturer_sign') }} :
                </div>
                <div class="attached-footer-space">
                    @if (! empty($class['signature_src']))
                        <img src="{{ $class['signature_src'] }}" alt="TTD" class="signature-img">
                    @endif
                </div>
                <div class="attached-footer-lecturer">{{ $class['lecturer_name'] }}</div>
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box">{{ __('academic_reports.lecture_grades.empty_classes') }}</div>
        </div>
    @endforelse
@endsection
