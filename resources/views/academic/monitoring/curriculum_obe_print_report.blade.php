<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} — {{ $report['subtitle'] }}</title>
    <!-- Formal A4 Landscape Laporan Kesiapan Kurikulum OBE (/academic/monitoring-kurikulumcetak); logic-free Blade, pure-SVG charts -->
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
            font-size: 9.8px;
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
            font-size: 9.8px;
            font-weight: 700;
            color: #0E4D82;
            margin: 9px 0 5px 0;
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

        .two-col-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }

        .card-box {
            border: 1px solid #CBD5E1;
            border-radius: 4px;
            padding: 8px 10px;
            background: #FFFFFF;
            break-inside: avoid;
        }

        .notice-box {
            border: 1px solid #CBD5E1;
            border-left: 3px solid #0E4D82;
            background: #F8FAFC;
            padding: 7px 10px;
            margin-bottom: 8px;
            font-size: 9px;
            color: #334155;
        }

        .empty-box {
            border: 1px dashed #CBD5E1;
            background: #FAFAFA;
            padding: 8px 10px;
            margin-bottom: 8px;
            font-size: 9px;
            color: #52525B;
        }

        .kv-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 3.5px 0;
            border-bottom: 1px solid #E4E4E7;
            font-size: 8.8px;
        }

        .kv-row:last-child {
            border-bottom: none;
        }

        .bullet-list {
            margin: 0 0 8px 0;
            padding-left: 16px;
            font-size: 9px;
        }

        .bullet-list li {
            margin-bottom: 3px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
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
            font-size: 8.5px;
            vertical-align: top;
        }

        .report-table thead th {
            background: #0E4D82;
            color: #FFFFFF;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .group-row td {
            background: #E6F2F8;
            font-weight: 700;
            color: #0E4D82;
            font-size: 8.8px;
        }

        .worksheet-cell {
            min-height: 28px;
            height: 28px;
        }

        .bar-row {
            margin-bottom: 5px;
        }

        .bar-header {
            display: flex;
            justify-content: space-between;
            font-size: 8.5px;
            margin-bottom: 2px;
        }

        .bar-track {
            width: 100%;
            height: 7px;
            background: #E2E8F0;
            border-radius: 3px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            background: #64748B;
        }

        .bar-fill-current {
            background: #0E4D82;
        }

        .footnote {
            margin: 3px 0 8px 0;
            font-size: 8.2px;
            font-style: italic;
            color: #52525B;
        }

        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .num { font-variant-numeric: tabular-nums; }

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
<body x-data="{ includeAppendicesAB: true }">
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
                <input type="checkbox" x-model="includeAppendicesAB" checked>
                <span>{{ __('curriculum_obe.report.include_appendices_ab_checkbox') }}</span>
            </label>
        </div>

        <span class="toolbar-helper">{{ __('curriculum_obe.report.landscape_helper') }}</span>
    </div>

    <div class="sheet">
        <!-- Formal Institution Header Bar -->
        <div class="kop-banner">
            <div class="kop-left">
                @if (! empty($report['kop']['logo_src']))
                    <img src="{{ $report['kop']['logo_src'] }}" alt="Logo" class="kop-logo">
                @endif
                <div>
                    <p class="kop-inst">{{ $report['kop']['institution_name'] ?? config('app.name') }}</p>
                    @if (! empty($report['kop']['address']))
                        <p class="kop-meta">{{ $report['kop']['address'] }}</p>
                    @endif
                </div>
            </div>
            <div class="kop-badge">{{ __('curriculum_obe.report.kop_badge') }}</div>
        </div>

        <h1 class="report-main-title">{{ $report['title'] }}</h1>
        <p class="report-subtitle">{{ $report['subtitle'] }}</p>

        <!-- Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('curriculum_obe.report.meta.program_code') }}</td>
                <td class="num">{{ $report['meta']['program_code'] }}</td>
                <td class="meta-label">{{ __('curriculum_obe.report.meta.status') }}</td>
                <td>{{ $report['meta']['obe_status'] }}</td>
                <td class="meta-label">{{ __('curriculum_obe.report.meta.obe_stage') }}</td>
                <td>{{ $report['meta']['obe_stage'] }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ __('curriculum_obe.report.meta.data_state') }}</td>
                <td colspan="3">{{ $report['meta']['data_state'] }}</td>
                <td class="meta-label">{{ __('curriculum_obe.report.meta.printed_at') }}</td>
                <td>{{ $report['meta']['printed_at'] }}</td>
            </tr>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 1: RINGKASAN (6 KPI BOXES + TINDAKAN YANG DIBUTUHKAN) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s1') }}</h2>
        <div class="kpi-grid">
            @foreach ($report['summary_kpis'] as $box)
                <div class="kpi-box" style="border-top: 3px solid {{ $box['accent'] }};">
                    <div class="kpi-title">{{ $box['label'] }}</div>
                    <div class="kpi-value" style="color: {{ $box['accent'] }};">{{ $box['value'] }}</div>
                    <div class="kpi-sub">{{ $box['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <h3 class="sub-heading">{{ __('curriculum_obe.report.s1_actions_heading') }}</h3>
        @if (! empty($report['detail']['temuan_tindakan']))
            <ul class="bullet-list">
                @foreach ($report['detail']['temuan_tindakan'] as $finding)
                    <li>
                        <strong>{{ $finding['numbered_title'] }}:</strong>
                        {{ $finding['description'] }}
                    </li>
                @endforeach
            </ul>
        @else
            <div class="empty-box">{{ __('curriculum_obe.modal.temuan_tindakan.empty_description') }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 2: KESIAPAN (4-COL TABLE, FLAT FULL-WIDTH GROUPS) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s2') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th class="text-left">{{ __('curriculum_obe.modal.readiness.col_indicator') }}</th>
                    <th style="width: 12%;">{{ __('curriculum_obe.modal.readiness.col_fulfilled') }}</th>
                    <th style="width: 12%;">{{ __('curriculum_obe.modal.readiness.col_total') }}</th>
                    <th style="width: 16%;">{{ __('curriculum_obe.modal.readiness.col_percentage') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['detail']['kesiapan'] as $group)
                    <tr class="group-row">
                        <td colspan="3">{{ $group['title'] }}</td>
                        <td class="text-center num">{{ $group['score_label'] }}</td>
                    </tr>
                    @foreach ($group['rows'] as $row)
                        <tr>
                            <td>{{ $row['indicator'] }}</td>
                            <td class="text-center num">{{ $row['fulfilled'] }}</td>
                            <td class="text-center num">{{ $row['total'] }}</td>
                            <td class="text-center num"><strong>{{ $row['percentage_label'] }}</strong></td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 3: PER SEMESTER (2 BULLETS, 2 PURE-SVG CHARTS, 10-COL TABLE) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s3') }}</h2>
        <ul class="bullet-list">
            <li>{{ $report['detail']['per_semester']['analysis_warnings'] }}</li>
            <li>{{ $report['detail']['per_semester']['analysis_info'] }}</li>
        </ul>

        <!-- 2 Side-by-Side Pure-SVG Charts (Crisp PDF/Print, Zero Canvas) -->
        <div class="two-col-grid">
            <div class="card-box">
                <div style="font-size: 9px; font-weight: 700; color: #0E4D82; margin-bottom: 4px;">
                    {{ __('curriculum_obe.modal.per_semester.charts.readiness_heading') }}
                </div>
                <svg viewBox="{{ $report['readiness_svg']['view_box'] }}" width="100%" height="185" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ __('curriculum_obe.modal.per_semester.charts.readiness_heading') }}">
                    @foreach ($report['readiness_svg']['grid_lines'] as $gl)
                        <line x1="{{ $report['readiness_svg']['plot_left'] }}" y1="{{ $gl['y'] }}" x2="{{ $report['readiness_svg']['plot_right'] }}" y2="{{ $gl['y'] }}" stroke="#E2E8F0" stroke-width="1" />
                        <text x="{{ $report['readiness_svg']['plot_left'] - 6 }}" y="{{ $gl['y'] + 3 }}" text-anchor="end" font-size="8.5" fill="#64748B">{{ $gl['label'] }}</text>
                    @endforeach

                    <!-- 80% Dashed Readiness Threshold Line -->
                    <line
                        x1="{{ $report['readiness_svg']['plot_left'] }}"
                        y1="{{ $report['readiness_svg']['threshold_y'] }}"
                        x2="{{ $report['readiness_svg']['plot_right'] }}"
                        y2="{{ $report['readiness_svg']['threshold_y'] }}"
                        stroke="#DC2626"
                        stroke-width="1.4"
                        stroke-dasharray="5,4"
                    />
                    <text x="{{ $report['readiness_svg']['plot_right'] }}" y="{{ $report['readiness_svg']['threshold_y'] - 4 }}" text-anchor="end" font-size="8" font-weight="700" fill="#DC2626">80%</text>

                    <!-- Semester Vertical Bars -->
                    @foreach ($report['readiness_svg']['bars'] as $bar)
                        <rect
                            x="{{ $bar['x'] }}"
                            y="{{ $bar['y'] }}"
                            width="{{ $bar['width'] }}"
                            height="{{ $bar['height'] }}"
                            fill="{{ $bar['fill'] }}"
                            rx="2"
                        />
                        <text x="{{ $bar['center_x'] }}" y="{{ $bar['value_y'] }}" text-anchor="middle" font-size="7.8" font-weight="600" fill="#18181B">{{ $bar['value_label'] }}</text>
                        <text x="{{ $bar['center_x'] }}" y="{{ $bar['label_y'] }}" text-anchor="middle" font-size="8.5" fill="#334155">{{ $bar['label'] }}</text>
                    @endforeach

                    <!-- Baseline Axis -->
                    <line
                        x1="{{ $report['readiness_svg']['plot_left'] }}"
                        y1="{{ $report['readiness_svg']['plot_bottom'] }}"
                        x2="{{ $report['readiness_svg']['plot_right'] }}"
                        y2="{{ $report['readiness_svg']['plot_bottom'] }}"
                        stroke="#475569"
                        stroke-width="1"
                    />
                </svg>
            </div>

            <div class="card-box">
                <div style="font-size: 9px; font-weight: 700; color: #0E4D82; margin-bottom: 4px;">
                    {{ __('curriculum_obe.modal.per_semester.charts.component_heading') }}
                </div>
                <svg viewBox="{{ $report['component_svg']['view_box'] }}" width="100%" height="185" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ __('curriculum_obe.modal.per_semester.charts.component_heading') }}">
                    @foreach ($report['component_svg']['rows'] as $row)
                        <text x="4" y="{{ $row['text_y'] }}" font-size="8.8" font-weight="600" fill="#18181B">{{ $row['label'] }}</text>
                        <rect x="{{ $row['bar_x'] }}" y="{{ $row['bar_y'] }}" width="{{ $row['track_width'] }}" height="14" fill="#E2E8F0" rx="3" />
                        <rect x="{{ $row['bar_x'] }}" y="{{ $row['bar_y'] }}" width="{{ $row['fill_width'] }}" height="14" fill="#0E4D82" rx="3" />
                        <text x="{{ $row['value_x'] }}" y="{{ $row['text_y'] }}" font-size="8.5" font-weight="700" fill="#18181B">{{ $row['display_label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </div>

        <!-- 10-Column Rincian per Semester Table -->
        <h3 class="sub-heading">{{ __('curriculum_obe.modal.per_semester.table_heading') }}</h3>
        @if (! empty($report['detail']['per_semester']['rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('curriculum_obe.modal.per_semester.col_semester') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_status') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_mk_mandatory') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_credits') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_mk_to_cpl') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_cpmk') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_cpmk_to_cpl') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_rps') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_eval_plan') }}</th>
                        <th>{{ __('curriculum_obe.modal.per_semester.col_readiness') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['detail']['per_semester']['rows'] as $sem)
                        <tr>
                            <td><strong>{{ $sem['semester_label'] }}</strong></td>
                            <td class="text-center">{{ $sem['status_label'] }}</td>
                            <td class="text-center num">{{ $sem['mk_summary'] }}</td>
                            <td class="text-center num">{{ $sem['total_sks'] }}</td>
                            <td class="text-center num">{{ $sem['mk_to_cpl_done'] }}/{{ $sem['mk_to_cpl_total'] }}</td>
                            <td class="text-center num">{{ $sem['cpmk_done'] }}/{{ $sem['cpmk_total'] }}</td>
                            <td class="text-center num">{{ $sem['cpmk_to_cpl_done'] }}/{{ $sem['cpmk_to_cpl_total'] }}</td>
                            <td class="text-center num">{{ $sem['rps_done'] }}/{{ $sem['rps_total'] }}</td>
                            <td class="text-center num">{{ $sem['eval_plan_done'] }}/{{ $sem['eval_plan_total'] }}</td>
                            <td class="text-center num"><strong>{{ $sem['readiness_label'] }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('curriculum_obe.modal.per_semester.empty_description') }}</div>
        @endif
        <p class="footnote">{{ $report['detail']['per_semester']['footnote'] }}</p>

        <!-- ====================================================================== -->
        <!-- SECTION 4: CAPAIAN CPL -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s4') }}</h2>
        <div class="notice-box">{{ $report['detail']['capaian_cpl']['notice_text'] }}</div>
        <div class="two-col-grid">
            <div class="card-box">
                @foreach ($report['detail']['capaian_cpl']['left_metrics'] as $metric)
                    <div class="kv-row">
                        <span>{{ $metric['label'] }}</span>
                        <strong class="num">{{ $metric['value'] }}</strong>
                    </div>
                @endforeach
            </div>
            <div class="card-box">
                @foreach ($report['detail']['capaian_cpl']['right_metrics'] as $metric)
                    <div class="kv-row">
                        <span>{{ $metric['label'] }}</span>
                        <strong class="num">{{ $metric['value'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
        @if (! empty($report['detail']['capaian_cpl']['cpl_rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 10%;">{{ __('curriculum_obe.modal.capaian_cpl.col_code') }}</th>
                        <th class="text-left">{{ __('curriculum_obe.modal.capaian_cpl.col_description') }}</th>
                        <th style="width: 10%;">{{ __('curriculum_obe.modal.capaian_cpl.col_mk_count') }}</th>
                        <th style="width: 10%;">{{ __('curriculum_obe.modal.capaian_cpl.col_target') }}</th>
                        <th style="width: 10%;">{{ __('curriculum_obe.modal.capaian_cpl.col_attainment') }}</th>
                        <th style="width: 11%;">{{ __('curriculum_obe.modal.capaian_cpl.col_students_passed') }}</th>
                        <th style="width: 12%;">{{ __('curriculum_obe.modal.capaian_cpl.col_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['detail']['capaian_cpl']['cpl_rows'] as $row)
                        <tr>
                            <td><strong>{{ $row['code'] }}</strong></td>
                            <td>{{ $row['description'] }}</td>
                            <td class="text-center num">{{ $row['mapped_mk_count'] }}</td>
                            <td class="text-center num">{{ $row['target_display'] }}</td>
                            <td class="text-center num"><strong>{{ $row['attainment_display'] }}</strong></td>
                            <td class="text-center num">{{ $row['students_passed_label'] }}</td>
                            <td class="text-center">{{ $row['status_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ $report['detail']['capaian_cpl']['empty_message'] }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 5: ANALISIS CAPAIAN CPL PER ANGKATAN -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s5') }}</h2>
        @if ($report['detail']['analisis_lengkap']['cohort_analysis']['has_data'])
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_cohort') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_students') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_avg') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_passed') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['detail']['analisis_lengkap']['cohort_analysis']['rows'] as $row)
                        <tr>
                            <td><strong>{{ $row['cohort'] }}</strong></td>
                            <td class="text-center num">{{ $row['students'] }}</td>
                            <td class="text-center num"><strong>{{ $row['avg_label'] }}</strong></td>
                            <td class="text-center num">{{ $row['passed_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ $report['detail']['analisis_lengkap']['cohort_analysis']['empty_message'] }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 6: CAKUPAN PENGUKURAN DAN CAPAIAN LULUSAN -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s6') }}</h2>
        @if (! empty($report['detail']['analisis_lengkap']['graduate_coverage']['rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_cohort') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_registered') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_active') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_graduated') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_exited') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_measured') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_coverage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['detail']['analisis_lengkap']['graduate_coverage']['rows'] as $row)
                        <tr>
                            <td><strong>{{ $row['cohort'] }}</strong></td>
                            <td class="text-center num">{{ $row['registered'] }}</td>
                            <td class="text-center num">{{ $row['active'] }}</td>
                            <td class="text-center num">{{ $row['graduated'] }}</td>
                            <td class="text-center num">{{ $row['exited'] }}</td>
                            <td class="text-center num">{{ $row['measured'] }}</td>
                            <td class="text-center num"><strong>{{ $row['coverage_label'] }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ $report['detail']['analisis_lengkap']['graduate_coverage']['empty_message'] }}</div>
        @endif
        <h3 class="sub-heading">{{ __('curriculum_obe.report.s6_graduate_cpl_heading') }}</h3>
        <p class="footnote">{{ $report['detail']['analisis_lengkap']['graduate_coverage']['graduate_cpl_note'] }}</p>

        <!-- ====================================================================== -->
        <!-- SECTION 7: TREN CAPAIAN CPL PER TAHUN -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s7') }}</h2>
        <div class="empty-box">{{ $report['detail']['analisis_lengkap']['yearly_trend']['empty_message'] }}</div>

        <!-- ====================================================================== -->
        <!-- SECTION 8: SEBARAN NILAI DAN KUALITAS ASESMEN -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s8') }}</h2>
        @if ($report['detail']['analisis_lengkap']['grade_distribution']['has_data'])
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('curriculum_obe.modal.analisis_lengkap.sec_4_col_range') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_4_col_count') }}</th>
                        <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_4_col_pct') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['detail']['analisis_lengkap']['grade_distribution']['buckets'] as $bucket)
                        <tr>
                            <td><strong>{{ $bucket['range'] }}</strong></td>
                            <td class="text-center num">{{ $bucket['count'] }}</td>
                            <td class="text-center num"><strong>{{ $bucket['pct_label'] }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ $report['detail']['analisis_lengkap']['grade_distribution']['empty_message'] }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 9: ANALISIS PENYEBAB PER CPMK -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s9') }}</h2>
        <div class="empty-box">{{ $report['detail']['analisis_lengkap']['cpmk_root_cause']['empty_message'] }}</div>

        <!-- ====================================================================== -->
        <!-- SECTION 10: MAHASISWA YANG PERLU REMEDIAL PER CPL -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s10') }}</h2>
        <div class="empty-box">{{ $report['detail']['analisis_lengkap']['remedial_students']['empty_message'] }}</div>

        <!-- ====================================================================== -->
        <!-- SECTION 11: PEMBANDING ANTAR PROGRAM STUDI -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s11') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th class="text-left">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_indicator') }}</th>
                    <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_current') }}</th>
                    <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_faculty_avg') }}</th>
                    <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_faculty_rank') }}</th>
                    <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_university_avg') }}</th>
                    <th>{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_university_rank') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['detail']['analisis_lengkap']['benchmark']['comparison_rows'] as $row)
                    <tr>
                        <td><strong>{{ $row['indicator'] }}</strong></td>
                        <td class="text-center num"><strong>{{ $row['current'] }}</strong></td>
                        <td class="text-center num">{{ $row['faculty_avg'] }}</td>
                        <td class="text-center num">{{ $row['faculty_rank'] }}</td>
                        <td class="text-center num">{{ $row['university_avg'] }}</td>
                        <td class="text-center num">{{ $row['university_rank'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 class="sub-heading">{{ __('curriculum_obe.report.s11_faculty_bars_heading') }}</h3>
        <div class="card-box" style="margin-bottom: 10px;">
            @foreach ($report['detail']['analisis_lengkap']['benchmark']['faculty_bars'] as $bar)
                <div class="bar-row">
                    <div class="bar-header">
                        <span style="{{ $bar['is_current'] ? 'font-weight: 700; color: #0E4D82;' : '' }}">{{ $bar['display_name'] }}</span>
                        <strong class="num">{{ $bar['score_label'] }}</strong>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill {{ $bar['is_current'] ? 'bar-fill-current' : '' }}" style="width: {{ $bar['bar_width'] }}%;"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- ====================================================================== -->
        <!-- SECTION 12: UKURAN TIDAK LANGSUNG + TRACER STUDY LULUSAN -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s12') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 28%;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_8_col_instrument') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('curriculum_obe.report.s12_col_source') }}</th>
                    <th style="width: 14%;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_8_col_status') }}</th>
                    <th class="text-left">{{ __('curriculum_obe.modal.analisis_lengkap.sec_8_col_detail') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['indirect_table_rows'] as $row)
                    <tr>
                        <td><strong>{{ $row['instrument'] }}</strong></td>
                        <td>{{ $row['source'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                        <td>{{ $row['detail'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 class="sub-heading">{{ $report['detail']['analisis_lengkap']['tracer_study']['heading'] }}</h3>
        <div class="two-col-grid">
            <div class="card-box">
                <div style="font-size: 9px; font-weight: 700; color: #0E4D82; margin-bottom: 6px;">
                    {{ __('curriculum_obe.report.s12_tracer_status_heading') }}
                </div>
                @foreach ($report['detail']['analisis_lengkap']['tracer_study']['status_bars'] as $statusBar)
                    <div class="bar-row">
                        <div class="bar-header">
                            <span>{{ $statusBar['label'] }}</span>
                            <span class="num">{{ $statusBar['count'] }} ({{ $statusBar['percentage_label'] }})</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill bar-fill-current" style="width: {{ $statusBar['bar_width'] }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card-box">
                <div style="font-size: 9px; font-weight: 700; color: #0E4D82; margin-bottom: 6px;">
                    {{ __('curriculum_obe.report.s12_tracer_alignment_heading') }}
                </div>
                <table class="report-table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th class="text-left">{{ __('curriculum_obe.report.s12_col_category') }}</th>
                            <th style="width: 20%;">{{ __('curriculum_obe.report.s12_col_count') }}</th>
                            <th style="width: 24%;">{{ __('curriculum_obe.report.s12_col_pct') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['detail']['analisis_lengkap']['tracer_study']['field_alignment'] as $alignRow)
                            <tr>
                                <td>{{ $alignRow['label'] }}</td>
                                <td class="text-center num">{{ $alignRow['count'] }}</td>
                                <td class="text-center num">{{ $alignRow['percentage_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ====================================================================== -->
        <!-- SECTION 13: CAPAIAN PL -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s13') }}</h2>
        <div class="two-col-grid">
            <div class="card-box">
                @foreach ($report['detail']['capaian_pl']['left_metrics'] as $metric)
                    <div class="kv-row">
                        <span>{{ $metric['label'] }}</span>
                        <strong class="num">{{ $metric['value'] }}</strong>
                    </div>
                @endforeach
            </div>
            <div class="card-box">
                @foreach ($report['detail']['capaian_pl']['right_metrics'] as $metric)
                    <div class="kv-row">
                        <span>{{ $metric['label'] }}</span>
                        <strong class="num">{{ $metric['value'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
        @if (! empty($report['detail']['capaian_pl']['pl_rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 10%;">{{ __('curriculum_obe.modal.capaian_pl.col_code') }}</th>
                        <th class="text-left">{{ __('curriculum_obe.modal.capaian_pl.col_name') }}</th>
                        <th style="width: 12%;">{{ __('curriculum_obe.modal.capaian_pl.col_mapped_cpl') }}</th>
                        <th style="width: 12%;">{{ __('curriculum_obe.modal.capaian_pl.col_target') }}</th>
                        <th style="width: 12%;">{{ __('curriculum_obe.modal.capaian_pl.col_attainment') }}</th>
                        <th style="width: 14%;">{{ __('curriculum_obe.modal.capaian_pl.col_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['detail']['capaian_pl']['pl_rows'] as $pl)
                        <tr>
                            <td><strong>{{ $pl['code'] }}</strong></td>
                            <td>{{ $pl['name'] }}</td>
                            <td class="text-center num">{{ $pl['mapped_cpl_count'] }}</td>
                            <td class="text-center num">{{ $pl['target_display'] }}</td>
                            <td class="text-center num"><strong>{{ $pl['attainment_display'] }}</strong></td>
                            <td class="text-center">{{ $pl['status_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ $report['detail']['capaian_pl']['empty_message'] }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 14: EVALUASI DAN RENCANA TINDAK LANJUT (10-COL WORKSHEET) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s14') }}</h2>
        <p class="footnote">{{ __('curriculum_obe.report.s14_intro') }}</p>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('curriculum_obe.report.s14_cols.no') }}</th>
                    <th class="text-left" style="width: 14%;">{{ __('curriculum_obe.report.s14_cols.item') }}</th>
                    <th style="width: 7%;">{{ __('curriculum_obe.report.s14_cols.target') }}</th>
                    <th style="width: 7%;">{{ __('curriculum_obe.report.s14_cols.attainment') }}</th>
                    <th class="text-left" style="width: 15%;">{{ __('curriculum_obe.report.s14_cols.root_cause') }}</th>
                    <th class="text-left" style="width: 17%;">{{ __('curriculum_obe.report.s14_cols.action_plan') }}</th>
                    <th class="text-left" style="width: 10%;">{{ __('curriculum_obe.report.s14_cols.pic') }}</th>
                    <th style="width: 8%;">{{ __('curriculum_obe.report.s14_cols.timeline') }}</th>
                    <th class="text-left" style="width: 9%;">{{ __('curriculum_obe.report.s14_cols.resources') }}</th>
                    <th class="text-left" style="width: 9%;">{{ __('curriculum_obe.report.s14_cols.status_notes') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['evaluation_worksheet_rows'] as $ws)
                    <tr>
                        <td class="text-center worksheet-cell">{{ $ws['no'] }}</td>
                        <td class="worksheet-cell">{{ $ws['item'] }}</td>
                        <td class="text-center worksheet-cell num">{{ $ws['target'] }}</td>
                        <td class="text-center worksheet-cell num">{{ $ws['attainment'] }}</td>
                        <td class="worksheet-cell">{{ $ws['root_cause'] }}</td>
                        <td class="worksheet-cell">{{ $ws['action_plan'] }}</td>
                        <td class="worksheet-cell">{{ $ws['pic'] }}</td>
                        <td class="text-center worksheet-cell">{{ $ws['timeline'] }}</td>
                        <td class="worksheet-cell">{{ $ws['resources'] }}</td>
                        <td class="worksheet-cell">{{ $ws['status_notes'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 15: LAMPIRAN PENDUKUNG (5 BULLETS + APPENDICES A..E) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('curriculum_obe.report.sections.s15') }}</h2>
        <ul class="bullet-list">
            @foreach ($report['appendix_bullets'] as $bullet)
                <li>{{ $bullet }}</li>
            @endforeach
        </ul>

        <!-- TOGGLEABLE APPENDICES A & B (CONTROLLED BY LIVE ALPINE CHECKBOX WITHOUT RELOAD) -->
        <div x-show="includeAppendicesAB">
            <!-- LAMPIRAN A -->
            <div class="page-break">
                <h2 class="section-heading">{{ __('curriculum_obe.report.appendices.heading_a') }}</h2>
                @if ($report['appendices']['a']['has_data'])
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_cpl') }}</th>
                                <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_description') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_students') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_avg') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_min') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_max') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_passed') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['appendices']['a']['summary_rows'] as $row)
                                <tr>
                                    <td><strong>{{ $row['code'] }}</strong></td>
                                    <td>{{ $row['description'] }}</td>
                                    <td class="text-center num">{{ $row['student_count'] }}</td>
                                    <td class="text-center num"><strong>{{ $row['avg_score'] }}</strong></td>
                                    <td class="text-center num">{{ $row['min_score'] }}</td>
                                    <td class="text-center num">{{ $row['max_score'] }}</td>
                                    <td class="text-center num">{{ $row['passed_label'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if (! empty($report['appendices']['a']['student_matrix_rows']))
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_nim') }}</th>
                                    <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_student_name') }}</th>
                                    <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_cohort') }}</th>
                                    @foreach ($report['appendices']['a']['student_matrix_headers'] as $hdr)
                                        <th>{{ $hdr }}</th>
                                    @endforeach
                                    <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_avg') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['appendices']['a']['student_matrix_rows'] as $stu)
                                    <tr>
                                        <td class="num">{{ $stu['nim'] }}</td>
                                        <td><strong>{{ $stu['name'] }}</strong></td>
                                        <td class="text-center">{{ $stu['cohort'] }}</td>
                                        @foreach ($stu['scores'] as $sc)
                                            <td class="text-center num">{{ $sc }}</td>
                                        @endforeach
                                        <td class="text-center num"><strong>{{ $stu['average'] }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @else
                    <div class="empty-box">{{ $report['appendices']['a']['empty_message'] }}</div>
                @endif
            </div>

            <!-- LAMPIRAN B -->
            <div>
                <h2 class="section-heading">{{ __('curriculum_obe.report.appendices.heading_b') }}</h2>
                @if ($report['appendices']['b']['has_data'])
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_course_code') }}</th>
                                <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_course_name') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_class_name') }}</th>
                                <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_period') }}</th>
                                <th>{{ __('curriculum_obe.modal.pengukuran_cpl.col_cpmk_count') }}</th>
                                <th class="text-left">{{ __('curriculum_obe.modal.pengukuran_cpl.col_cpl_codes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['appendices']['b']['source_courses'] as $src)
                                <tr>
                                    <td><strong>{{ $src['course_code'] }}</strong></td>
                                    <td>{{ $src['course_name'] }}</td>
                                    <td class="text-center">{{ $src['class_name'] }}</td>
                                    <td>{{ $src['period_name'] }}</td>
                                    <td class="text-center num">{{ $src['cpmk_count'] }}</td>
                                    <td>{{ $src['cpl_codes'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ $report['appendices']['b']['empty_message'] }}</div>
                @endif
            </div>
        </div>

        <!-- LAMPIRAN C: DAFTAR PL DAN CPL -->
        <div class="page-break">
            <h2 class="section-heading">{{ __('curriculum_obe.report.appendices.heading_c') }}</h2>

            <h3 class="sub-heading">{{ __('curriculum_obe.report.appendices.pl_subheading') }}</h3>
            @if (! empty($report['appendices']['c']['pl_list']))
                <table class="report-table">
                    <thead>
                        <tr>
                            <th class="text-left" style="width: 12%;">{{ __('curriculum_obe.report.appendices.col_code') }}</th>
                            <th class="text-left" style="width: 28%;">{{ __('curriculum_obe.report.appendices.col_name') }}</th>
                            <th class="text-left">{{ __('curriculum_obe.report.appendices.col_desc') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['appendices']['c']['pl_list'] as $pl)
                            <tr>
                                <td><strong>{{ $pl['code'] }}</strong></td>
                                <td>{{ $pl['name'] }}</td>
                                <td>{{ $pl['description'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-box">{{ __('curriculum_obe.report.appendices.pl_empty') }}</div>
            @endif

            <h3 class="sub-heading">{{ __('curriculum_obe.report.appendices.cpl_subheading') }}</h3>
            @if (! empty($report['appendices']['c']['cpl_list']))
                <table class="report-table">
                    <thead>
                        <tr>
                            <th class="text-left" style="width: 12%;">{{ __('curriculum_obe.report.appendices.col_code') }}</th>
                            <th class="text-left" style="width: 44%;">{{ __('curriculum_obe.report.appendices.col_desc') }}</th>
                            <th class="text-left" style="width: 44%;">{{ __('curriculum_obe.report.appendices.col_desc_en') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['appendices']['c']['cpl_list'] as $cpl)
                            <tr>
                                <td><strong>{{ $cpl['code'] }}</strong></td>
                                <td>{{ $cpl['description_id'] }}</td>
                                <td>{{ $cpl['description_en'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-box">{{ __('curriculum_obe.report.appendices.cpl_empty') }}</div>
            @endif
        </div>

        <!-- LAMPIRAN D: DAFTAR MATA KULIAH AKTIF DALAM KURIKULUM -->
        <div>
            <h2 class="section-heading">{{ __('curriculum_obe.report.appendices.heading_d') }}</h2>
            @if (! empty($report['appendices']['d']['courses']))
                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">{{ __('curriculum_obe.report.appendices.col_no') }}</th>
                            <th style="width: 6%;">{{ __('curriculum_obe.report.appendices.col_semester') }}</th>
                            <th class="text-left" style="width: 12%;">{{ __('curriculum_obe.report.appendices.col_code') }}</th>
                            <th class="text-left">{{ __('curriculum_obe.report.appendices.col_name') }}</th>
                            <th style="width: 6%;">{{ __('curriculum_obe.report.appendices.col_sks') }}</th>
                            <th style="width: 9%;">{{ __('curriculum_obe.report.appendices.col_type') }}</th>
                            <th style="width: 7%;">{{ __('curriculum_obe.report.appendices.col_cpl_mapped') }}</th>
                            <th style="width: 8%;">{{ __('curriculum_obe.report.appendices.col_cpmk_count') }}</th>
                            <th style="width: 8%;">{{ __('curriculum_obe.report.appendices.col_rps') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['appendices']['d']['courses'] as $mk)
                            <tr>
                                <td class="text-center num">{{ $mk['no'] }}</td>
                                <td class="text-center num">{{ $mk['semester'] }}</td>
                                <td><strong>{{ $mk['code'] }}</strong></td>
                                <td>{{ $mk['name'] }}</td>
                                <td class="text-center num">{{ $mk['sks'] }}</td>
                                <td class="text-center">{{ $mk['type'] }}</td>
                                <td class="text-center num">{{ $mk['cpl_count'] }}</td>
                                <td class="text-center num">{{ $mk['cpmk_count'] }}</td>
                                <td class="text-center">{{ $mk['has_rps'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-box">{{ __('curriculum_obe.report.appendices.courses_empty') }}</div>
            @endif
        </div>

        <!-- LAMPIRAN E: METODOLOGI SKORING DAN TAHAP KESIAPAN OBE -->
        <div>
            <h2 class="section-heading">{{ __('curriculum_obe.report.appendices.heading_e') }}</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 18%;">{{ __('curriculum_obe.report.appendices.col_component') }}</th>
                        <th style="width: 14%;">{{ __('curriculum_obe.report.appendices.col_weight') }}</th>
                        <th class="text-left">{{ __('curriculum_obe.report.appendices.col_indicators') }}</th>
                        <th style="width: 12%;">{{ __('curriculum_obe.report.appendices.col_current') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['appendices']['e']['methodology_rows'] as $mrow)
                        <tr>
                            <td><strong>{{ $mrow['component'] }}</strong></td>
                            <td class="text-center">{{ $mrow['weight'] }}</td>
                            <td>{{ $mrow['indicators'] }}</td>
                            <td class="text-center num"><strong>{{ $mrow['current'] }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 20%;">{{ __('curriculum_obe.report.appendices.col_stage') }}</th>
                        <th class="text-left">{{ __('curriculum_obe.report.appendices.col_criteria') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['appendices']['e']['stage_legend'] as $leg)
                        <tr>
                            <td><strong>{{ $leg['stage'] }}</strong></td>
                            <td>{{ $leg['criteria'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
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
