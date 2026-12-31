@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .flag-red {
            color: #DC2626;
            font-weight: 700;
        }

        .exam-table th,
        .exam-table td {
            border: 1px solid #18181B;
            padding: 4px 5px;
            font-size: 9px;
            vertical-align: middle;
        }

        .sig-cell {
            height: 22px;
            font-size: 8.5px;
            color: #3F3F46;
            vertical-align: top;
            text-align: left;
            padding: 3px 5px;
        }

        .sig-even {
            vertical-align: bottom;
        }

        .legend-red {
            margin-top: 6px;
            font-size: 8.5px;
            color: #DC2626;
            line-height: 1.45;
        }

        .minutes-box {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .minutes-box td {
            border: 1px solid #18181B;
            padding: 6px 8px;
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Berita Acara & Daftar Hadir Ujian (rep-absensiujian); logic-free Blade template -->
    @forelse ($report['blocks'] as $block)
        @foreach ($block['pages'] as $page)
            <div class="sheet {{ (! $loop->last || $report['show_minutes_page'] || ! $loop->parent->last) ? 'page-break' : '' }}">
                @include('academic.reports._kop')

                <h1 class="report-title">{{ $block['heading'] }}</h1>

                <table class="meta-table">
                    <tr>
                        <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.exam_type') }}</td>
                        <td style="width: 34%;">: {{ $block['exam_type_label'] }}</td>
                        <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.course') }}</td>
                        <td style="width: 34%;">: {{ $block['course_label'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.study_program') }}</td>
                        <td>: {{ $block['study_program_label'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.class_name') }}</td>
                        <td>: {{ $block['class_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.period') }}</td>
                        <td>: {{ $block['period_label'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.room') }}</td>
                        <td>: {{ $block['room_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.schedule') }}</td>
                        <td>: {{ $block['schedule_label'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.group') }}</td>
                        <td>: {{ $block['group_label'] }}</td>
                    </tr>
                </table>

                <table class="report-table exam-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ __('academic_reports.exam_minutes.columns.no') }}</th>
                            <th style="width: 18%;">{{ __('academic_reports.exam_minutes.columns.nim') }}</th>
                            <th class="text-left" style="width: 44%;">{{ __('academic_reports.exam_minutes.columns.name') }}</th>
                            <th colspan="2" style="width: 32%;">{{ __('academic_reports.exam_minutes.columns.signature') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($page['has_rows'])
                            @foreach ($page['row_pairs'] as $pair)
                                <tr>
                                    <td class="text-center">{{ $pair['left']['no'] }}</td>
                                    <td class="text-center">
                                        {{ $pair['left']['nim'] }}@if ($pair['left']['marker'] !== '')<span class="flag-red">{{ $pair['left']['marker'] }}</span>@endif
                                    </td>
                                    <td class="text-left">{{ $pair['left']['name'] }}</td>
                                    @if ($pair['right'] !== null)
                                        <td rowspan="2" class="sig-cell sig-odd" style="width: 16%;">{{ $pair['left']['no'] }}.</td>
                                        <td rowspan="2" class="sig-cell sig-even" style="width: 16%;">{{ $pair['right']['no'] }}.</td>
                                    @else
                                        <td colspan="2" class="sig-cell sig-odd">{{ $pair['left']['no'] }}.</td>
                                    @endif
                                </tr>
                                @if ($pair['right'] !== null)
                                    <tr>
                                        <td class="text-center">{{ $pair['right']['no'] }}</td>
                                        <td class="text-center">
                                            {{ $pair['right']['nim'] }}@if ($pair['right']['marker'] !== '')<span class="flag-red">{{ $pair['right']['marker'] }}</span>@endif
                                        </td>
                                        <td class="text-left">{{ $pair['right']['name'] }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="text-center" style="padding: 12px;">
                                    {{ __('academic_reports.exam_minutes.empty_students') }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <div class="legend-red">
                    <div>{{ __('academic_reports.exam_minutes.legend_finance') }}</div>
                    <div>{{ __('academic_reports.exam_minutes.legend_attendance', ['min' => $block['min_attendance_percent']]) }}</div>
                    <div>{{ __('academic_reports.exam_minutes.legend_both') }}</div>
                </div>

                @if ($report['show_signature'])
                    <table class="signature-table">
                        <tr>
                            <td style="width: 60%;"></td>
                            <td style="width: 40%;">
                                <div>{{ $block['city_date_label'] }}</div>
                                <div style="font-weight: 600;">{{ __('academic_reports.exam_minutes.lecturer_signatory') }}</div>
                                <div style="height: 52px; display: flex; align-items: center; justify-content: center;">
                                    @if (! empty($block['signature_data_uri']))
                                        <img src="{{ $block['signature_data_uri'] }}" alt="TTD" class="signature-img">
                                    @endif
                                </div>
                                <div style="font-weight: 700; text-decoration: underline;">{{ $block['lecturer_name'] }}</div>
                                <div>{{ $block['lecturer_id_label'] }} {{ $block['lecturer_id_number'] }}</div>
                            </td>
                        </tr>
                    </table>
                @endif

                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            </div>
        @endforeach

        @if ($report['show_minutes_page'])
            <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
                @include('academic.reports._kop')

                <h1 class="report-title">{{ __('academic_reports.exam_minutes.minutes_heading') }}</h1>

                <p style="font-size: 10px; line-height: 1.5; margin: 8px 0 12px 0;">
                    {{ __('academic_reports.exam_minutes.minutes_intro', [
                        'exam' => $block['exam_type_label'],
                        'course' => $block['course_label'],
                        'class' => $block['class_name'],
                        'prodi' => $block['study_program_label'],
                        'period' => $block['period_label'],
                    ]) }}
                </p>

                <table class="minutes-box">
                    <tr>
                        <td style="width: 34%; font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.schedule') }}</td>
                        <td>{{ $block['schedule_label'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.meta.room') }}</td>
                        <td>{{ $block['room_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.minutes_fields.total_registered') }}</td>
                        <td>{{ $block['total_participants'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.minutes_fields.total_present') }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_minutes.minutes_fields.total_absent') }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; height: 90px;">{{ __('academic_reports.exam_minutes.minutes_fields.incidents') }}</td>
                        <td></td>
                    </tr>
                </table>

                <table class="signature-table" style="margin-top: 24px;">
                    <tr>
                        <td style="width: 50%;">
                            <div>{{ __('academic_reports.exam_minutes.supervisor_signatory') }}</div>
                            <div style="height: 54px;"></div>
                            <div>( ........................................ )</div>
                        </td>
                        <td style="width: 50%;">
                            <div>{{ $block['city_date_label'] }}</div>
                            <div style="font-weight: 600;">{{ __('academic_reports.exam_minutes.lecturer_signatory') }}</div>
                            <div style="height: 54px; display: flex; align-items: center; justify-content: center;">
                                @if ($report['show_signature'] && ! empty($block['signature_data_uri']))
                                    <img src="{{ $block['signature_data_uri'] }}" alt="TTD" class="signature-img">
                                @endif
                            </div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $block['lecturer_name'] }}</div>
                            <div>{{ $block['lecturer_id_label'] }} {{ $block['lecturer_id_number'] }}</div>
                        </td>
                    </tr>
                </table>

                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            </div>
        @endif
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.exam_minutes.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
