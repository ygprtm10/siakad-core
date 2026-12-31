@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .card-title-stack {
            text-align: center;
            margin: 6px 0 12px 0;
        }

        .card-title-stack h1 {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }

        .card-title-stack .period-line {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 2px 0 0 0;
        }

        .photo-box {
            width: 84px;
            height: 112px;
            border: 1px solid #18181B;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #FAFAFA;
            font-size: 9px;
            font-weight: 600;
            color: #71717A;
        }

        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .notes-section {
            margin-top: 14px;
            font-size: 9px;
            line-height: 1.45;
        }

        .notes-title {
            font-weight: 700;
            text-decoration: underline;
            margin-bottom: 4px;
        }

        .notes-list {
            margin: 0;
            padding-left: 16px;
        }

        .notes-list li {
            margin-bottom: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Kartu Ujian Mahasiswa (rep-kartuujian); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="card-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <div class="period-line">{{ $report['period_upper'] }}</div>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.exam_card.meta.name') }}</td>
                    <td style="width: 34%;">: {{ $student['name'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.exam_card.meta.study_program') }}</td>
                    <td style="width: 30%;">: {{ $student['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.exam_card.meta.nim') }}</td>
                    <td>: {{ $student['nim'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.exam_card.meta.semester') }}</td>
                    <td>: {{ $student['semester'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.exam_card.columns.no') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.exam_card.columns.code') }}</th>
                        <th class="text-left">{{ __('academic_reports.exam_card.columns.course_name') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.exam_card.columns.attendance') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.exam_card.columns.sks') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.exam_card.columns.signature') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student['courses'] as $course)
                        <tr>
                            <td class="text-center">{{ $course['no'] }}</td>
                            <td class="text-center">{{ $course['course_code'] }}</td>
                            <td class="text-left">{{ $course['course_name'] }}</td>
                            <td class="text-center">{{ $course['attendance_status'] }}</td>
                            <td class="text-center">{{ $course['sks'] }}</td>
                            <td style="height: 22px;"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.exam_card.empty_courses') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right" style="font-weight: 700;">
                            {{ __('academic_reports.exam_card.columns.total_sks') }}
                        </td>
                        <td class="text-center" style="font-weight: 700;">{{ $student['total_sks'] }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <table class="signature-table" style="margin-top: 14px;">
                <tr>
                    <td style="width: 28%; text-align: left; padding-left: 12px;">
                        <div class="photo-box">
                            @if (! empty($student['photo_data_uri']))
                                <img src="{{ $student['photo_data_uri'] }}" alt="Foto Mahasiswa">
                            @else
                                <span>{{ __('academic_reports.exam_card.photo_placeholder') }}</span>
                            @endif
                        </div>
                    </td>
                    <td style="width: 32%;"></td>
                    <td style="width: 40%;">
                        <div>{{ $student['city_date_label'] }}</div>
                        <div style="font-weight: 600;">{{ $student['head_title'] }}</div>
                        <div style="height: 52px; display: flex; align-items: center; justify-content: center;">
                            @if (! empty($student['signature_data_uri']))
                                <img src="{{ $student['signature_data_uri'] }}" alt="TTD" class="signature-img">
                            @endif
                        </div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $student['head_name'] }}</div>
                        <div>{{ $student['head_id_label'] }} {{ $student['head_id_number'] }}</div>
                    </td>
                </tr>
            </table>

            <div class="notes-section">
                <div class="notes-title">{{ __('academic_reports.exam_card.notes_title') }}</div>
                <ol class="notes-list">
                    @foreach ($report['notes'] as $note)
                        <li>{{ $note }}</li>
                    @endforeach
                </ol>
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.exam_card.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
