@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .schedule-recap-table th,
        .schedule-recap-table td {
            font-size: 8.5px;
            padding: 3.5px 4.5px;
            word-wrap: break-word;
        }

        .schedule-room {
            display: block;
            font-size: 8px;
            color: #3F3F46;
        }

        .total-sks-row td {
            background: #F4F4F5;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Rekap Jadwal Mengajar Dosen (rep-rekapmengajar); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.lecturer_schedule_recap.meta.study_program') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['study_program_name'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.lecturer_schedule_recap.meta.study_system') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['study_system_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_schedule_recap.meta.curriculum') }}</td>
                <td>: {{ $report['meta']['curriculum_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_schedule_recap.meta.class_name') }}</td>
                <td>: {{ $report['meta']['class_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_schedule_recap.meta.lecturer') }}</td>
                <td colspan="3">: {{ $report['meta']['lecturer_label'] }}</td>
            </tr>
        </table>

        <table class="report-table schedule-recap-table">
            <thead>
                <tr>
                    <th style="width: 3.5%;">{{ __('academic_reports.lecturer_schedule_recap.columns.no') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.lecturer_schedule_recap.columns.code') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('academic_reports.lecturer_schedule_recap.columns.course_name') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.lecturer_schedule_recap.columns.sks') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.lecturer_schedule_recap.columns.semester') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.lecturer_schedule_recap.columns.class_name') }}</th>
                    <th style="width: 10.5%;">{{ __('academic_reports.lecturer_schedule_recap.columns.nip') }}</th>
                    <th class="text-left" style="width: 16%;">{{ __('academic_reports.lecturer_schedule_recap.columns.lecturer') }}</th>
                    <th class="text-left" style="width: 19%;">{{ __('academic_reports.lecturer_schedule_recap.columns.schedule') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.lecturer_schedule_recap.columns.quota') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.lecturer_schedule_recap.columns.participants') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['course_code'] }}</td>
                        <td class="text-left">{{ $row['course_name'] }}</td>
                        <td class="text-center">{{ $row['sks'] }}</td>
                        <td class="text-center">{{ $row['semester'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td class="text-center">{{ $row['lecturer_nip'] }}</td>
                        <td class="text-left">{{ $row['lecturer_name'] }}</td>
                        <td class="text-left">
                            {{ $row['schedule_time'] }}
                            @if ($row['schedule_room'] !== '')
                                <span class="schedule-room">{{ $row['schedule_room'] }}</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $row['quota'] }}</td>
                        <td class="text-center">{{ $row['participants'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.lecturer_schedule_recap.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['show_total_sks'])
                <tfoot>
                    <tr class="total-sks-row">
                        <td colspan="3" class="text-right">{{ __('academic_reports.lecturer_schedule_recap.columns.total_sks') }}</td>
                        <td class="text-center">{{ $report['total_sks'] }}</td>
                        <td colspan="7"></td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <table class="signature-table">
            <tr>
                <td style="width: 65%;"></td>
                <td style="width: 35%;">
                    <div>{{ $report['city_date_label'] }}</div>
                    <div style="font-weight: 600;">{{ $report['head_title'] }}</div>
                    <div style="height: 52px; display: flex; align-items: center; justify-content: center;">
                        @if (! empty($report['signature_data_uri']))
                            <img src="{{ $report['signature_data_uri'] }}" alt="TTD" class="signature-img">
                        @endif
                    </div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $report['head_name'] }}</div>
                    <div>{{ $report['head_id_label'] }} {{ $report['head_id_number'] }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
