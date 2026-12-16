<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report['document_title'] }}</title>
    <!-- Print-ready standalone HTML layout for student reports -->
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
            max-width: 1160px;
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
        .btn {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #2563eb;
            color: #ffffff;
        }
        .btn-secondary {
            background: #f3f4f6;
            color: #111827;
            border: 1px solid #d1d5db;
        }
        .letterhead {
            margin-bottom: 16px;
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
        .summary-line {
            font-size: 9pt;
            margin-bottom: 10px;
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
            <a href="{{ $report['csv_url'] }}" class="btn btn-secondary">
                {{ __('academic.students.actions.export_csv') }}
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                {{ __('academic.students.actions.print_now') }}
            </button>
        </div>

        <div class="letterhead">
            {!! $report['report_header_html'] !!}
        </div>

        <div class="heading">
            <h1>{{ $report['document_title'] }}</h1>
            <p>{{ $report['document_subtitle'] }}</p>
        </div>

        <div class="summary-line">
            <strong>{{ __('academic.students.reports.total_students') }}:</strong> {{ $report['total_count'] }}
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    @foreach ($report['columns'] as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($report['columns']) }}" style="text-align: center; padding: 14px;">
                            {{ __('academic.students.reports.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer">
            {{ __('academic.students.reports.printed_at') }}: {{ $report['printed_at'] }}
            | {{ $report['institution_name'] }}
        </div>
    </div>
</body>
</html>
