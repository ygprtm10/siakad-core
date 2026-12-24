<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['document_title'] }}</title>
    <!-- Formal A4 Landscape printable Laporan RPS Mata Kuliah (/academic/rep-rps/{lectureClass}), logic-free Blade template -->
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 16px;
            background: #F4F4F5;
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.42;
        }

        .screen-topbar {
            max-width: 297mm;
            margin: 0 auto 12px auto;
            padding: 10px 14px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .screen-topbar-title {
            font-size: 14px;
            font-weight: 700;
            color: #18181B;
        }

        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 6px;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .print-btn:hover {
            background: #0369A1;
        }

        .sheet {
            max-width: 297mm;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 14px 16px;
            border: 1px solid #D4D4D8;
        }

        table.rps-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        table.rps-table tr {
            break-inside: avoid;
        }

        table.rps-table th,
        table.rps-table td {
            border: 1px solid #18181B;
            padding: 5px 7px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .header-tint {
            background: #E6F2F8;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .bold {
            font-weight: 700;
        }

        .muted {
            color: #52525B;
            font-style: italic;
        }

        .logo-cell {
            width: 11%;
            text-align: center;
            vertical-align: middle !important;
        }

        .logo-img {
            max-width: 60px;
            max-height: 60px;
            object-fit: contain;
        }

        .faculty-heading {
            margin: 0;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .university-heading {
            margin: 2px 0 0 0;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .prodi-heading {
            margin: 2px 0 0 0;
            font-size: 11px;
            font-weight: 700;
        }

        .doc-heading {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .signature-space {
            height: 46px;
        }

        .code-col {
            width: 13%;
            font-weight: 700;
        }

        .label-col {
            width: 18%;
            font-weight: 700;
        }

        .sub-label-col {
            width: 14%;
            font-weight: 600;
        }

        .rich-content p {
            margin: 0 0 4px 0;
        }

        .rich-content p:last-child {
            margin-bottom: 0;
        }

        .rich-content ul,
        .rich-content ol {
            margin: 0;
            padding-left: 16px;
        }

        .plain-list {
            margin: 0;
            padding-left: 16px;
        }

        .print-footer {
            margin-top: 8px;
            font-size: 10px;
            color: #52525B;
            text-align: right;
        }

        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
            }

            .screen-topbar {
                display: none !important;
            }

            .sheet {
                max-width: none;
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="screen-topbar">
        <div class="screen-topbar-title">{{ $report['document_title'] }}</div>
        <button type="button" class="print-btn" onclick="window.print()">
            {{ __('academic.class_data.class_rps.print.print_button') }}
        </button>
    </div>

    <div class="sheet">
        <!-- Block 1, 2, 3: Header, Course Identity, and Authorization (OTORISASI) -->
        <table class="rps-table">
            <tr class="header-tint">
                <td class="logo-cell" rowspan="2">
                    @if (! empty($report['logo_url']))
                        <img src="{{ $report['logo_url'] }}" alt="{{ $report['university_name'] }}" class="logo-img">
                    @endif
                </td>
                <td colspan="5" class="center">
                    <p class="faculty-heading">{{ $report['faculty_name'] }}</p>
                    <p class="university-heading">{{ $report['university_name'] }}</p>
                    <p class="prodi-heading">{{ $report['study_program_label'] }}</p>
                </td>
            </tr>
            <tr class="header-tint">
                <td colspan="5" class="center doc-heading">
                    {{ __('academic.class_data.class_rps.print.rps_heading') }}
                </td>
            </tr>
            <tr class="header-tint center bold">
                <td style="width: 24%;">{{ __('academic.class_data.class_rps.print.course') }}</td>
                <td style="width: 13%;">{{ __('academic.class_data.class_rps.print.code') }}</td>
                <td style="width: 19%;">{{ __('academic.class_data.class_rps.print.course_group') }}</td>
                <td style="width: 17%;">{{ __('academic.class_data.class_rps.print.credits') }}</td>
                <td style="width: 10%;">{{ __('academic.class_data.class_rps.print.semester') }}</td>
                <td style="width: 17%;">{{ __('academic.class_data.class_rps.print.compiled_date') }}</td>
            </tr>
            <tr>
                <td>
                    <div class="bold">{{ $report['course_name'] }}</div>
                    @if (! empty($report['course_name_en']))
                        <div class="muted">{{ $report['course_name_en'] }}</div>
                    @endif
                </td>
                <td class="center bold">{{ $report['course_code'] }}</td>
                <td>{{ $report['course_group_name'] }}</td>
                <td class="center">{{ $report['credits'] }}</td>
                <td class="center">{{ $report['semester'] }}</td>
                <td class="center">{{ $report['compiled_date'] !== '' ? $report['compiled_date'] : '-' }}</td>
            </tr>
            <tr>
                <td class="header-tint bold" rowspan="2" style="vertical-align: middle;">
                    {{ __('academic.class_data.class_rps.print.authorization') }}
                </td>
                <td colspan="2" class="header-tint center bold">
                    {{ __('academic.class_data.class_rps.print.coordinator') }}
                </td>
                <td colspan="3" class="header-tint center bold">
                    {{ __('academic.class_data.class_rps.print.head_of_program') }}
                </td>
            </tr>
            <tr>
                <td colspan="2" class="center">
                    <div class="signature-space"></div>
                    <div class="bold">{{ $report['coordinator_name'] !== '' ? $report['coordinator_name'] : '-' }}</div>
                </td>
                <td colspan="3" class="center">
                    <div class="signature-space"></div>
                    <div class="bold">{{ $report['head_of_program_name'] !== '' ? $report['head_of_program_name'] : '-' }}</div>
                </td>
            </tr>
        </table>

        <!-- Block 4: Capaian Pembelajaran (CP) — CPL-PRODI & CPMK -->
        <table class="rps-table">
            <tr class="header-tint">
                <td colspan="3" class="bold">{{ __('academic.class_data.class_rps.print.learning_outcomes') }}</td>
            </tr>
            <tr class="header-tint">
                <td colspan="3" class="bold">{{ __('academic.class_data.class_rps.print.cpl_heading') }}</td>
            </tr>
            @forelse ($report['cpls'] as $cpl)
                <tr>
                    <td class="code-col">{{ $cpl['code'] }}</td>
                    <td colspan="2">{{ $cpl['description_id'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="center muted">{{ __('academic.class_data.class_rps.print.no_data') }}</td>
                </tr>
            @endforelse
            <tr class="header-tint">
                <td colspan="3" class="bold">{{ __('academic.class_data.class_rps.print.cpmk_heading') }}</td>
            </tr>
            @forelse ($report['cpmks'] as $cpmk)
                <tr>
                    <td class="code-col">{{ $cpmk['code'] }}</td>
                    <td colspan="2">{{ $cpmk['description_id'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="center muted">{{ __('academic.class_data.class_rps.print.no_data') }}</td>
                </tr>
            @endforelse
        </table>

        <!-- Block 5: Deskripsi Singkat, Bahan Kajian, Pustaka, Media Pembelajaran, Dosen Pengampu, Matakuliah Syarat -->
        <table class="rps-table">
            <tr>
                <td class="label-col header-tint">{{ __('academic.class_data.class_rps.print.short_description') }}</td>
                <td colspan="2" class="rich-content">
                    @if ($report['short_description'])
                        {{ $report['short_description'] }}
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-col header-tint">{{ __('academic.class_data.class_rps.print.study_materials') }}</td>
                <td colspan="2" class="rich-content">
                    @if ($report['study_materials'])
                        {{ $report['study_materials'] }}
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-col header-tint" rowspan="2">{{ __('academic.class_data.class_rps.print.references') }}</td>
                <td class="sub-label-col">{{ __('academic.class_data.class_rps.print.primary_references') }}</td>
                <td class="rich-content">
                    @if ($report['primary_references'])
                        {{ $report['primary_references'] }}
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="sub-label-col">{{ __('academic.class_data.class_rps.print.supporting_references') }}</td>
                <td class="rich-content">
                    @if ($report['supporting_references'])
                        {{ $report['supporting_references'] }}
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-col header-tint" rowspan="2">{{ __('academic.class_data.class_rps.print.learning_media') }}</td>
                <td class="sub-label-col">{{ __('academic.class_data.class_rps.print.software_media') }}</td>
                <td class="rich-content">
                    @if ($report['software_media'])
                        {{ $report['software_media'] }}
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="sub-label-col">{{ __('academic.class_data.class_rps.print.hardware_media') }}</td>
                <td class="rich-content">
                    @if ($report['hardware_media'])
                        {{ $report['hardware_media'] }}
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-col header-tint">{{ __('academic.class_data.class_rps.print.lecturers') }}</td>
                <td colspan="2">
                    @if (! empty($report['lecturers']))
                        <ol class="plain-list">
                            @foreach ($report['lecturers'] as $lecturerLabel)
                                <li>{{ $lecturerLabel }}</li>
                            @endforeach
                        </ol>
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-col header-tint">{{ __('academic.class_data.class_rps.print.prerequisites') }}</td>
                <td colspan="2">
                    @if (! empty($report['prerequisites']))
                        <ol class="plain-list">
                            @foreach ($report['prerequisites'] as $prereqLabel)
                                <li>{{ $prereqLabel }}</li>
                            @endforeach
                        </ol>
                    @else
                        <span class="muted">{{ __('academic.class_data.class_rps.print.no_data') }}</span>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Block 6: Rencana Pembelajaran (8 Columns (1)-(8)) -->
        <table class="rps-table">
            <tr class="header-tint">
                <td colspan="8" class="bold">{{ __('academic.class_data.class_rps.print.learning_plan_heading') }}</td>
            </tr>
            <tr class="header-tint center bold">
                <td style="width: 6%;">{{ __('academic.class_data.class_rps.print.lp_col_1') }}</td>
                <td style="width: 15%;">{{ __('academic.class_data.class_rps.print.lp_col_2') }}</td>
                <td style="width: 15%;">{{ __('academic.class_data.class_rps.print.lp_col_3') }}</td>
                <td style="width: 13%;">{{ __('academic.class_data.class_rps.print.lp_col_4') }}</td>
                <td style="width: 14%;">{{ __('academic.class_data.class_rps.print.lp_col_5') }}</td>
                <td style="width: 13%;">{{ __('academic.class_data.class_rps.print.lp_col_6') }}</td>
                <td style="width: 16%;">{{ __('academic.class_data.class_rps.print.lp_col_7') }}</td>
                <td style="width: 8%;">{{ __('academic.class_data.class_rps.print.lp_col_8') }}</td>
            </tr>
            <tr class="header-tint center bold">
                <td>(1)</td>
                <td>(2)</td>
                <td>(3)</td>
                <td>(4)</td>
                <td>(5)</td>
                <td>(6)</td>
                <td>(7)</td>
                <td>(8)</td>
            </tr>
            @forelse ($report['learning_plans'] as $plan)
                <tr>
                    <td class="center">
                        <div class="bold">{{ $plan['week'] }}</div>
                        @if (! empty($plan['meeting_type']))
                            <div class="muted">{{ $plan['meeting_type'] }}</div>
                        @endif
                    </td>
                    <td>
                        @if (! empty($plan['cpmk_sub_cpmk']))
                            @foreach ($plan['cpmk_sub_cpmk'] as $cpmk)
                                <div style="margin-bottom: 3px;">
                                    <span class="bold">{{ $cpmk['code'] }}:</span>
                                    <span>{{ $cpmk['description'] }}</span>
                                </div>
                            @endforeach
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="rich-content">
                        @if ($plan['indicator'])
                            {{ $plan['indicator'] }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="rich-content">
                        @if ($plan['criteria_form'])
                            {{ $plan['criteria_form'] }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="rich-content">
                        @if ($plan['offline_method'])
                            {{ $plan['offline_method'] }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="rich-content">
                        @if ($plan['online_method'])
                            {{ $plan['online_method'] }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="rich-content">
                        @if ($plan['materials_references'])
                            {{ $plan['materials_references'] }}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="center bold">{{ $plan['weight_pct'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center muted">{{ __('academic.class_data.class_rps.print.no_data') }}</td>
                </tr>
            @endforelse
        </table>

        <!-- Block 7: Rencana Evaluasi (3 Columns) -->
        <table class="rps-table">
            <tr class="header-tint">
                <td colspan="3" class="bold">{{ __('academic.class_data.class_rps.print.evaluation_plan_heading') }}</td>
            </tr>
            <tr class="header-tint center bold">
                <td style="width: 34%;">{{ __('academic.class_data.class_rps.print.eval_element') }}</td>
                <td style="width: 46%;">{{ __('academic.class_data.class_rps.print.eval_method') }}</td>
                <td style="width: 20%;">{{ __('academic.class_data.class_rps.print.eval_total') }}</td>
            </tr>
            @forelse ($report['evaluation_plans'] as $evalRow)
                <tr>
                    <td style="padding-left: {{ ! empty($evalRow['is_child']) ? '20px' : '7px' }}; font-weight: {{ ! empty($evalRow['is_child']) ? '400' : '600' }};">
                        {{ $evalRow['element_name'] }}
                    </td>
                    <td>{{ $evalRow['method_label'] }}</td>
                    <td class="center" style="font-weight: {{ ! empty($evalRow['is_child']) ? '400' : '600' }};">
                        {{ $evalRow['weight_formatted'] }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="center muted">{{ __('academic.class_data.class_rps.print.no_data') }}</td>
                </tr>
            @endforelse
            @if (! empty($report['evaluation_plans']))
                <tr class="header-tint bold">
                    <td colspan="2" class="right">{{ __('academic.class_data.class_rps.print.eval_total_row') }}</td>
                    <td class="center">{{ $report['evaluation_total_formatted'] }}</td>
                </tr>
            @endif
        </table>

        <!-- Block 8: Print Audit Footer -->
        <div class="print-footer">
            {{ $report['printed_footer'] }}
        </div>
    </div>
</body>
</html>
