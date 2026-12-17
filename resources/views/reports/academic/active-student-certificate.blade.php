<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $certificate['document_title'] }}</title>
    <!-- Print-ready standalone HTML layout for Active Student Certificate (rep_surataktif) -->
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 20mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5pt;
            line-height: 1.5;
            color: #111827;
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 14px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 18px;
            font-family: Helvetica, Arial, sans-serif;
        }
        .toolbar-title {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
        }
        .btn-print {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            background: #2563eb;
            color: #ffffff;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px 42px;
            border: 1px solid #e5e7eb;
            box-sizing: border-box;
        }
        .letterhead {
            margin-bottom: 18px;
        }
        .cert-title {
            text-align: center;
            margin-bottom: 20px;
        }
        .cert-title h1 {
            font-size: 14pt;
            margin: 0;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }
        .cert-title p {
            margin: 4px 0 0 0;
            font-size: 11pt;
        }
        .cert-header-custom {
            margin-bottom: 18px;
        }
        .rich-content p {
            margin: 6px 0;
        }
        .paragraph {
            margin: 12px 0;
            text-align: justify;
        }
        table.biodata-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 0;
        }
        table.biodata-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        table.biodata-table td.col-no {
            width: 28px;
            text-align: left;
        }
        table.biodata-table td.col-label {
            width: 240px;
        }
        table.biodata-table td.col-sep {
            width: 14px;
            text-align: center;
        }
        table.biodata-table td.col-value {
            font-weight: 500;
        }
        .signature-wrapper {
            margin-top: 34px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-block {
            width: 310px;
            text-align: left;
        }
        .signature-space {
            height: 68px;
        }
        .signature-name {
            font-weight: 700;
            text-decoration: underline;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar {
                display: none;
            }
            .sheet {
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="toolbar-title">{{ $certificate['toolbar_title'] }}</span>
        <button type="button" class="btn-print" onclick="window.print()">
            {{ $certificate['print_button_label'] }}
        </button>
    </div>

    <div class="sheet">
        <div class="letterhead">
            {!! $certificate['report_header_html'] !!}
        </div>

        @if (! empty($certificate['custom_header_html']))
            <div class="cert-header-custom rich-content">
                {!! $certificate['custom_header_html'] !!}
            </div>
        @else
            <div class="cert-title">
                <h1>{{ $certificate['certificate_heading'] }}</h1>
                <p>{{ $certificate['certificate_number_label'] }}: {{ $certificate['certificate_number'] }}</p>
            </div>
        @endif

        @if (! empty($certificate['opening_html']))
            <div class="paragraph rich-content">
                {!! $certificate['opening_html'] !!}
            </div>
        @else
            <p class="paragraph">{{ $certificate['intro_text'] }}</p>
        @endif

        <table class="biodata-table">
            <tbody>
                @foreach ($certificate['student_rows'] as $row)
                    <tr>
                        <td class="col-no">{{ $row['number'] }}</td>
                        <td class="col-label">{{ $row['label'] }}</td>
                        <td class="col-sep">:</td>
                        <td class="col-value">{{ $row['value'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="paragraph">{{ $certificate['parent_section_note'] }}</p>

        <table class="biodata-table">
            <tbody>
                @foreach ($certificate['parent_rows'] as $row)
                    <tr>
                        <td class="col-no">{{ $row['number'] }}</td>
                        <td class="col-label">{{ $row['label'] }}</td>
                        <td class="col-sep">:</td>
                        <td class="col-value">{{ $row['value'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if (! empty($certificate['closing_html']))
            <div class="paragraph rich-content">
                {!! $certificate['closing_html'] !!}
            </div>
        @else
            <p class="paragraph">{{ $certificate['closing_text'] }}</p>
        @endif

        <div class="signature-wrapper">
            <div class="signature-block">
                <div>{{ $certificate['signature']['city_date'] }}</div>
                <div>{{ $certificate['signature']['title'] }}</div>
                <div>{{ $certificate['signature']['institution_name'] }}</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ $certificate['signature']['signer_name'] }}</div>
                <div>{{ $certificate['signature']['signer_subtitle'] }}</div>
            </div>
        </div>
    </div>
</body>
</html>
