<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['document_title'] }}</title>
    <!-- Formal A4 printable Laporan Manajemen Capaian Pembelajaran (OBE) (SEVIMA rep-printoutobe), logic-free Blade template -->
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
            padding: 20px 22px;
            border: 1px solid #D4D4D8;
        }

        .sheet-break {
            page-break-after: always;
            break-after: page;
        }

        .letterhead {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 2px solid #18181B;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .letterhead-logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .letterhead-text {
            flex: 1;
            text-align: center;
        }

        .university-name {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.03em;
            margin: 0 0 2px 0;
        }

        .university-sub {
            font-size: 10px;
            color: #3F3F46;
            margin: 1px 0;
        }

        .report-heading {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0 0 14px 0;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .meta-grid td {
            padding: 2px 4px;
            vertical-align: top;
            font-size: 11px;
        }

        .meta-label {
            font-weight: 700;
            white-space: nowrap;
            width: 19%;
        }

        .meta-colon {
            width: 2%;
            text-align: center;
            font-weight: 700;
        }

        .meta-value {
            width: 29%;
        }

        .section-title {
            font-size: 11.5px;
            font-weight: 700;
            margin: 14px 0 6px 0;
            color: #18181B;
        }

        table.obe-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 12px;
        }

        table.obe-table thead {
            display: table-header-group;
        }

        table.obe-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.obe-table th,
        table.obe-table td {
            border: 1px solid #18181B;
            padding: 6px 7px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.obe-table th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
            font-size: 10.5px;
        }

        .ik-row td {
            background: #FAFAFA;
        }

        .ik-indent {
            padding-left: 14px;
        }

        .desc-en {
            display: block;
            margin-top: 3px;
            font-size: 10px;
            color: #52525B;
            font-style: italic;
        }

        .center {
            text-align: center;
        }

        .left {
            text-align: left;
        }

        .bold {
            font-weight: 700;
        }

        .muted {
            color: #52525B;
            font-style: italic;
        }

        .empty-box {
            border: 1px solid #18181B;
            background: #FAFAFA;
            padding: 18px;
            text-align: center;
            font-size: 12px;
            color: #3F3F46;
        }

        .footer-meta {
            margin-top: 14px;
            font-size: 10px;
            color: #52525B;
            text-align: right;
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
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <h1 class="toolbar-title">{{ $report['toolbar_title'] }}</h1>
        @if ($report['has_records'])
            <button type="button" class="print-btn" onclick="window.print()">
                {{ $report['print_button'] }}
            </button>
        @endif
    </div>

    @if (! $report['has_records'])
        <div class="sheet">
            <div class="empty-box">
                {{ $report['empty_selection_notice'] }}
            </div>
        </div>
    @else
        @foreach ($report['curricula'] as $item)
            <div class="sheet @if (! $loop->last) sheet-break @endif">
                <!-- University Letterhead -->
                <div class="letterhead">
                    @if ($report['logo_url'])
                        <img src="{{ $report['logo_url'] }}" alt="{{ $report['university_name'] }}" class="letterhead-logo">
                    @endif
                    <div class="letterhead-text">
                        <p class="university-name">{{ $report['university_name'] }}</p>
                        @if ($report['university_address'])
                            <p class="university-sub">{{ $report['university_address'] }}</p>
                        @endif
                        @if ($report['university_contact'])
                            <p class="university-sub">{{ $report['university_contact'] }}</p>
                        @endif
                    </div>
                </div>

                <h2 class="report-heading">{{ $report['heading'] }}</h2>

                <!-- Curriculum Metadata Grid -->
                <table class="meta-grid">
                    <tr>
                        <td class="meta-label">{{ $report['labels']['program_code'] }}</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value bold">{{ $item['program_code'] }}</td>
                        <td class="meta-label">{{ $report['labels']['curriculum_year'] }}</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value bold">{{ $item['curriculum_year'] }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">{{ $report['labels']['study_program'] }}</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $item['study_program_name'] }}</td>
                        <td class="meta-label">{{ $report['labels']['cpl_mk_status'] }}</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value bold">{{ $item['cpl_mk_status_display'] }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">{{ $report['labels']['head_of_program'] }}</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value" colspan="4">{{ $item['head_of_program_name'] }}</td>
                    </tr>
                </table>

                <!-- Section A: Profil Lulusan (PL) -->
                <h3 class="section-title">{{ $report['labels']['section_a'] }}</h3>
                <table class="obe-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ $report['labels']['no'] }}</th>
                            <th style="width: 13%;">{{ $report['labels']['pl_code'] }}</th>
                            <th style="width: 22%;">{{ $report['labels']['pl_name'] }}</th>
                            <th style="width: 37%;">{{ $report['labels']['pl_description'] }}</th>
                            <th style="width: 22%;">{{ $report['labels']['pl_profession'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($item['profiles']) > 0)
                            @foreach ($item['profiles'] as $profile)
                                <tr>
                                    <td class="center">{{ $profile['no'] }}</td>
                                    <td class="center bold">{{ $profile['code'] }}</td>
                                    <td class="left bold">{{ $profile['name'] }}</td>
                                    <td class="left">
                                        {{ $profile['description_id'] }}
                                        @if ($profile['description_en'])
                                            <span class="desc-en">{{ $profile['description_en'] }}</span>
                                        @endif
                                    </td>
                                    <td class="left">{{ $profile['profession'] }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="center muted">{{ $report['labels']['no_pl_data'] }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <!-- Section B: Capaian Pembelajaran Lulusan (CPL) & Indikator Kinerja (IK) -->
                <h3 class="section-title">{{ $report['labels']['section_b'] }}</h3>
                <table class="obe-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ $report['labels']['no'] }}</th>
                            <th style="width: 16%;">{{ $report['labels']['code'] }}</th>
                            <th style="width: 58%;">{{ $report['labels']['cpl_ik_description'] }}</th>
                            <th style="width: 20%;">{{ $report['labels']['category'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($item['cpl_rows']) > 0)
                            @foreach ($item['cpl_rows'] as $row)
                                <tr class="@if ($row['is_indicator']) ik-row @endif">
                                    <td class="center">{{ $row['no'] }}</td>
                                    <td class="@if ($row['is_indicator']) left ik-indent @else center bold @endif">
                                        @if ($row['is_indicator'])
                                            &#8627; {{ $row['code'] }}
                                        @else
                                            {{ $row['code'] }}
                                        @endif
                                    </td>
                                    <td class="left @if ($row['is_indicator']) ik-indent @endif">
                                        {{ $row['description_id'] }}
                                        @if ($row['description_en'])
                                            <span class="desc-en">{{ $row['description_en'] }}</span>
                                        @endif
                                    </td>
                                    <td class="center">{{ $row['category_label'] }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="4" class="center muted">{{ $report['labels']['no_cpl_data'] }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <!-- Section C: Ringkasan Pemetaan CPL -> Mata Kuliah -->
                <h3 class="section-title">{{ $report['labels']['section_c'] }}</h3>
                <table class="obe-table">
                    <thead>
                        <tr>
                            <th style="width: 18%;">{{ $report['labels']['cpl_code'] }}</th>
                            <th style="width: 67%;">{{ $report['labels']['mapped_courses'] }}</th>
                            <th style="width: 15%;">{{ $report['labels']['course_count'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($item['mapping_rows']) > 0)
                            @foreach ($item['mapping_rows'] as $mapping)
                                <tr>
                                    <td class="center bold">{{ $mapping['cpl_code'] }}</td>
                                    <td class="left">{{ $mapping['courses_display'] }}</td>
                                    <td class="center bold">{{ $mapping['course_count'] }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3" class="center muted">{{ $report['labels']['no_mapping_data'] }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <div class="footer-meta">
                    {{ $report['printed_footer'] }}
                </div>
            </div>
        @endforeach
    @endif
</body>
</html>
