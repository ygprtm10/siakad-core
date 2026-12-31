@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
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

        .fill-table th,
        .fill-table td {
            border: 1px solid #18181B;
            padding: 3px 4px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .fill-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .date-stack {
            line-height: 1.15;
            font-size: 7.5px;
            white-space: nowrap;
        }

        .divider-row td {
            background: #F4F4F5;
            font-weight: 700;
            text-align: left;
            padding: 4px 6px;
        }

        .att-h {
            background-color: #DCFCE7 !important;
            color: #166534 !important;
            font-weight: 700;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .att-abs {
            background-color: #FEE2E2 !important;
            color: #991B1B !important;
            font-weight: 700;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .att-empty {
            background-color: #FFFFFF;
        }

        .paraf-row td {
            height: 28px;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Isi Absensi Mahasiswa (rep-isiabsensi); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="report-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <p>{{ $class['study_program_upper'] }}</p>
                <p>{{ $class['period_upper'] }}</p>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.attendance_fill.meta.course') }}</td>
                    <td style="width: 46%;">: {{ $class['course_label'] }}</td>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.attendance_fill.meta.class_name') }}</td>
                    <td style="width: 26%;">: {{ $class['class_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.attendance_fill.meta.lecturer') }}</td>
                    <td colspan="3">: {{ $class['lecturer_name'] }}</td>
                </tr>
            </table>

            <table class="report-table fill-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 3.5%;">{{ __('academic_reports.attendance_fill.columns.no') }}</th>
                        <th rowspan="2" style="width: 10.5%;">{{ __('academic_reports.attendance_fill.columns.nim') }}</th>
                        <th rowspan="2" class="text-left" style="width: 20%;">{{ __('academic_reports.attendance_fill.columns.name') }}</th>
                        <th colspan="{{ $class['meeting_colspan'] }}">{{ __('academic_reports.attendance_fill.columns.face_to_face') }}</th>
                    </tr>
                    <tr>
                        @forelse ($class['meetings'] as $meeting)
                            <th class="date-stack">
                                <div>{{ $meeting['day'] }}</div>
                                @if ($meeting['month_short'] !== '')
                                    <div style="font-weight: 500;">{{ $meeting['month_short'] }}</div>
                                @endif
                                @if ($meeting['year'] !== '')
                                    <div style="font-weight: 400;">{{ $meeting['year'] }}</div>
                                @endif
                            </th>
                        @empty
                            <th>-</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                    <tr class="divider-row">
                        <td colspan="{{ $class['total_colspan'] }}">{{ __('academic_reports.attendance_fill.regular_participants') }}</td>
                    </tr>

                    @forelse ($class['students'] as $student)
                        <tr>
                            <td class="text-center">{{ $student['no'] }}</td>
                            <td class="text-center">{{ $student['nim'] }}</td>
                            <td class="text-left">{{ $student['name'] }}</td>
                            @foreach ($student['cells'] as $cell)
                                <td class="text-center {{ $cell['css_class'] }}">{{ $cell['code'] }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $class['total_colspan'] }}" class="text-center" style="padding: 10px;">
                                {{ __('academic_reports.attendance_fill.empty_students') }}
                            </td>
                        </tr>
                    @endforelse

                    <tr class="paraf-row">
                        <td colspan="3" class="text-left">{{ __('academic_reports.attendance_fill.sign_class_leader') }}</td>
                        @foreach ($class['meetings'] as $meeting)
                            <td></td>
                        @endforeach
                    </tr>
                    <tr class="paraf-row">
                        <td colspan="3" class="text-left">{{ __('academic_reports.attendance_fill.sign_lecturer') }}</td>
                        @foreach ($class['meetings'] as $meeting)
                            <td></td>
                        @endforeach
                    </tr>
                </tbody>
            </table>

            <div style="font-size: 8.5px; color: #3F3F46; margin-top: 4px;">
                {{ __('academic_reports.attendance_fill.legend') }}
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.attendance_fill.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
