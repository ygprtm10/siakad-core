@extends('academic.reports._layout')

@section('content')
    <div class="sheet">
        @include('academic.reports._kop')
        <h1 class="report-title text-center">{{ $report['title'] }}</h1>
        <table class="meta-table">
            @foreach ($report['details'] as $field => $value)
                <tr><th class="text-left">{{ $field }}</th><td>{{ $value }}</td></tr>
            @endforeach
        </table>
        <table class="report-table">
            <thead>
                <tr>
                    @foreach ($report['excel_headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['excel_rows'] as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td>{{ $value }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center">{{ __('academic.curriculum_management.course_report.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <p>{{ __('academic.curriculum_management.course_report.count') }}: {{ count($report['excel_rows']) }}</p>
    </div>
@endsection
