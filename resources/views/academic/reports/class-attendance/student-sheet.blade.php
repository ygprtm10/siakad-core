@extends('academic.reports._layout')

@section('content')
    <!-- Printable ISI PRESENSI MAHASISWA (rep-isiabsensi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.period') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.study_program') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['study_program'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.course') }}</td>
                <td>: {{ $report['meta']['course'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.class_name') }}</td>
                <td>: {{ $report['meta']['class_name'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.lecturers') }}</td>
                <td>: {{ $report['meta']['lecturers'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.class_attendance.reports.meta.schedule') }}</td>
                <td>: {{ $report['meta']['schedule'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">{{ __('academic.class_data.class_attendance.reports.columns.no') }}</th>
                    <th rowspan="2" style="width: 12%;">{{ __('academic.class_data.class_attendance.reports.columns.nim') }}</th>
                    <th rowspan="2" class="text-left" style="width: 22%;">{{ __('academic.class_data.class_attendance.reports.columns.name_upper') }}</th>
                    <th colspan="{{ max(1, count($report['session_columns'])) }}">{{ __('academic.class_data.class_attendance.reports.columns.face_to_face') }}</th>
                </tr>
                <tr>
                    @forelse ($report['session_columns'] as $col)
                        <th style="font-size: 8.5px; white-space: nowrap;">
                            <div>{{ $col['session_number'] }}</div>
                            <div style="font-weight: 400;">{{ $col['date_label'] }}</div>
                        </th>
                    @empty
                        <th>-</th>
                    @endforelse
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="{{ 3 + max(1, count($report['session_columns'])) }}" style="font-weight: 700; background: #F4F4F5;">
                        {{ __('academic.class_data.class_attendance.reports.regular_participants') }}
                    </td>
                </tr>

                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        @forelse ($row['cells'] as $code)
                            <td class="text-center" style="font-weight: 600;">{{ $code }}</td>
                        @empty
                            <td class="text-center"></td>
                        @endforelse
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 3 + max(1, count($report['session_columns'])) }}" class="text-center">
                            {{ __('academic.class_data.class_attendance.empty.students') }}
                        </td>
                    </tr>
                @endforelse

                <!-- Bottom Signature Rows -->
                <tr>
                    <td colspan="3" style="font-weight: 700; height: 28px;">
                        {{ __('academic.class_data.class_attendance.reports.sign_class_leader') }}
                    </td>
                    @forelse ($report['session_columns'] as $col)
                        <td></td>
                    @empty
                        <td></td>
                    @endforelse
                </tr>
                <tr>
                    <td colspan="3" style="font-weight: 700; height: 28px;">
                        {{ __('academic.class_data.class_attendance.reports.sign_lecturer') }}
                    </td>
                    @forelse ($report['session_columns'] as $col)
                        <td></td>
                    @empty
                        <td></td>
                    @endforelse
                </tr>
            </tbody>
        </table>

        <div style="font-size: 9px; margin-top: 6px;">
            <strong>{{ __('academic.class_data.class_attendance.reports.legend.title') }}:</strong>
            {{ __('academic.class_data.class_attendance.reports.legend.full') }}
        </div>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
