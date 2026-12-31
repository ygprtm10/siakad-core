@extends('academic.reports._layout')

@section('content')
    <!-- Printable Manual Report template output (rep-laporan-manual); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        @if (! empty($report['template']))
            @if (! empty($report['template']['header_content']))
                <div style="margin-bottom: 10px;">{!! $report['template']['header_content'] !!}</div>
            @endif
            @if (! empty($report['template']['opening_sentence']))
                <div style="margin-bottom: 10px;">{!! $report['template']['opening_sentence'] !!}</div>
            @endif
            @if (! empty($report['template']['closing_sentence']))
                <div style="margin-bottom: 10px;">{!! $report['template']['closing_sentence'] !!}</div>
            @endif
        @else
            <div class="notice-box text-center">{{ __('academic_reports.manual_report.empty_report') }}</div>
        @endif

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
