<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['document_title'] }}</title>
    <!-- Formal A4 printable Laporan Daftar Kurikulum Program Studi (SEVIMA rep-kurikulumprodi), logic-free Blade template -->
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
            margin: 0 auto;
            background: #FFFFFF;
            padding: 20px 22px;
            border: 1px solid #D4D4D8;
        }

        .report-heading {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0 0 16px 0;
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
            width: 15%;
        }

        .meta-colon {
            width: 2%;
            text-align: center;
            font-weight: 700;
        }

        .meta-value {
            width: 33%;
        }

        table.curriculum-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.curriculum-table thead {
            display: table-header-group;
        }

        table.curriculum-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.curriculum-table th,
        table.curriculum-table td {
            border: 1px solid #18181B;
            padding: 6px 6px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.curriculum-table th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
            font-size: 10.5px;
        }

        .subtotal-row td {
            background: #F4F9FC;
            font-weight: 700;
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
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <h1 class="toolbar-title">{{ $report['toolbar_title'] }}</h1>
        <button type="button" class="print-btn" onclick="window.print()">
            {{ $report['print_button'] }}
        </button>
    </div>

    <div class="sheet">
        <h2 class="report-heading">{{ $report['heading'] }}</h2>

        <!-- Two-Column Report Metadata Header -->
        <table class="meta-grid">
            <tr>
                <td class="meta-label">{{ $report['labels']['study_program'] }}</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $report['program_name'] }}</td>
                <td class="meta-label">{{ $report['labels']['total_sks'] }}</td>
                <td class="meta-colon">:</td>
                <td class="meta-value bold">{{ $report['total_sks_display'] }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ $report['labels']['curriculum'] }}</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $report['curriculum_year'] }}</td>
                <td class="meta-label"></td>
                <td class="meta-colon"></td>
                <td class="meta-value"></td>
            </tr>
        </table>

        <!-- Nine-Column Semester-Grouped Curriculum Table -->
        <table class="curriculum-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ $report['labels']['no'] }}</th>
                    <th style="width: 11%;">{{ $report['labels']['code'] }}</th>
                    <th style="width: 26%;">{{ $report['labels']['course'] }}</th>
                    <th style="width: 15%;">{{ $report['labels']['concentration'] }}</th>
                    <th style="width: 6%;">{{ $report['labels']['credits'] }}</th>
                    <th style="width: 9%;">{{ $report['labels']['min_grade'] }}</th>
                    <th style="width: 9%;">{{ $report['labels']['semester'] }}</th>
                    <th style="width: 11%;">{{ $report['labels']['mandatory_elective'] }}</th>
                    <th style="width: 8%;">{{ $report['labels']['is_package'] }}</th>
                </tr>
            </thead>
            <tbody>
                @if ($report['has_courses'])
                    @foreach ($report['semester_groups'] as $group)
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="center">{{ $row['no'] }}</td>
                                <td class="center bold">{{ $row['code'] }}</td>
                                <td class="left">{{ $row['name'] }}</td>
                                <td class="left">{{ $row['concentration'] }}</td>
                                <td class="center">{{ $row['credits_display'] }}</td>
                                <td class="center">{{ $row['min_grade'] }}</td>
                                <td class="center">{{ $row['semester'] }}</td>
                                <td class="center">{{ $row['status_label'] }}</td>
                                <td class="center">{{ $row['package_label'] }}</td>
                            </tr>
                        @endforeach
                        <tr class="subtotal-row">
                            <td colspan="4" class="center">{{ $report['labels']['semester_subtotal'] }}</td>
                            <td class="center bold">{{ $group['subtotal_sks'] }}</td>
                            <td colspan="4"></td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="9" class="center muted" style="padding: 18px 8px;">
                            {{ $report['empty_notice'] }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="footer-meta">
            {{ $report['printed_footer'] }}
        </div>
    </div>
</body>
</html>
