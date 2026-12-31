@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .teaching-sk-table th,
        .teaching-sk-table td {
            font-size: 8.5px;
            padding: 3.5px 4px;
        }

        .total-sks-row td {
            background: #F4F4F5;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait SK Jadwal Mengajar Dosen (rep-jadwalmengajar); logic-free Blade template -->
    @forelse ($report['lecturers'] as $lecturer)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.lecturer_teaching_sk.meta.nip') }}</td>
                    <td style="width: 44%;">: {{ $lecturer['nip'] }}</td>
                    <td style="width: 12%; font-weight: 700;">{{ __('academic_reports.lecturer_teaching_sk.meta.nidn') }}</td>
                    <td style="width: 28%;">: {{ $lecturer['nidn'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_teaching_sk.meta.lecturer_name') }}</td>
                    <td colspan="3">: {{ $lecturer['name'] }}</td>
                </tr>
            </table>

            <table class="report-table teaching-sk-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.lecturer_teaching_sk.columns.no') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.lecturer_teaching_sk.columns.code') }}</th>
                        <th class="text-left">{{ __('academic_reports.lecturer_teaching_sk.columns.course_name') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.lecturer_teaching_sk.columns.teaching_sks') }}</th>
                        <th style="width: 5%;">{{ __('academic_reports.lecturer_teaching_sk.columns.semester') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.lecturer_teaching_sk.columns.class_name') }}</th>
                        <th class="text-left" style="width: 15%;">{{ __('academic_reports.lecturer_teaching_sk.columns.study_program') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.lecturer_teaching_sk.columns.day') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.lecturer_teaching_sk.columns.time') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.lecturer_teaching_sk.columns.room') }}</th>
                        @if ($report['show_participants'])
                            <th style="width: 7%;">{{ __('academic_reports.lecturer_teaching_sk.columns.participants') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lecturer['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['course_code'] }}</td>
                            <td class="text-left">{{ $row['course_name'] }}</td>
                            <td class="text-right">{{ $row['teaching_sks'] }}</td>
                            <td class="text-center">{{ $row['semester'] }}</td>
                            <td class="text-center">{{ $row['class_name'] }}</td>
                            <td class="text-left">{{ $row['study_program_name'] }}</td>
                            <td class="text-center">{{ $row['day_name'] }}</td>
                            <td class="text-center">{{ $row['time_range'] }}</td>
                            <td class="text-center">{{ $row['room_name'] }}</td>
                            @if ($report['show_participants'])
                                <td class="text-center">{{ $row['participant_count'] }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $report['col_count'] }}" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.lecturer_teaching_sk.empty_rows') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-sks-row">
                        <td colspan="3" class="text-right">{{ __('academic_reports.lecturer_teaching_sk.columns.total_sks') }}</td>
                        <td class="text-right">{{ $lecturer['total_teaching_sks'] }}</td>
                        <td colspan="{{ $report['trailing_total_colspan'] }}"></td>
                    </tr>
                </tfoot>
            </table>

            <table class="signature-table">
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="width: 40%;">
                        <div>{{ $lecturer['city_date_label'] }}</div>
                        <div style="font-weight: 600;">{{ $lecturer['head_title'] }}</div>
                        <div style="height: 52px; display: flex; align-items: center; justify-content: center;">
                            @if (! empty($lecturer['qr_or_signature_data_uri']))
                                <img src="{{ $lecturer['qr_or_signature_data_uri'] }}" alt="TTD" class="signature-img">
                            @endif
                        </div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $lecturer['head_name'] }}</div>
                        <div>{{ $lecturer['head_id_label'] }} {{ $lecturer['head_id_number'] }}</div>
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
            <div class="notice-box text-center">{{ __('academic_reports.lecturer_teaching_sk.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
