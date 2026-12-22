@extends('academic.reports._layout')

@section('content')
    <!-- Printable Pelaksanaan Perkuliahan (Jurnal Kuliah) report; logic-free Blade template -->
    @forelse ($report['classes'] as $class)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['title'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.academic_period') }}</td>
                    <td style="width: 36%;">: {{ $class['period'] }}</td>
                    <td style="width: 14%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.name') }}</td>
                    <td style="width: 36%;">: {{ $class['class_name'] }} ({{ $class['credits'] }} SKS)</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.study_program') }}</td>
                    <td>: {{ $class['study_program'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.lecturer') }}</td>
                    <td>: {{ $class['lecturers'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.fields.course') }}</td>
                    <td>: {{ $class['course'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.columns.weekly_schedules') }}</td>
                    <td>: {{ $class['schedule'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 8%;">{{ __('academic.reports.class_journal.columns.meeting') }}</th>
                        <th style="width: 11%;">{{ __('academic.reports.class_journal.columns.date') }}</th>
                        @if ($report['show_time'])
                            <th style="width: 12%;">{{ __('academic.reports.class_journal.columns.time') }}</th>
                        @endif
                        <th style="width: 11%;">{{ __('academic.reports.class_journal.columns.room') }}</th>
                        <th style="width: 11%;">{{ __('academic.reports.class_journal.columns.meeting_type') }}</th>
                        <th>{{ __('academic.reports.class_journal.columns.topic') }}</th>
                        <th style="width: 10%;">{{ __('academic.reports.class_journal.columns.status') }}</th>
                        <th style="width: 10%;">{{ __('academic.reports.class_journal.columns.signature') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($class['sessions'] as $session)
                        <tr>
                            <td class="text-center">{{ $session['session_number'] }}</td>
                            <td class="text-center">{{ $session['date'] }}</td>
                            @if ($report['show_time'])
                                <td class="text-center">{{ $session['time'] }}</td>
                            @endif
                            <td class="text-center">{{ $session['room'] }}</td>
                            <td class="text-center">{{ $session['meeting_type'] }}</td>
                            <td style="min-height: 20px;">{{ $session['topic'] }}</td>
                            <td class="text-center">{{ $session['status'] }}</td>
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
                                <div>{{ __('academic.reports.class_journal.signature_label') }}</div>
                                <div style="height: 50px; display: flex; align-items: center; justify-content: center;">
                                    @if (! empty($sig['signature_src']))
                                        <img src="{{ $sig['signature_src'] }}" alt="TTD" class="signature-img">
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
                {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <h1 class="report-title">{{ $report['title'] }}</h1>
            <div class="notice-box">{{ __('academic.reports.common.empty_classes') }}</div>
        </div>
    @endforelse
@endsection
