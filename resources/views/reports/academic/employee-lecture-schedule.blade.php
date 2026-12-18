<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report['document_title'] }}</title>
    <!-- Crisp multi-page A4 print layout for Employee Lecture Schedule (rep-jadwalajar) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.38;
            color: #09090B;
            background-color: #F4F4F5;
        }

        body {
            padding: 20px 16px 32px 16px;
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            padding: 10px 16px;
            background-color: #FFFFFF;
            border: 1px solid #D4D4D8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .toolbar-title {
            font-size: 13px;
            font-weight: 600;
            color: #09090B;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn {
            display: inline-block;
            padding: 7px 14px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            border: 1px solid #18181B;
            cursor: pointer;
            background-color: #FFFFFF;
            color: #09090B;
        }

        .btn-primary {
            background-color: #18181B;
            color: #FFFFFF;
        }

        .btn-muted {
            border-color: #D4D4D8;
            color: #52525B;
        }

        .sheet {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 14mm 14mm;
            background-color: #FFFFFF;
            border: 1px solid #D4D4D8;
            min-height: 297mm;
        }

        /* Formal institutional letterhead with double hairline rule */
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .letterhead-table td {
            vertical-align: middle;
        }

        .letterhead-logo-cell {
            width: 66px;
            padding-right: 12px;
            text-align: left;
        }

        .letterhead-logo {
            width: 58px;
            height: 58px;
            object-fit: contain;
            display: block;
        }

        .letterhead-text {
            text-align: center;
        }

        .letterhead-name {
            margin: 0 0 3px 0;
            font-size: 13pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            color: #09090B;
        }

        .letterhead-meta {
            margin: 0;
            font-size: 8.25pt;
            line-height: 1.35;
            color: #52525B;
        }

        .letterhead-rule-top {
            border: 0;
            border-top: 2px solid #18181B;
            margin: 8px 0 2px 0;
        }

        .letterhead-rule-bottom {
            border: 0;
            border-top: 0.75px solid #18181B;
            margin: 0 0 14px 0;
        }

        .document-heading {
            text-align: center;
            margin: 0 0 14px 0;
        }

        .document-heading h1 {
            margin: 0;
            font-size: 11.5pt;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #09090B;
        }

        /* Lecturer identity metadata grid */
        .identity-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .identity-table td {
            padding: 2.5px 4px;
            vertical-align: top;
            font-size: 8.75pt;
        }

        .identity-label {
            width: 112px;
            color: #52525B;
            font-weight: 600;
        }

        .identity-sep {
            width: 10px;
            text-align: center;
            color: #52525B;
        }

        .identity-value {
            color: #09090B;
            font-weight: 500;
        }

        /* Graceful multi-page A4 session schedule table */
        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .schedule-table thead {
            display: table-header-group;
        }

        .schedule-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .schedule-table th {
            padding: 6px 6px;
            border: 1px solid #18181B;
            background-color: #F4F4F5;
            color: #09090B;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .schedule-table td {
            padding: 5.5px 6px;
            border: 1px solid #D4D4D8;
            color: #09090B;
            vertical-align: top;
        }

        .text-center {
            text-align: center;
        }

        .nowrap {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .empty-row {
            text-align: center;
            color: #52525B;
            padding: 14px 8px !important;
            font-style: italic;
        }

        @media print {
            body {
                background-color: #FFFFFF;
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                border: none;
                padding: 0;
                min-height: auto;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Screen-only toolbar -->
    <div class="toolbar">
        <span class="toolbar-title">{{ $report['labels']['toolbar_title'] }}</span>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                {{ $report['labels']['print'] }}
            </button>
            <a href="{{ $report['urls']['back'] }}" class="btn btn-muted">
                {{ $report['labels']['back'] }}
            </a>
        </div>
    </div>

    <div class="sheet">
        <!-- Dynamic institutional letterhead -->
        <table class="letterhead-table">
            <tbody>
                <tr>
                    @if (! empty($report['letterhead']['logo_src']))
                        <td class="letterhead-logo-cell">
                            <img
                                src="{{ $report['letterhead']['logo_src'] }}"
                                alt="{{ $report['letterhead']['institution_name'] }}"
                                class="letterhead-logo"
                            >
                        </td>
                    @endif
                    <td class="letterhead-text">
                        <div class="letterhead-name">{{ $report['letterhead']['institution_name'] }}</div>
                        @if (! empty($report['letterhead']['address']))
                            <p class="letterhead-meta">{{ $report['letterhead']['address'] }}</p>
                        @endif
                        @if (! empty($report['letterhead']['contact_line']))
                            <p class="letterhead-meta">{{ $report['letterhead']['contact_line'] }}</p>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
        <hr class="letterhead-rule-top">
        <hr class="letterhead-rule-bottom">

        <!-- Centered uppercase schedule title -->
        <div class="document-heading">
            <h1>{{ $report['heading'] }}</h1>
        </div>

        <!-- Lecturer identity metadata -->
        <table class="identity-table">
            <tbody>
                <tr>
                    <td class="identity-label">{{ $report['labels']['nip'] }}</td>
                    <td class="identity-sep">:</td>
                    <td class="identity-value">{{ $report['identity']['nip'] }}</td>
                    <td class="identity-label">{{ $report['labels']['nidn'] }}</td>
                    <td class="identity-sep">:</td>
                    <td class="identity-value">{{ $report['identity']['nidn'] }}</td>
                </tr>
                <tr>
                    <td class="identity-label">{{ $report['labels']['lecturer_name'] }}</td>
                    <td class="identity-sep">:</td>
                    <td class="identity-value" colspan="4">{{ $report['identity']['lecturer_name'] }}</td>
                </tr>
                @if (! empty($report['filtered_date_label']))
                    <tr>
                        <td class="identity-label">{{ $report['labels']['filtered_date'] }}</td>
                        <td class="identity-sep">:</td>
                        <td class="identity-value" colspan="4">{{ $report['filtered_date_label'] }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Lecture sessions table -->
        <table class="schedule-table">
            <thead>
                <tr>
                    <th style="width: 30px;">{{ $report['labels']['no'] }}</th>
                    <th style="width: 78px;">{{ $report['labels']['date'] }}</th>
                    <th style="width: 58px;">{{ $report['labels']['day'] }}</th>
                    <th style="width: 62px;">{{ $report['labels']['start_time'] }}</th>
                    <th style="width: 66px;">{{ $report['labels']['end_time'] }}</th>
                    <th>{{ $report['labels']['lecture'] }}</th>
                    <th style="width: 112px;">{{ $report['labels']['room'] }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center nowrap">{{ $row['no'] }}</td>
                        <td class="text-center nowrap">{{ $row['date'] }}</td>
                        <td class="text-center">{{ $row['day'] }}</td>
                        <td class="text-center nowrap">{{ $row['start_time'] }}</td>
                        <td class="text-center nowrap">{{ $row['end_time'] }}</td>
                        <td>{{ $row['course_class'] }}</td>
                        <td>{{ $row['room'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-row">{{ $report['labels']['empty'] }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
