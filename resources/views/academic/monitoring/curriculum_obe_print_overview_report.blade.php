<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} — {{ $report['scope_label'] }}</title>
    <!-- Formal A4 Landscape Institutional Overview Laporan Kesiapan Kurikulum OBE (/academic/monitoring-kurikulumcetak); logic-free Blade -->
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 16px;
            background: #F4F4F5;
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 9.6px;
            line-height: 1.42;
        }

        .screen-toolbar {
            max-width: 285mm;
            margin: 0 auto 14px auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            padding: 10px 14px;
        }

        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F4F4F5;
            color: #27272A;
            border: 1px solid #A1A1AA;
            border-radius: 5px;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-print {
            background: #0E4D82;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .appendix-checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 500;
            color: #18181B;
            cursor: pointer;
            padding: 5px 10px;
            border: 1px solid #CBD5E1;
            border-radius: 5px;
            background: #F8FAFC;
        }

        .toolbar-helper {
            font-size: 10.2px;
            color: #52525B;
        }

        .sheet {
            max-width: 285mm;
            margin: 0 auto 14px auto;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            padding: 16px 18px;
        }

        .kop-banner {
            background: #0E4D82;
            color: #FFFFFF;
            padding: 12px 16px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .kop-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .kop-logo {
            width: 44px;
            height: 44px;
            object-fit: contain;
            background: #FFFFFF;
            border-radius: 4px;
            padding: 2px;
        }

        .kop-inst {
            font-size: 13.5px;
            font-weight: 700;
            margin: 0;
        }

        .kop-meta {
            font-size: 9px;
            color: rgba(255, 255, 255, 0.88);
            margin: 2px 0 0 0;
        }

        .kop-badge {
            background: #FFFFFF;
            color: #0E4D82;
            font-size: 9.8px;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 4px;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }

        .report-main-title {
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 2px 0;
            color: #18181B;
        }

        .report-subtitle {
            font-size: 11px;
            color: #52525B;
            margin: 0 0 8px 0;
            font-weight: 600;
        }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-strip td {
            border: 1px solid #18181B;
            padding: 4px 7px;
            font-size: 8.8px;
        }

        .meta-label {
            font-weight: 700;
            background: #F4F4F5;
            white-space: nowrap;
        }

        .section-heading {
            font-size: 11px;
            font-weight: 700;
            color: #0E4D82;
            border-bottom: 2px solid #0E4D82;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
            break-after: avoid;
        }

        .sub-heading {
            font-size: 9.6px;
            font-weight: 700;
            color: #0E4D82;
            margin: 8px 0 5px 0;
            break-after: avoid;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 10px;
        }

        .kpi-box {
            border: 1px solid #18181B;
            padding: 7px 9px;
            background: #FFFFFF;
            break-inside: avoid;
        }

        .kpi-title {
            font-size: 8.2px;
            font-weight: 600;
            color: #3F3F46;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 13.5px;
            font-weight: 700;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .kpi-sub {
            font-size: 7.8px;
            color: #52525B;
            margin-top: 2px;
        }

        .bullet-list {
            margin: 0 0 8px 0;
            padding-left: 16px;
            font-size: 9px;
        }

        .bullet-list li {
            margin-bottom: 3px;
        }

        .empty-box {
            border: 1px dashed #CBD5E1;
            background: #FAFAFA;
            padding: 8px 10px;
            margin-bottom: 8px;
            font-size: 9px;
            color: #52525B;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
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
            padding: 4px 5px;
            font-size: 8.3px;
            vertical-align: top;
        }

        .report-table thead th {
            background: #0E4D82;
            color: #FFFFFF;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .total-row td {
            background: #F4F4F5;
            font-weight: 700;
            color: #18181B;
        }

        .faculty-banner-row td {
            background: #F1F5F9;
            font-weight: 700;
            color: #1E293B;
            font-size: 8.5px;
            letter-spacing: 0.01em;
        }

        .score-success {
            color: #15803D;
            font-weight: 700;
        }

        .score-warning {
            color: #B45309;
            font-weight: 700;
        }

        .score-danger {
            color: #DC2626;
            font-weight: 700;
        }

        .score-gray {
            color: #52525B;
            font-weight: 600;
        }

        .status-pill {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7.8px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-pill-obe {
            background: #DCFCE7;
            color: #166534;
            border: 1px solid #86EFAC;
        }

        .status-pill-non-obe {
            background: #F4F4F5;
            color: #3F3F46;
            border: 1px solid #D4D4D8;
        }

        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .num { font-variant-numeric: tabular-nums; }
        .nowrap { white-space: nowrap; }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        .report-footer {
            margin-top: 16px;
            border-top: 1px solid #18181B;
            padding-top: 6px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            font-size: 8.5px;
            color: #52525B;
        }

        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }

            .screen-toolbar {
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
</head>
<body x-data="{ includeAppendices: true }">
    <!-- Screen-only Toolbar (Hidden under @media print) -->
    <div class="screen-toolbar">
        <div class="toolbar-group">
            <a href="{{ $report['back_url'] }}" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                {{ __('curriculum_obe.report.back_to_monitoring') }}
            </a>

            <button type="button" class="btn-print" onclick="window.print()">
                {{ __('curriculum_obe.report.print_button') }}
            </button>

            <label class="appendix-checkbox-label">
                <input type="checkbox" x-model="includeAppendices" checked>
                <span>{{ __('curriculum_obe.overview_report.include_appendices_checkbox') }}</span>
            </label>
        </div>

        <span class="toolbar-helper">{{ __('curriculum_obe.report.landscape_helper') }}</span>
    </div>

    <div class="sheet">
        <!-- Formal Institution Header Bar -->
        <div class="kop-banner">
            <div class="kop-left">
                @if (! empty($report['institution_logo_url']))
                    <img src="{{ $report['institution_logo_url'] }}" alt="Logo" class="kop-logo">
                @endif
                <div>
                    <p class="kop-inst">{{ $report['institution_name'] }}</p>
                    @if (! empty($report['institution_address_line']))
                        <p class="kop-meta">{{ $report['institution_address_line'] }}</p>
                    @endif
                </div>
            </div>
            <div class="kop-badge">{{ __('curriculum_obe.report.kop_badge') }}</div>
        </div>

        <h1 class="report-main-title">{{ $report['title'] }}</h1>
        <p class="report-subtitle">{{ $report['subtitle'] }}</p>

        <!-- 4-Item Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('curriculum_obe.overview_report.meta.scope') }}</td>
                <td>{{ $report['scope_label'] }}</td>
                <td class="meta-label">{{ __('curriculum_obe.overview_report.meta.prodi_count') }}</td>
                <td class="num">{{ $report['prodi_count_label'] }}</td>
                <td class="meta-label">{{ __('curriculum_obe.overview_report.meta.data_state') }}</td>
                <td>{{ $report['data_timestamp'] }}</td>
                <td class="meta-label">{{ __('curriculum_obe.overview_report.meta.printed_at') }}</td>
                <td class="num">{{ $report['printed_at'] }}</td>
            </tr>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 1: RINGKASAN EKSEKUTIF -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.overview_report.sections.s1') }}</h2>
        <div class="kpi-grid">
            @foreach ($report['executive_summary']['kpi_boxes'] as $box)
                <div class="kpi-box" style="border-top: 3px solid {{ $box['accent'] }};">
                    <div class="kpi-title">{{ $box['label'] }}</div>
                    <div class="kpi-value" style="color: {{ $box['accent'] }};">{{ $box['value'] }}</div>
                    <div class="kpi-sub">{{ $box['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <h3 class="sub-heading">{{ __('curriculum_obe.overview_report.conditions_heading') }}</h3>
        <ul class="bullet-list">
            @foreach ($report['executive_summary']['current_conditions'] as $condition)
                <li>{{ $condition }}</li>
            @endforeach
        </ul>

        <!-- ====================================================================== -->
        <!-- SECTION 2: REKAP PER FAKULTAS (7 COLS + BOLD SELURUH PROGRAM STUDI ROW) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.overview_report.sections.s2') }}</h2>
        @if (! empty($report['faculty_rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 34%;">{{ __('curriculum_obe.overview_report.faculty_cols.faculty') }}</th>
                        <th style="width: 11%;">{{ __('curriculum_obe.overview_report.faculty_cols.prodi_count') }}</th>
                        <th style="width: 11%;">{{ __('curriculum_obe.overview_report.faculty_cols.obe_curricula') }}</th>
                        <th style="width: 13%;">{{ __('curriculum_obe.overview_report.faculty_cols.avg_readiness') }}</th>
                        <th style="width: 10%;">{{ __('curriculum_obe.overview_report.faculty_cols.ready') }}</th>
                        <th style="width: 10%;">{{ __('curriculum_obe.overview_report.faculty_cols.not_ready') }}</th>
                        <th style="width: 11%;">{{ __('curriculum_obe.overview_report.faculty_cols.without_curriculum') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['faculty_rows'] as $frow)
                        <tr>
                            <td><strong>{{ $frow['faculty_name'] }}</strong></td>
                            <td class="text-center num">{{ $frow['prodi_count'] }}</td>
                            <td class="text-center num">{{ $frow['obe_curricula_count'] }}</td>
                            <td class="text-center num"><strong>{{ $frow['avg_readiness_label'] }}</strong></td>
                            <td class="text-center num">{{ $frow['ready_count'] }}</td>
                            <td class="text-center num">{{ $frow['not_ready_count'] }}</td>
                            <td class="text-center num">{{ $frow['without_curriculum_count'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td>{{ $report['faculty_totals']['label'] }}</td>
                        <td class="text-center num">{{ $report['faculty_totals']['prodi_count'] }}</td>
                        <td class="text-center num">{{ $report['faculty_totals']['obe_curricula_count'] }}</td>
                        <td class="text-center num">{{ $report['faculty_totals']['avg_readiness_label'] }}</td>
                        <td class="text-center num">{{ $report['faculty_totals']['ready_count'] }}</td>
                        <td class="text-center num">{{ $report['faculty_totals']['not_ready_count'] }}</td>
                        <td class="text-center num">{{ $report['faculty_totals']['without_curriculum_count'] }}</td>
                    </tr>
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('curriculum_obe.overview_report.faculty_empty') }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 3: KURIKULUM OBE YANG PERLU DIDAHULUKAN -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.overview_report.sections.s3') }}</h2>
        @if (! empty($report['priority_curricula']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 22%;">{{ __('curriculum_obe.overview_report.priority_cols.program') }}</th>
                        <th class="text-left" style="width: 17%;">{{ __('curriculum_obe.overview_report.priority_cols.faculty') }}</th>
                        <th style="width: 7%;">{{ __('curriculum_obe.overview_report.priority_cols.curriculum') }}</th>
                        <th style="width: 10%;">{{ __('curriculum_obe.overview_report.priority_cols.stage') }}</th>
                        <th style="width: 8%;">{{ __('curriculum_obe.overview_report.priority_cols.design') }}</th>
                        <th style="width: 8%;">{{ __('curriculum_obe.overview_report.priority_cols.assessment') }}</th>
                        <th style="width: 8%;">{{ __('curriculum_obe.overview_report.priority_cols.readiness') }}</th>
                        <th class="text-left" style="width: 20%;">{{ __('curriculum_obe.overview_report.priority_cols.next_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['priority_curricula'] as $item)
                        <tr>
                            <td><strong>{{ $item['program_name'] }}</strong></td>
                            <td>{{ $item['faculty_name'] }}</td>
                            <td class="text-center num">{{ $item['curriculum_year'] }}</td>
                            <td class="text-center">{{ $item['stage_label'] }}</td>
                            <td class="text-center num"><span class="score-{{ $item['design_color'] }}">{{ $item['design_pct_label'] }}</span></td>
                            <td class="text-center num"><span class="score-{{ $item['assessment_color'] }}">{{ $item['assessment_pct_label'] }}</span></td>
                            <td class="text-center num"><span class="score-{{ $item['readiness_color'] }}">{{ $item['readiness_pct_label'] }}</span></td>
                            <td>{{ $item['next_action_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ $report['priority_empty_message'] }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 4: LAMPIRAN PENDUKUNG -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.overview_report.sections.s4') }}</h2>
        <p style="margin: 0 0 5px 0; font-size: 9px;">{{ __('curriculum_obe.overview_report.supporting_intro') }}</p>
        <ul class="bullet-list">
            @foreach ($report['supporting_bullets'] as $bullet)
                <li>{{ $bullet }}</li>
            @endforeach
        </ul>

        <!-- ====================================================================== -->
        <!-- OPTIONAL SUPPORTING APPENDICES (A & B TOGGLED BY ALPINE CHECKBOX) -->
        <!-- ====================================================================== -->
        <div x-show="includeAppendices">
            <!-- LAMPIRAN A: REKAP PER PROGRAM STUDI (13 FULL-WIDTH COLUMNS) -->
            <div class="page-break">
                <h2 class="section-heading">{{ __('curriculum_obe.overview_report.sections.appendix_a') }}</h2>

                @if (! empty($report['appendix_a_groups']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left" style="width: 17%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.program') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.curriculum') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.status') }}</th>
                                <th style="width: 8%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.stage') }}</th>
                                <th style="width: 4%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.pl') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.cpl_to_pl') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.mandatory_mk') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.design') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.assessment') }}</th>
                                <th style="width: 6%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.readiness') }}</th>
                                <th style="width: 7%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.cpl_achieved') }}</th>
                                <th style="width: 7%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.students_achieved') }}</th>
                                <th class="text-left" style="width: 15%;">{{ __('curriculum_obe.overview_report.appendix_a_cols.next_action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['appendix_a_groups'] as $group)
                                <tr class="faculty-banner-row">
                                    <td colspan="13">{{ $group['banner_label'] }}</td>
                                </tr>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td><strong>{{ $row['program_name'] }}</strong></td>
                                        <td class="text-center num">{{ $row['curriculum_year'] }}</td>
                                        <td class="text-center">
                                            <span class="status-pill {{ $row['is_obe'] ? 'status-pill-obe' : 'status-pill-non-obe' }}">
                                                {{ $row['status_label'] }}
                                            </span>
                                        </td>
                                        <td class="text-center">{{ $row['stage_label'] }}</td>
                                        <td class="text-center num">{{ $row['pl_count'] }}</td>
                                        <td class="text-center num">{{ $row['cpl_to_pl_label'] }}</td>
                                        <td class="text-center num">{{ $row['mandatory_mk_label'] }}</td>
                                        <td class="text-center num"><span class="score-{{ $row['design_color'] }}">{{ $row['design_pct_label'] }}</span></td>
                                        <td class="text-center num"><span class="score-{{ $row['assessment_color'] }}">{{ $row['assessment_pct_label'] }}</span></td>
                                        <td class="text-center num"><span class="score-{{ $row['readiness_color'] }}">{{ $row['readiness_pct_label'] }}</span></td>
                                        <td class="text-center num">{{ $row['cpl_achieved_label'] }}</td>
                                        <td class="text-center num">{{ $row['students_achieved_label'] }}</td>
                                        <td>{{ $row['next_action_label'] }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('curriculum_obe.overview_report.appendix_a_empty') }}</div>
                @endif
            </div>

            <!-- LAMPIRAN B: CARA MEMBACA LAPORAN (3 BULLETS + 5-ROW STAGE CRITERIA TABLE) -->
            <div>
                <h2 class="section-heading">{{ __('curriculum_obe.overview_report.sections.appendix_b') }}</h2>
                <ul class="bullet-list">
                    @foreach ($report['appendix_b_bullets'] as $bullet)
                        <li>{{ $bullet }}</li>
                    @endforeach
                </ul>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th class="text-left" style="width: 18%;">{{ __('curriculum_obe.overview_report.appendix_b_stage_col') }}</th>
                            <th class="text-left" style="width: 82%;">{{ __('curriculum_obe.overview_report.appendix_b_criteria_col') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['stage_criteria'] as $stageRow)
                            <tr>
                                <td><strong>{{ $stageRow['stage'] }}</strong></td>
                                <td>{{ $stageRow['criteria'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Report Footer -->
        <div class="report-footer">
            <span>{{ $report['footer_prepared_line'] }}</span>
            <span>{{ $report['footer_source_line'] }}</span>
        </div>
    </div>

    @livewireScripts
</body>
</html>
