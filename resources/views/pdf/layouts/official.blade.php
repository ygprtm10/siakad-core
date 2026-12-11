<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $document['document_title'] }}</title>
    <!-- Print-ready A4 DomPDF stylesheet with clean institutional typography -->
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 16mm 18mm 16mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            color: #1f2937;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .letterhead {
            width: 100%;
            border-bottom: 2.5px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead-logo-cell {
            width: 72px;
            vertical-align: middle;
            text-align: left;
            padding-right: 10px;
        }
        .letterhead-logo {
            max-width: 64px;
            max-height: 64px;
        }
        .letterhead-text-cell {
            text-align: center;
            vertical-align: middle;
        }
        .foundation-name {
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #4b5563;
            margin: 0;
        }
        .institution-title {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #111827;
            margin: 2px 0;
        }
        .institution-subtitle {
            font-size: 9.5pt;
            color: #374151;
            margin: 1px 0;
        }
        .institution-meta {
            font-size: 8pt;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .doc-heading {
            text-align: center;
            margin: 10px 0 14px 0;
        }
        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0;
            color: #111827;
        }
        .doc-subtitle {
            font-size: 9pt;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }
        .info-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .info-label {
            width: 18%;
            font-weight: bold;
            color: #374151;
        }
        .info-sep {
            width: 2%;
            text-align: center;
        }
        .info-value {
            width: 30%;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }
        .data-table th {
            background-color: #f3f4f6;
            color: #111827;
            font-weight: bold;
            border: 1px solid #9ca3af;
            padding: 6px 5px;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #d1d5db;
            padding: 5px 5px;
            vertical-align: top;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .summary-box {
            width: 100%;
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
            padding: 8px 10px;
            margin-bottom: 16px;
            font-size: 9pt;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 2px 6px;
        }
        .signatory-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .signatory-cell {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 9pt;
        }
        .signatory-space {
            height: 54px;
        }
        .signatory-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }
        .signatory-id {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .footer-note {
            margin-top: 16px;
            font-size: 7.5pt;
            color: #6b7280;
            border-top: 1px dashed #d1d5db;
            padding-top: 5px;
            text-align: right;
        }
    </style>
</head>
<body>
    <!-- Official institutional letterhead driven dynamically by CampusSettings -->
    <div class="letterhead">
        <table class="letterhead-table">
            <tr>
                @if ($document['campus']['logo_data_uri'])
                    <td class="letterhead-logo-cell">
                        <img src="{{ $document['campus']['logo_data_uri'] }}" alt="{{ $document['campus']['institution_name'] }}" class="letterhead-logo">
                    </td>
                @endif
                <td class="letterhead-text-cell">
                    @if ($document['campus']['foundation_name'])
                        <p class="foundation-name">{{ $document['campus']['foundation_name'] }}</p>
                    @endif
                    <p class="institution-title">{{ $document['campus']['letterhead_title'] }}</p>
                    @if ($document['campus']['letterhead_subtitle'])
                        <p class="institution-subtitle">{{ $document['campus']['letterhead_subtitle'] }}</p>
                    @endif
                    @if ($document['campus']['address'])
                        <p class="institution-meta">{{ $document['campus']['address'] }}</p>
                    @endif
                    @if ($document['campus']['contact_line'])
                        <p class="institution-meta">{{ $document['campus']['contact_line'] }}</p>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Document title block -->
    <div class="doc-heading">
        <p class="doc-title">{{ $document['document_title'] }}</p>
        <p class="doc-subtitle">{{ $document['document_subtitle'] }}</p>
    </div>

    <!-- Document specific content -->
    @yield('content')

    <!-- Print audit timestamp footer -->
    <div class="footer-note">
        {{ __('academic.pdf.labels.printed_on') }}: {{ $document['campus']['printed_date'] }} | {{ $document['campus']['institution_name'] }} ({{ $document['campus']['institution_code'] }})
    </div>
</body>
</html>
