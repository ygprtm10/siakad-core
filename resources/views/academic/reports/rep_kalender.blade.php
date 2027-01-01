@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .empty-warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 12px;
            border-radius: 3px;
        }

        .report-subtitle {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: -6px 0 12px 0;
        }

        .activity-color-swatch {
            display: inline-block;
            width: 9px;
            height: 9px;
            border: 1px solid #71717A;
            border-radius: 2px;
            margin-right: 5px;
            vertical-align: middle;
        }

        .kalender-sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .kalender-sign-table td {
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait LAPORAN KALENDER AKADEMIK (rep-kalender, 7 cols); logic-free Blade template -->
    <div class="sheet">
        @if (empty($report['rows']))
            <div class="empty-warning-banner">
                {{ __('academic_reports.academic_calendar.empty_banner') }}
            </div>
        @endif

        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>
        <div class="report-subtitle">{{ $report['period_subheading'] }}</div>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.academic_calendar.columns.no') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.academic_calendar.columns.code') }}</th>
                    <th class="text-left" style="width: 26%;">{{ __('academic_reports.academic_calendar.columns.activity') }}</th>
                    <th style="width: 15%;">{{ __('academic_reports.academic_calendar.columns.start_date') }}</th>
                    <th style="width: 15%;">{{ __('academic_reports.academic_calendar.columns.end_date') }}</th>
                    <th class="text-left" style="width: 19%;">{{ __('academic_reports.academic_calendar.columns.notes') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.academic_calendar.columns.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['activity_code'] }}</td>
                        <td class="text-left">
                            <span class="activity-color-swatch" style="background: {{ $row['activity_color'] }};"></span>
                            {{ $row['activity_name'] }}
                        </td>
                        <td class="text-center">{{ $row['start_date_label'] }}</td>
                        <td class="text-center">{{ $row['end_date_label'] }}</td>
                        <td class="text-left">{{ $row['notes'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.academic_calendar.empty_row') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="kalender-sign-table">
            <tr>
                <td style="width: 62%;"></td>
                <td style="width: 38%; text-align: right;">
                    <div>{{ $report['city_date_label'] }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
