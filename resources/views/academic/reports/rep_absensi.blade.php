@extends('academic.reports._layout')

@push('styles')
    <style>
        .attendance-table th,
        .attendance-table td {
            border: 1px solid #18181B;
            padding: 3px 4px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .attendance-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .attendance-date {
            display: block;
            font-size: 6.5px;
            font-weight: 400;
            color: #3F3F46;
            margin-top: 2px;
            white-space: nowrap;
        }

        .page-indicator {
            text-align: right;
            font-size: 9px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #27272A;
        }
    </style>
@endpush

@section('content')
    <!-- Printable Daftar Hadir Mahasiswa (rep-absensi); logic-free Blade template -->
    @forelse ($report['pages'] as $page)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $page['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 600;">{{ __('academic_reports.attendance.meta.course') }}</td>
                    <td style="width: 36%;">: {{ $page['course_code'] }} - {{ $page['course_name'] }}</td>
                    <td style="width: 14%; font-weight: 600;">{{ __('academic_reports.attendance.meta.lecturer_name') }}</td>
                    <td style="width: 36%;">: {{ $page['lecturer_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.attendance.meta.curriculum') }}</td>
                    <td>: {{ $page['curriculum_year'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.attendance.meta.semester') }}</td>
                    <td>: {{ $page['semester'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.attendance.meta.class_name') }}</td>
                    <td>: {{ $page['class_name'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.attendance.meta.credits') }}</td>
                    <td>: {{ $page['credits'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.attendance.meta.room') }}</td>
                    <td>: {{ $page['room'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.attendance.meta.schedule') }}</td>
                    <td>: {{ $page['schedule_label'] }}</td>
                </tr>
            </table>

            <div class="page-indicator">{{ $page['page_label'] }}</div>

            <table class="report-table attendance-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 3.5%;">{{ __('academic_reports.attendance.columns.no') }}</th>
                        <th rowspan="2" style="width: 10%;">{{ __('academic_reports.attendance.columns.nim') }}</th>
                        <th rowspan="2" class="text-left" style="width: 18.5%;">{{ __('academic_reports.attendance.columns.name') }}</th>
                        <th colspan="16">{{ __('academic_reports.attendance.columns.meetings') }}</th>
                    </tr>
                    <tr>
                        @foreach ($page['meetings'] as $slot)
                            <th style="width: 4.25%;">
                                <div>{{ $slot['number'] }}</div>
                                @if ($slot['date_label'] !== '')
                                    <span class="attendance-date">{{ $slot['date_label'] }}</span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($page['rows'] as $row)
                        <tr>
                            <td class="text-center" style="height: 22px;">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            @foreach ($page['meetings'] as $slot)
                                <td></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($report['show_signature'])
                <table class="signature-table">
                    <tr>
                        <td style="width: 62%;"></td>
                        <td style="width: 38%;">
                            <div>{{ $report['print_date_label'] }}</div>
                            <div>{{ __('academic_reports.attendance.signature_title') }}</div>
                            <div style="height: 46px;"></div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $page['primary_lecturer_name'] }}</div>
                            <div>{{ __('academic_reports.krs.nip_prefix', ['nip' => $page['primary_lecturer_nip']]) }}</div>
                        </td>
                    </tr>
                </table>
            @endif

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['fallback_heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.attendance.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
