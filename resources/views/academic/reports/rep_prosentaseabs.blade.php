@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 {{ $report['orientation'] ?? 'portrait' }};
            margin: 10mm;
        }

        .report-title-stack {
            text-align: center;
            margin: 4px 0 10px 0;
        }

        .report-title-stack h1 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .report-title-stack p {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
        }

        .pct-table th,
        .pct-table td {
            border: 1px solid #18181B;
            padding: 3px 4px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .pct-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .divider-row td {
            background: #F4F4F5;
            font-weight: 700;
            text-align: left;
            padding: 4px 6px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable Presentase Kehadiran Mahasiswa (rep-prosentaseabs); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @if ($class['show_kop'])
                @include('academic.reports._kop')
            @endif

            <div class="report-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <p>{{ $class['study_program_upper'] }}</p>
                <p>{{ $class['period_upper'] }}</p>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 15%; font-weight: 700;">{{ __('academic_reports.attendance_percentage.meta.course') }}</td>
                    <td style="width: 45%;">: {{ $class['course_name'] }}</td>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.attendance_percentage.meta.class_name') }}</td>
                    <td style="width: 26%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_percentage.meta.lecturer') }}</td>
                    <td colspan="3">: {{ $class['lecturer_name'] }}</td>
                </tr>
            </table>

            <table class="report-table pct-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 3.5%;">{{ __('academic_reports.attendance_percentage.columns.no') }}</th>
                        <th rowspan="2" style="width: 10%;">{{ __('academic_reports.attendance_percentage.columns.nim') }}</th>
                        <th rowspan="2" class="text-left">{{ __('academic_reports.attendance_percentage.columns.name') }}</th>
                        <th rowspan="2" style="width: 9%;">{{ __('academic_reports.attendance_percentage.columns.class_group') }}</th>
                        <th rowspan="2" style="width: 6.5%;">{{ __('academic_reports.attendance_percentage.columns.meetings') }}</th>
                        <th colspan="4">{{ __('academic_reports.attendance_percentage.columns.valid') }}</th>
                        <th colspan="4">{{ __('academic_reports.attendance_percentage.columns.invalid') }}</th>
                        <th rowspan="2" style="width: 7.5%;">{{ __('academic_reports.attendance_percentage.columns.percentage') }}</th>
                        @if ($report['show_contact'])
                            <th rowspan="2" class="text-left" style="width: 14%;">{{ __('academic_reports.attendance_percentage.columns.email') }}</th>
                            <th rowspan="2" style="width: 10%;">{{ __('academic_reports.attendance_percentage.columns.phone') }}</th>
                        @endif
                    </tr>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.alfa') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.hadir') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.ijin') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.sakit') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.alfa') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.hadir') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.ijin') }}</th>
                        <th style="width: 4%;">{{ __('academic_reports.attendance_percentage.columns.sakit') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="divider-row">
                        <td colspan="{{ $report['col_count'] }}">{{ __('academic_reports.attendance_percentage.regular_participants') }}</td>
                    </tr>

                    @forelse ($class['students'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['class_group'] }}</td>
                            <td class="text-center">{{ $row['meeting_total'] }}</td>
                            <td class="text-center">{{ $row['valid_a'] }}</td>
                            <td class="text-center">{{ $row['valid_h'] }}</td>
                            <td class="text-center">{{ $row['valid_i'] }}</td>
                            <td class="text-center">{{ $row['valid_s'] }}</td>
                            <td class="text-center">{{ $row['invalid_a'] }}</td>
                            <td class="text-center">{{ $row['invalid_h'] }}</td>
                            <td class="text-center">{{ $row['invalid_i'] }}</td>
                            <td class="text-center">{{ $row['invalid_s'] }}</td>
                            <td class="text-right" style="font-weight: 700;">{{ $row['percentage'] }}</td>
                            @if ($report['show_contact'])
                                <td class="text-left">{{ $row['email'] }}</td>
                                <td class="text-center">{{ $row['phone'] }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $report['col_count'] }}" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.attendance_percentage.empty_students') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <table class="signature-table">
                <tr>
                    <td style="width: 62%;"></td>
                    <td style="width: 38%;">
                        <div>{{ $class['city_date_label'] }}</div>
                        <div style="font-weight: 600;">{{ $class['head_title'] }}</div>
                        <div style="height: 52px; display: flex; align-items: center; justify-content: center;">
                            @if (! empty($class['signature_data_uri']))
                                <img src="{{ $class['signature_data_uri'] }}" alt="TTD" class="signature-img">
                            @endif
                        </div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $class['head_name'] }}</div>
                        <div>{{ $class['head_id_label'] }} {{ $class['head_id_number'] }}</div>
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
            <div class="notice-box text-center">{{ __('academic_reports.attendance_percentage.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
