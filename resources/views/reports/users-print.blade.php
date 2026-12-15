<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report['document_title'] }}</title>
    <!-- Print-ready standalone HTML stylesheet -->
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #111827;
            margin: 0;
            padding: 20px;
            background: #f9fafb;
        }
        .sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            border: 1px solid #e5e7eb;
        }
        .toolbar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 16px;
        }
        .print-btn {
            background: #d97706;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .letterhead {
            border-bottom: 2.5px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead-logo {
            max-width: 64px;
            max-height: 64px;
        }
        .letterhead-text {
            text-align: center;
        }
        .foundation {
            font-size: 9pt;
            text-transform: uppercase;
            color: #4b5563;
            margin: 0;
        }
        .institution {
            font-size: 15pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .meta {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 2px 0;
        }
        .heading {
            text-align: center;
            margin-bottom: 14px;
        }
        .heading h1 {
            font-size: 13pt;
            margin: 0;
            text-transform: uppercase;
        }
        .heading p {
            font-size: 9pt;
            color: #4b5563;
            margin: 4px 0 0 0;
        }
        .filters {
            font-size: 9pt;
            margin-bottom: 12px;
            color: #374151;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        table.report-table th {
            background: #f3f4f6;
            border: 1px solid #9ca3af;
            padding: 6px 8px;
            text-align: left;
            font-weight: 700;
        }
        table.report-table td {
            border: 1px solid #d1d5db;
            padding: 5px 8px;
            vertical-align: top;
        }
        .badge-active {
            color: #166534;
            font-weight: 700;
        }
        .badge-inactive {
            color: #991b1b;
            font-weight: 700;
        }
        .footer {
            margin-top: 14px;
            font-size: 8pt;
            color: #6b7280;
            text-align: right;
            border-top: 1px dashed #d1d5db;
            padding-top: 6px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .sheet {
                border: none;
                padding: 0;
                max-width: 100%;
            }
            .toolbar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="toolbar">
            <button type="button" class="print-btn" onclick="window.print()">
                {{ __('gate.user_report.actions.print') }}
            </button>
        </div>

        @if ($report['use_letterhead'])
            <div class="letterhead">
                <table class="letterhead-table">
                    <tr>
                        @if ($report['campus']['logo_data_uri'])
                            <td style="width: 72px;">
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
            <strong>{{ __('gate.user_report.filters.role') }}:</strong> {{ $report['filters']['role'] }}
            &nbsp;|&nbsp;
            <strong>{{ __('gate.user_report.filters.work_unit') }}:</strong> {{ $report['filters']['work_unit'] }}
            &nbsp;|&nbsp;
            <strong>{{ __('gate.user_report.filters.status') }}:</strong> {{ $report['filters']['status'] }}
            &nbsp;|&nbsp;
            <strong>{{ __('gate.user_report.labels.total_users') }}:</strong> {{ $report['total_count'] }}
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 36px;">{{ __('gate.user_report.columns.number') }}</th>
                    <th>{{ __('gate.users.fields.username_short') }}</th>
                    <th>{{ __('gate.users.fields.display_name') }}</th>
                    <th>{{ __('gate.users.fields.email') }}</th>
                    <th>{{ __('gate.users.fields.phone') }}</th>
                    <th>{{ __('gate.users.fields.status') }}</th>
                    <th>{{ __('gate.users.fields.role_user') }}</th>
                    <th>{{ __('gate.work_units.label') }}</th>
                    <th>{{ __('gate.users.fields.last_login_at') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td>{{ $row['number'] }}</td>
                        <td>{{ $row['username'] }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['email'] }}</td>
                        <td>{{ $row['phone'] }}</td>
                        <td>
                            <span class="{{ $row['is_active'] ? 'badge-active' : 'badge-inactive' }}">
                                {{ $row['status_label'] }}
                            </span>
                        </td>
                        <td>{{ $row['roles_label'] }}</td>
                        <td>{{ $row['work_units_label'] }}</td>
                        <td>{{ $row['last_login_at'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 14px;">
                            {{ __('gate.user_report.labels.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer">
            {{ __('gate.user_report.labels.printed_at') }}: {{ $report['campus']['printed_date'] }}
            | {{ $report['campus']['institution_name'] }} ({{ $report['campus']['institution_code'] }})
        </div>
    </div>
</body>
</html>
