@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 {{ $report['orientation'] ?? 'landscape' }};
            margin: 8mm;
        }

        .report-title-stack {
            text-align: center;
            margin: 4px 0 10px 0;
        }

        .report-title-stack h1 {
            font-size: 12.5px;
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

        .journal-table th,
        .journal-table td {
            font-size: 8.5px;
            padding: 4px 5px;
            vertical-align: top;
        }

        .journal-table thead th {
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Jurnal Perkuliahan / Pelaksanaan Perkuliahan (rep-perkuliahan); logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="report-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <p>{{ $class['study_program_upper'] }} {{ $class['period_upper'] }}</p>
            </div>

            <table class="meta-table" style="width: 68%;">
                <tr>
                    <td style="width: 24%; font-weight: 700;">{{ __('academic_reports.lecture_execution.meta.course') }}</td>
                    <td>: {{ $class['course_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecture_execution.meta.lecturer') }}</td>
                    <td>: {{ $class['lecturer_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecture_execution.meta.credits') }}</td>
                    <td>: {{ $class['credits_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecture_execution.meta.class_name') }}</td>
                    <td>: {{ $class['class_name'] }}</td>
                </tr>
            </table>

            <table class="report-table journal-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('academic_reports.lecture_execution.columns.meeting_number') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.lecture_execution.columns.day_date') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.lecture_execution.columns.start_time') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.lecture_execution.columns.end_time') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.lecture_execution.columns.room') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.lecture_execution.columns.status') }}</th>
                        <th class="text-left" style="width: 15%;">{{ __('academic_reports.lecture_execution.columns.planned_topic') }}</th>
                        <th class="text-left" style="width: 15%;">{{ __('academic_reports.lecture_execution.columns.realized_topic') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.lecture_execution.columns.attendance') }}</th>
                        <th class="text-left" style="width: 11%;">{{ __('academic_reports.lecture_execution.columns.lecturer') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.lecture_execution.columns.signature') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($class['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['meeting_number'] }}</td>
                            <td class="text-left">{{ $row['day_date_label'] }}</td>
                            <td class="text-center">{{ $row['start_time'] }}</td>
                            <td class="text-center">{{ $row['end_time'] }}</td>
                            <td class="text-center">{{ $row['room_name'] }}</td>
                            <td class="text-center">{{ $row['status_label'] }}</td>
                            <td class="text-left" style="min-height: 22px;">{{ $row['planned_topic'] }}</td>
                            <td class="text-left" style="min-height: 22px;">{{ $row['realized_topic'] }}</td>
                            <td class="text-center">{{ $row['attendance_label'] }}</td>
                            <td class="text-left">{{ $row['lecturer_name'] }}</td>
                            <td></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($report['use_signature'] && count($class['signatures']) > 0)
                <table class="signature-table">
                    <tr>
                        @foreach ($class['signatures'] as $sig)
                            <td>
                                <div>{{ __('academic_reports.lecture_execution.signature_label') }}</div>
                                <div style="height: 50px; display: flex; align-items: center; justify-content: center;">
                                    @if (! empty($sig['signature_data_uri']))
                                        <img src="{{ $sig['signature_data_uri'] }}" alt="TTD" class="signature-img">
                                    @endif
                                </div>
                                <div style="font-weight: 700; text-decoration: underline;">{{ $sig['name'] }}</div>
                                <div>NIP/NIDN: {{ $sig['nip'] }}</div>
                            </td>
                        @endforeach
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
            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <div class="notice-box text-center">{{ __('academic_reports.lecture_execution.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
