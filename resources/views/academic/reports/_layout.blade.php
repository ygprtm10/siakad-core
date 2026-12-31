<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <!-- Shared printable A4 layout for SIM Akademik Laporan class and grade reports; logic-free Blade template -->
    <style>
        @page {
            size: A4 {{ $report['orientation'] ?? 'landscape' }};
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: {{ ($isPdf ?? false) ? '0' : '16px' }};
            background: {{ ($isPdf ?? false) ? '#FFFFFF' : '#F4F4F5' }};
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 10.5px;
            line-height: 1.4;
        }

        .toolbar {
            max-width: {{ ($report['orientation'] ?? 'landscape') === 'portrait' ? '210mm' : '285mm' }};
            margin: 0 auto 12px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            padding: 10px 14px;
        }

        .toolbar-title {
            font-size: 13px;
            font-weight: 700;
            color: #18181B;
            margin: 0;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn {
            display: inline-block;
            background: #FFFFFF;
            color: #18181B;
            border: 1px solid #18181B;
            border-radius: 5px;
            padding: 6px 12px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .print-btn {
            background: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
        }

        .sheet {
            max-width: {{ ($report['orientation'] ?? 'landscape') === 'portrait' ? '210mm' : '285mm' }};
            margin: 0 auto 14px auto;
            background: #FFFFFF;
            padding: {{ ($isPdf ?? false) ? '0' : '16px 18px' }};
            border: {{ ($isPdf ?? false) ? 'none' : '1px solid #D4D4D8' }};
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #18181B;
            margin-bottom: 10px;
        }

        .kop-table td {
            padding-bottom: 8px;
            vertical-align: middle;
        }

        .kop-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        .kop-title {
            font-size: 13.5px;
            font-weight: 700;
            margin: 0 0 2px 0;
            text-align: center;
        }

        .kop-sub {
            font-size: 9.5px;
            color: #3F3F46;
            margin: 1px 0;
            text-align: center;
        }

        .report-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 4px 0 10px 0;
            letter-spacing: 0.02em;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .meta-table td {
            padding: 2px 4px;
            font-size: 10px;
            vertical-align: top;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #18181B;
            padding: 4px 6px;
            font-size: 9.5px;
            vertical-align: middle;
        }

        .report-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .notice-box {
            border: 1px solid #18181B;
            background: #E6F2F8;
            padding: 6px 8px;
            font-size: 9.5px;
            margin-bottom: 10px;
        }

        .footer-meta {
            margin-top: 8px;
            font-size: 8.5px;
            color: #52525B;
            text-align: right;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .signature-table td {
            vertical-align: top;
            text-align: center;
            font-size: 10px;
        }

        .signature-img {
            max-height: 46px;
            max-width: 120px;
            object-fit: contain;
        }

        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                border: none;
                padding: 0;
                max-width: none;
                margin: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @if (! ($isPdf ?? false))
        <div class="toolbar">
            <p class="toolbar-title">{{ $report['title'] }}</p>
            <div class="toolbar-actions">
                @if (! empty($report['back_url']))
                    <a href="{{ $report['back_url'] }}" class="back-btn">
                        {{ $report['back_label'] ?? __('academic_reports.common.actions.back') }}
                    </a>
                @endif
                @if (! empty($report['pdf_url']))
                    <a class="print-btn" href="{{ $report['pdf_url'] }}" target="_blank" rel="noopener">PDF</a>
                @endif
                <button type="button" class="print-btn" onclick="window.print()">
                    {{ __('academic.reports.common.actions.print') }}
                </button>
            </div>
        </div>
    @endif

    @yield('content')
</body>
</html>
