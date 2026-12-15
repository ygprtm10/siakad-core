<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['document_title'] }}</title>
    <!-- A4 landscape DomPDF stylesheet -->
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm 12mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .letterhead {
            border-bottom: 2px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead-logo {
            max-width: 56px;
            max-height: 56px;
        }
        .letterhead-text {
            text-align: center;
        }
        .foundation {
            font-size: 8pt;
            text-transform: uppercase;
            color: #4b5563;
            margin: 0;
        }
        .institution {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .meta {
            font-size: 7.5pt;
            color: #4b5563;
            margin: 1px 0;
        }
        .heading {
            text-align: center;
            margin-bottom: 10px;
        }
        .heading h1 {
            font-size: 11.5pt;
            margin: 0;
            text-transform: uppercase;
        }
        .heading p {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .filters {
            font-size: 8pt;
            margin-bottom: 8px;
            color: #374151;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        table.report-table th {
            background-color: #f3f4f6;
            border: 1px solid #9ca3af;
            padding: 5px 5px;
            text-align: left;
            font-weight: bold;
        }
        table.report-table td {
            border: 1px solid #d1d5db;
            padding: 4px 5px;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .footer {
            margin-top: 12px;
            font-size: 7.5pt;
            color: #6b7280;
            text-align: right;
            border-top: 1px dashed #d1d5db;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    @if ($report['use_letterhead'])
        <div class="letterhead">
            <table class="letterhead-table">
                <tr>
                    @if ($report['campus']['logo_data_uri'])
                        <td style="width: 64px;">
                            <img src="{{ $report['campus']['logo_data_uri'] }}" alt="{{ $report['campus']['institution_name'] }}" class="letterhead-logo">
                        </td>
                    @endif
                    <td class="letterhead-text">
                        @if ($report['campus']['foundation_name'])
                            <p class="foundation">{{ $report['campus']['foundation_name'] }}</p>
                        @endif
                        <p class="institution">{{ $report['campus']['letterhead_title'] }}</p>
                        @if ($report['campus']['letterhead_subtitle'])
                            <p class="meta">{{ $report['campus']['letterhead_subtitle'] }}</p>
                        @endif
                        @if ($report['campus']['address'])
                            <p class="meta">{{ $report['campus']['address'] }}</p>
                        @endif
                        @if ($report['campus']['contact_line'])
                            <p class="meta">{{ $report['campus']['contact_line'] }}</p>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <div class="heading">
        <h1>{{ $report['document_title'] }}</h1>
        <p>{{ $report['document_subtitle'] }}</p>
    </div>

    <div class="filters">
        <strong>{{ __('gate.login_log_report.filters.role') }}:</strong> {{ $report['filters']['role'] }}
        | <strong>{{ __('gate.login_log_report.filters.date_range') }}:</strong> {{ $report['filters']['date_range'] }}
        | <strong>{{ __('gate.login_log_report.labels.total_records') }}:</strong> {{ $report['total_count'] }}
    </div>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 28px;">{{ __('gate.login_log_report.columns.number') }}</th>
                <th>{{ __('gate.login_logs.columns.logged_at') }}</th>
                <th>{{ __('gate.login_logs.columns.username') }}</th>
                <th>{{ __('gate.login_logs.columns.user_name') }}</th>
                <th>{{ __('gate.login_logs.columns.activity') }}</th>
                <th class="text-right">{{ __('gate.login_logs.columns.activity_sequence') }}</th>
                <th>{{ __('gate.login_logs.columns.ip_address') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row['number'] }}</td>
                    <td>{{ $row['logged_at'] }}</td>
                    <td>{{ $row['username'] }}</td>
                    <td>{{ $row['user_name'] }}</td>
                    <td>{{ $row['activity'] }}</td>
                    <td class="text-right">{{ $row['activity_sequence'] }}</td>
                    <td>{{ $row['ip_address'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 10px;">
                        {{ __('gate.login_log_report.labels.empty') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ __('gate.user_report.labels.printed_at') }}: {{ $report['campus']['printed_date'] }}
        | {{ $report['campus']['institution_name'] }} ({{ $report['campus']['institution_code'] }})
    </div>
</body>
</html>
