<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $biodata['document_title'] }}</title>
    <!-- Crisp single-page A4 print & PDF layout for Employee Biodata (rep-biodatapegawai) -->
    @if (! $isPdf)
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 16mm;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'DejaVu Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.38;
            color: #09090B;
            background-color: #FFFFFF;
        }

        body.screen-mode {
            background-color: #F4F4F5;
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
            background-color: #FFFFFF;
        }

        body.screen-mode .sheet {
            padding: 14mm 16mm;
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
            font-size: 13.5pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            color: #09090B;
        }

        .letterhead-meta {
            margin: 0;
            font-size: 8.5pt;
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

        /* Centered formal document title */
        .document-heading {
            text-align: center;
            margin: 0 0 14px 0;
        }

        .document-heading h1 {
            margin: 0;
            font-size: 12.5pt;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #09090B;
        }

        /* 2-column body: aligned definition table + 3x4 portrait block */
        .body-layout {
            width: 100%;
            border-collapse: collapse;
        }

        .body-layout > tbody > tr > td {
            vertical-align: top;
        }

        .body-main-cell {
            padding-right: 14px;
        }

        .body-photo-cell {
            width: 34mm;
            text-align: right;
        }

        .biodata-table {
            width: 100%;
            border-collapse: collapse;
        }

        .biodata-table tr {
            border-bottom: 0.5px solid #D4D4D8;
        }

        .biodata-table tr:last-child {
            border-bottom: 0;
        }

        .biodata-table td {
            padding: 3.5px 2px;
            vertical-align: top;
        }

        .col-label {
            width: 152px;
            color: #52525B;
            font-weight: 500;
        }

        .col-sep {
            width: 12px;
            text-align: center;
            color: #52525B;
        }

        .col-value {
            color: #09090B;
            font-weight: 500;
            word-break: break-word;
        }

        /* 3x4 portrait frame (30mm x 40mm) */
        .photo-frame {
            display: inline-block;
            width: 30mm;
            height: 40mm;
            border: 1px solid #18181B;
            overflow: hidden;
            background-color: #FFFFFF;
        }

        .photo-img {
            width: 30mm;
            height: 40mm;
            object-fit: cover;
            display: block;
        }

        .photo-monogram {
            width: 30mm;
            height: 40mm;
            background-color: #18181B;
            color: #FFFFFF;
            text-align: center;
            vertical-align: middle;
            font-size: 20pt;
            font-weight: 700;
            letter-spacing: 1.5px;
        }

        /* Bottom-right signature block */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
        }

        .signature-spacer {
            width: 60%;
        }

        .signature-cell {
            width: 40%;
            text-align: center;
            vertical-align: top;
        }

        .signature-date {
            font-size: 9.5pt;
            color: #09090B;
            margin-bottom: 3px;
        }

        .signature-ttd {
            font-size: 9pt;
            color: #52525B;
            margin-bottom: 46px;
        }

        .signature-name {
            font-size: 9.5pt;
            font-weight: 600;
            color: #09090B;
        }

        @media print {
            body,
            body.screen-mode {
                background-color: #FFFFFF;
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            body.screen-mode .sheet {
                border: none;
                padding: 0;
                min-height: auto;
                max-width: 100%;
            }
        }
    </style>
</head>
<body class="{{ $isPdf ? 'pdf-mode' : 'screen-mode' }}">
    @if (! $isPdf)
        <div class="toolbar">
            <span class="toolbar-title">{{ $biodata['labels']['toolbar_title'] }}</span>
            <div class="toolbar-actions">
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    {{ $biodata['labels']['print'] }}
                </button>
                <a href="{{ $biodata['urls']['pdf_download'] }}" class="btn">
                    {{ $biodata['labels']['download_pdf'] }}
                </a>
                <button type="button" class="btn btn-muted" onclick="window.close()">
                    {{ $biodata['labels']['close'] }}
                </button>
            </div>
        </div>
    @endif

    <div class="sheet">
        <!-- University letterhead -->
        <table class="letterhead-table">
            <tbody>
                <tr>
                    @if (! empty($biodata['letterhead']['logo_src']))
                        <td class="letterhead-logo-cell">
                            <img
                                src="{{ $biodata['letterhead']['logo_src'] }}"
                                alt="{{ $biodata['letterhead']['institution_name'] }}"
                                class="letterhead-logo"
                            >
                        </td>
                    @endif
                    <td class="letterhead-text">
                        <div class="letterhead-name">{{ $biodata['letterhead']['institution_name'] }}</div>
                        @if (! empty($biodata['letterhead']['address']))
                            <p class="letterhead-meta">{{ $biodata['letterhead']['address'] }}</p>
                        @endif
                        @if (! empty($biodata['letterhead']['contact_line']))
                            <p class="letterhead-meta">{{ $biodata['letterhead']['contact_line'] }}</p>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
        <hr class="letterhead-rule-top">
        <hr class="letterhead-rule-bottom">

        <!-- Document heading -->
        <div class="document-heading">
            <h1>{{ $biodata['heading'] }}</h1>
        </div>

        <!-- 2-column body: 21 biodata rows + 3x4 portrait -->
        <table class="body-layout">
            <tbody>
                <tr>
                    <td class="body-main-cell">
                        <table class="biodata-table">
                            <tbody>
                                @foreach ($biodata['rows'] as $row)
                                    <tr>
                                        <td class="col-label">{{ $row['label'] }}</td>
                                        <td class="col-sep">:</td>
                                        <td class="col-value">{{ $row['value'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                    <td class="body-photo-cell">
                        <div class="photo-frame">
                            @if ($biodata['photo']['has_photo'])
                                <img
                                    src="{{ $biodata['photo']['src'] }}"
                                    alt="{{ $biodata['photo']['alt'] }}"
                                    class="photo-img"
                                >
                            @else
                                <table style="width: 100%; height: 100%; border-collapse: collapse;">
                                    <tbody>
                                        <tr>
                                            <td class="photo-monogram">{{ $biodata['photo']['initials'] }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Bottom-right signature block -->
        <table class="signature-table">
            <tbody>
                <tr>
                    <td class="signature-spacer"></td>
                    <td class="signature-cell">
                        <div class="signature-date">{{ $biodata['signature']['city_date'] }}</div>
                        <div class="signature-ttd">{{ $biodata['signature']['ttd_label'] }}</div>
                        <div class="signature-name">( {{ $biodata['signature']['signer_name'] }} )</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
