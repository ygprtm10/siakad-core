<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $document['document_title'] }}</title>
    <!-- Formal A4 portrait DomPDF layout for SIM Akademik rep-persuratan -->
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 22mm 20mm 22mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5pt;
            line-height: 1.55;
            color: #111111;
            margin: 0;
            padding: 0;
        }
        .letterhead {
            width: 100%;
            padding-bottom: 8px;
            border-bottom: 2.5px solid #14532d;
            margin-bottom: 2px;
        }
        .letterhead-inner-rule {
            border-bottom: 0.8px solid #111111;
            margin-bottom: 22px;
        }
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead-logo-cell {
            width: 78px;
            vertical-align: middle;
            text-align: center;
            padding-right: 12px;
            border-right: 1.5px solid #14532d;
        }
        .letterhead-logo {
            max-width: 68px;
            max-height: 68px;
        }
        .letterhead-text-cell {
            vertical-align: middle;
            text-align: center;
            padding-left: 12px;
        }
        .letterhead-text-cell-no-logo {
            vertical-align: middle;
            text-align: center;
        }
        .letterhead-faculty {
            font-size: 11.5pt;
            font-weight: bold;
            color: #14532d;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            line-height: 1.25;
        }
        .letterhead-university {
            font-size: 13.5pt;
            font-weight: bold;
            color: #111111;
            text-transform: uppercase;
            margin: 0 0 3px 0;
            line-height: 1.25;
        }
        .letterhead-meta {
            font-size: 8.5pt;
            color: #222222;
            margin: 1px 0;
            line-height: 1.3;
        }
        .letter-heading-block {
            text-align: center;
            margin: 0 0 22px 0;
        }
        .letter-heading {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.4px;
            margin: 0 0 4px 0;
            color: #111111;
        }
        .letter-number {
            font-size: 11pt;
            margin: 0;
            color: #111111;
        }
        .letter-paragraph {
            text-align: justify;
            margin: 0 0 14px 0;
        }
        .biodata-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 18px 24px;
        }
        .biodata-table td {
            padding: 3px 4px;
            vertical-align: top;
            font-size: 11.5pt;
        }
        .biodata-label {
            width: 175px;
        }
        .biodata-sep {
            width: 14px;
            text-align: center;
        }
        .biodata-value {
            font-weight: normal;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 34px;
            page-break-inside: avoid;
        }
        .signature-spacer {
            width: 54%;
        }
        .signature-cell {
            width: 46%;
            vertical-align: top;
            text-align: left;
            font-size: 11.5pt;
            line-height: 1.45;
        }
        .signature-role {
            font-weight: bold;
            margin: 2px 0 0 0;
        }
        .signature-space {
            height: 68px;
            vertical-align: middle;
        }
        .signature-image {
            max-height: 62px;
            max-width: 180px;
            display: block;
            margin: 4px 0;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }
        .signature-id {
            margin: 1px 0 0 0;
            font-size: 10.5pt;
        }
    </style>
</head>
<body>
    <!-- Institutional letterhead using verified public-disk logo and University/Faculty metadata -->
    <div class="letterhead">
        <table class="letterhead-table">
            <tr>
                @if ($document['letterhead']['logo_data_uri'])
                    <td class="letterhead-logo-cell">
                        <img
                            src="{{ $document['letterhead']['logo_data_uri'] }}"
                            alt="{{ $document['letterhead']['university_name'] }}"
                            class="letterhead-logo"
                        >
                    </td>
                    <td class="letterhead-text-cell">
                @else
                    <td class="letterhead-text-cell-no-logo">
                @endif
                        @if ($document['letterhead']['faculty_name'])
                            <p class="letterhead-faculty">{{ $document['letterhead']['faculty_name'] }}</p>
                        @endif
                        <p class="letterhead-university">{{ $document['letterhead']['university_name'] }}</p>
                        @if ($document['letterhead']['decree_line'])
                            <p class="letterhead-meta">{{ $document['letterhead']['decree_line'] }}</p>
                        @endif
                        @if ($document['letterhead']['address'])
                            <p class="letterhead-meta">{{ $document['letterhead']['address'] }}</p>
                        @endif
                        @if ($document['letterhead']['contact_line'])
                            <p class="letterhead-meta">{{ $document['letterhead']['contact_line'] }}</p>
                        @endif
                    </td>
            </tr>
        </table>
    </div>
    <div class="letterhead-inner-rule"></div>

    <!-- Centered formal letter title and official letter number -->
    <div class="letter-heading-block">
        <p class="letter-heading">{{ $document['letter']['heading'] }}</p>
        <p class="letter-number">{{ $document['letter']['number_label'] }} : {{ $document['letter']['number'] }}</p>
    </div>

    <!-- Opening paragraph -->
    <p class="letter-paragraph">{{ $document['letter']['opening'] }}</p>

    <!-- Aligned applicant biodata block -->
    <table class="biodata-table">
        @foreach ($document['letter']['biodata_rows'] as $row)
            <tr>
                <td class="biodata-label">{{ $row['label'] }}</td>
                <td class="biodata-sep">:</td>
                <td class="biodata-value">{{ $row['value'] }}</td>
            </tr>
        @endforeach
    </table>

    <!-- Main attestation paragraph -->
    <p class="letter-paragraph">{{ $document['letter']['body'] }}</p>

    <!-- Closing paragraph -->
    <p class="letter-paragraph">{{ $document['letter']['closing'] }}</p>

    <!-- Bottom-right official signatory block -->
    <table class="signature-table">
        <tr>
            <td class="signature-spacer"></td>
            <td class="signature-cell">
                <div>{{ $document['signatory']['city_date'] }}</div>
                <div class="signature-role">{{ $document['signatory']['role_title'] }}</div>

                <div class="signature-space">
                    @if ($document['signatory']['signature_data_uri'])
                        <img
                            src="{{ $document['signatory']['signature_data_uri'] }}"
                            alt="{{ $document['signatory']['name'] }}"
                            class="signature-image"
                        >
                    @endif
                </div>

                <div class="signature-name">{{ $document['signatory']['name'] }}</div>
                @if ($document['signatory']['id_line'])
                    <div class="signature-id">{{ $document['signatory']['id_line'] }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
