<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $document_title }}</title>
    <!-- Formal A4 batch printable Silabus MK (SEVIMA rep-silabus), logic-free Blade template -->
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 18px;
            background: #F4F4F5;
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 8px;
            padding: 10px 14px;
        }

        .toolbar-title {
            font-size: 14px;
            font-weight: 700;
            color: #18181B;
            margin: 0;
        }

        .print-btn {
            background: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .print-btn:hover {
            background: #0369A1;
        }

        .sheet {
            max-width: 210mm;
            margin: 0 auto 18px auto;
            background: #FFFFFF;
            padding: 16px 18px;
            border: 1px solid #D4D4D8;
        }

        .sheet:last-of-type {
            margin-bottom: 0;
        }

        .empty-sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 40px 24px;
            border: 1px solid #D4D4D8;
            text-align: center;
            color: #52525B;
            font-size: 13px;
        }

        table.rps-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 12px;
        }

        table.rps-table th,
        table.rps-table td {
            border: 1px solid #18181B;
            padding: 6px 8px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .header-band {
            background: #E6F2F8;
        }

        .sub-band {
            background: #F4F9FC;
            font-weight: 700;
        }

        .center {
            text-align: center;
        }

        .bold {
            font-weight: 700;
        }

        .muted {
            color: #52525B;
            font-style: italic;
        }

        .logo-cell {
            width: 14%;
            text-align: center;
            vertical-align: middle !important;
        }

        .logo-img {
            max-width: 64px;
            max-height: 64px;
            object-fit: contain;
        }

        .institution-title {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.01em;
            margin: 0;
        }

        .faculty-title {
            font-size: 12px;
            font-weight: 700;
            margin: 2px 0 0 0;
        }

        .prodi-title {
            font-size: 11px;
            font-weight: 600;
            margin: 2px 0 0 0;
        }

        .doc-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .signature-box {
            height: 54px;
        }

        .rich-content p {
            margin: 0 0 5px 0;
        }

        .rich-content p:last-child {
            margin-bottom: 0;
        }

        .rich-content ul,
        .rich-content ol {
            margin: 0;
            padding-left: 18px;
        }

        .code-col {
            width: 16%;
            font-weight: 700;
        }

        .section-label {
            width: 22%;
            font-weight: 700;
        }

        .sub-label {
            width: 18%;
            font-weight: 600;
        }

        .item-list {
            margin: 0;
            padding-left: 16px;
        }

        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                border: none;
                padding: 0;
                margin: 0;
                max-width: none;
            }

            .sheet-break {
                break-after: page;
                page-break-after: always;
            }

            .empty-sheet {
                border: none;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <h1 class="toolbar-title">{{ $toolbar_title }}</h1>
        <button type="button" class="print-btn" onclick="window.print()">
            {{ $print_button }}
        </button>
    </div>

    @forelse ($sheets as $sheet)
        @include('reports.academic.partials._rps-sheet', [
            'report' => $sheet['report'],
            'hasPageBreak' => $sheet['has_page_break'],
        ])
    @empty
        <div class="empty-sheet">
            {{ $empty_notice }}
        </div>
    @endforelse
</body>
</html>
