<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} — {{ $report['period_code'] }}</title>
    <!-- Formal A4 Landscape Laporan Kesiapan Persiapan KRS (/academic/monitoring-krscetak); logic-free Blade -->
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
            font-size: 9.2px;
            line-height: 1.4;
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
            font-size: 10px;
            color: #52525B;
        }

        .sheet {
            max-width: 285mm;
            margin: 0 auto 14px auto;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            padding: 15px 17px;
        }

        .kop-banner {
            background: #0E4D82;
            color: #FFFFFF;
            padding: 11px 15px;
            margin-bottom: 11px;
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
            width: 42px;
            height: 42px;
            object-fit: contain;
            background: #FFFFFF;
            border-radius: 4px;
            padding: 2px;
        }

        .kop-inst {
            font-size: 13px;
            font-weight: 700;
            margin: 0;
        }

        .kop-meta {
            font-size: 8.8px;
            color: rgba(255, 255, 255, 0.88);
            margin: 2px 0 0 0;
        }

        .kop-badge {
            background: #FFFFFF;
            color: #0E4D82;
            font-size: 9.4px;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 4px;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }

        .report-main-title {
            font-size: 14.5px;
            font-weight: 700;
            margin: 0 0 2px 0;
            color: #18181B;
        }

        .report-subtitle {
            font-size: 10.4px;
            color: #52525B;
            margin: 0 0 8px 0;
            font-weight: 600;
        }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 11px;
        }

        .meta-strip td {
            border: 1px solid #18181B;
            padding: 4px 7px;
            font-size: 8.6px;
        }

        .meta-label {
            font-weight: 700;
            background: #F4F4F5;
            white-space: nowrap;
        }

        .section-heading {
            font-size: 10.8px;
            font-weight: 700;
            color: #0E4D82;
            border-bottom: 2px solid #0E4D82;
            padding-bottom: 3px;
            margin: 13px 0 7px 0;
            break-after: avoid;
        }

        .sub-heading {
            font-size: 9.5px;
            font-weight: 700;
            color: #0E4D82;
            margin: 9px 0 5px 0;
            break-after: avoid;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 9px;
        }

        .kpi-box {
            border: 1px solid #18181B;
            padding: 7px 9px;
            background: #FFFFFF;
            break-inside: avoid;
        }

        .kpi-title {
            font-size: 8.1px;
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

        .bullet-list {
            margin: 0 0 8px 0;
            padding-left: 16px;
            font-size: 8.9px;
        }

        .bullet-list li {
            margin-bottom: 3px;
        }

        .empty-box {
            border: 1px dashed #CBD5E1;
            background: #FAFAFA;
            padding: 8px 10px;
            margin-bottom: 8px;
            font-size: 8.8px;
            color: #52525B;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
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
            padding: 3.5px 4.5px;
            font-size: 8.1px;
            vertical-align: top;
        }

        .report-table.wide-table th,
        .report-table.wide-table td {
            padding: 3px 3.5px;
            font-size: 7.7px;
        }

        .report-table thead th {
            background: #0E4D82;
            color: #FFFFFF;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .faculty-banner-row td {
            background: #F1F5F9;
            font-weight: 700;
            color: #1E293B;
            font-size: 8.2px;
            letter-spacing: 0.01em;
        }

        .tone-success {
            color: #15803D;
            font-weight: 700;
        }

        .tone-warning {
            color: #B45309;
            font-weight: 700;
        }

        .tone-danger {
            color: #DC2626;
            font-weight: 700;
        }

        .tone-gray {
            color: #52525B;
            font-weight: 600;
        }

        .pill {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7.4px;
            font-weight: 700;
            white-space: nowrap;
        }

        .pill-success {
            background: #DCFCE7;
            color: #166534;
            border: 1px solid #86EFAC;
        }

        .pill-warning {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FCD34D;
        }

        .pill-danger {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FCA5A5;
        }

        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .num { font-variant-numeric: tabular-nums; }
        .nowrap { white-space: nowrap; }

        .footnote {
            margin: 4px 0 8px 0;
            font-size: 8.1px;
            color: #52525B;
            font-style: italic;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        .report-footer {
            margin-top: 14px;
            border-top: 1px solid #18181B;
            padding-top: 6px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            font-size: 8.3px;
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
                {{ __('krs_preparation.report.back_to_monitoring') }}
            </a>

            <button type="button" class="btn-print" onclick="window.print()">
                {{ __('krs_preparation.report.print_button') }}
            </button>

            <label class="appendix-checkbox-label">
                <input type="checkbox" x-model="includeAppendices" checked>
                <span>{{ __('krs_preparation.report.include_appendices_checkbox') }}</span>
            </label>
        </div>

        <span class="toolbar-helper">{{ __('krs_preparation.report.landscape_helper') }}</span>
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
            <div class="kop-badge">{{ __('krs_preparation.report.kop_badge') }}</div>
        </div>

        <h1 class="report-main-title">{{ $report['title'] }}</h1>
        <p class="report-subtitle">{{ $report['subtitle'] }}</p>

        <!-- 4-Item Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('krs_preparation.report.meta.period') }}</td>
                <td>{{ $report['period_code'] }}</td>
                <td class="meta-label">{{ __('krs_preparation.report.meta.prodi_count') }}</td>
                <td class="num">{{ $report['prodi_count_label'] }}</td>
                <td class="meta-label">{{ __('krs_preparation.report.meta.data_state') }}</td>
                <td>{{ $report['data_timestamp'] }}</td>
                <td class="meta-label">{{ __('krs_preparation.report.meta.printed_at') }}</td>
                <td class="num">{{ $report['printed_at'] }}</td>
            </tr>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 1: RINGKASAN EKSEKUTIF -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('krs_preparation.report.sections.s1') }}</h2>
        <div class="kpi-grid">
            @foreach ($report['kpi_boxes'] as $box)
                <div class="kpi-box" style="border-top: 3px solid {{ $box['accent'] }};">
                    <div class="kpi-title">{{ $box['label'] }}</div>
                    <div class="kpi-value" style="color: {{ $box['accent'] }};">{{ $box['value'] }}</div>
                </div>
            @endforeach
        </div>

        <h3 class="sub-heading">{{ __('krs_preparation.summary_modal.conditions_report_heading') }}</h3>
        <ul class="bullet-list">
            @foreach ($report['conditions'] as $cond)
                <li>{{ $cond }}</li>
            @endforeach
        </ul>

        <h3 class="sub-heading">{{ $report['attention_heading'] }}</h3>
        @if (! empty($report['attention_items']))
            <ul class="bullet-list">
                @foreach ($report['attention_items'] as $attn)
                    <li>{{ $attn }}</li>
                @endforeach
            </ul>
        @else
            <div class="empty-box">{{ $report['attention_empty'] }}</div>
        @endif

        <h3 class="sub-heading">{{ __('krs_preparation.summary_modal.recommendations_report_heading') }}</h3>
        @if (! empty($report['recommendations']))
            <ul class="bullet-list">
                @foreach ($report['recommendations'] as $rec)
                    <li>{{ $rec }}</li>
                @endforeach
            </ul>
        @else
            <div class="empty-box">{{ $report['recommendations_empty'] }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 2: REKAP KESIAPAN KRS PER PROGRAM STUDI (14 LEAF COLS) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('krs_preparation.report.sections.s2') }}</h2>
        @if (! empty($report['section2_groups']))
            <table class="report-table wide-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="text-left" style="width: 17%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                        <th colspan="2">{{ __('krs_preparation.report.cols.classes') }}</th>
                        <th colspan="3">{{ __('krs_preparation.report.cols.krs_open_setting') }}</th>
                        <th rowspan="2">{{ __('krs_preparation.report.cols.akm') }}</th>
                        <th rowspan="2">{{ __('krs_preparation.report.cols.payment_compliant') }}</th>
                        <th rowspan="2">{{ __('krs_preparation.report.cols.advisor') }}</th>
                        <th colspan="3">{{ __('krs_preparation.report.cols.krs_status') }}</th>
                        <th rowspan="2">{{ __('krs_preparation.report.cols.readiness') }}</th>
                        <th rowspan="2">{{ __('krs_preparation.report.cols.conclusion') }}</th>
                    </tr>
                    <tr>
                        <th>{{ __('krs_preparation.report.cols.curr') }}</th>
                        <th>{{ __('krs_preparation.report.cols.prev') }}</th>
                        <th>{{ __('krs_preparation.report.cols.status') }}</th>
                        <th>{{ __('krs_preparation.report.cols.start') }}</th>
                        <th>{{ __('krs_preparation.report.cols.end') }}</th>
                        <th>{{ __('krs_preparation.report.cols.filled') }}</th>
                        <th>{{ __('krs_preparation.report.cols.submitted') }}</th>
                        <th>{{ __('krs_preparation.report.cols.approved') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['section2_groups'] as $group)
                        <tr class="faculty-banner-row">
                            <td colspan="14">{{ $group['faculty'] }}</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                <td class="text-center num">{{ $row['curr_classes'] }}</td>
                                <td class="text-center num">{{ $row['prev_classes'] }}</td>
                                <td class="text-center">
                                    <span class="pill pill-{{ $row['krs_status_tone'] }}">{{ $row['krs_status_label'] }}</span>
                                </td>
                                <td class="text-center nowrap">{{ $row['krs_start_date'] }}</td>
                                <td class="text-center nowrap">{{ $row['krs_end_date'] }}</td>
                                <td class="text-center num">{{ $row['akm_total'] }}</td>
                                <td class="text-center num tone-{{ $row['payment_tone'] }}">{{ $row['payment_pct_label'] }}</td>
                                <td class="text-center num tone-{{ $row['advisor_tone'] }}">{{ $row['advisor_pct_label'] }}</td>
                                <td class="text-center num">{{ $row['krs_filled'] }}</td>
                                <td class="text-center num">{{ $row['krs_submitted'] }}</td>
                                <td class="text-center num">{{ $row['krs_approved'] }}</td>
                                <td class="text-center num tone-{{ $row['readiness_tone'] }}">{{ $row['readiness_label'] }}</td>
                                <td class="text-center">
                                    <span class="pill pill-{{ $row['conclusion_color'] }}">{{ $row['conclusion_label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('krs_preparation.report.empty_rows') }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 3: HAL YANG PERLU DIKERJAKAN (3 COLS) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('krs_preparation.report.sections.s3') }}</h2>
        @if (! empty($report['section3_groups']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 24%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                        <th style="width: 14%;">{{ __('krs_preparation.report.cols.conclusion') }}</th>
                        <th class="text-left" style="width: 62%;">{{ __('krs_preparation.report.cols.todo_list') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['section3_groups'] as $group)
                        <tr class="faculty-banner-row">
                            <td colspan="3">{{ $group['faculty'] }}</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                <td class="text-center">
                                    <span class="pill pill-{{ $row['conclusion_color'] }}">{{ $row['conclusion_label'] }}</span>
                                </td>
                                <td class="text-left {{ $row['has_todos'] ? '' : 'tone-success' }}">{{ $row['todo_summary'] }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('krs_preparation.report.empty_rows') }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 4: LAMPIRAN PENDUKUNG -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('krs_preparation.report.sections.s4') }}</h2>
        <p style="margin: 0 0 4px 0; font-size: 8.9px;">{{ __('krs_preparation.report.sections.s4_intro') }}</p>
        <ul class="bullet-list">
            <li>{{ __('krs_preparation.report.sections.s4_bullet_a') }}</li>
            <li>{{ __('krs_preparation.report.sections.s4_bullet_b') }}</li>
        </ul>

        <!-- ====================================================================== -->
        <!-- APPENDICES A (A1..A5) & B (LIVE ALPINE TOGGLE x-show="includeAppendices") -->
        <!-- ====================================================================== -->
        <div x-show="includeAppendices">
            <div class="page-break">
                <h2 class="section-heading">{{ __('krs_preparation.report.sections.appendix_a') }}</h2>

                <!-- A1. INDIKATOR KESIAPAN (14 LEAF COLS) -->
                <h3 class="sub-heading">{{ __('krs_preparation.report.sections.a1') }}</h3>
                @if (! empty($report['a1_groups']))
                    <table class="report-table wide-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-left" style="width: 15%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                                <th colspan="5">{{ __('krs_preparation.modal.kesiapan.group_preparation') }}</th>
                                <th colspan="4">{{ __('krs_preparation.modal.kesiapan.group_advising') }}</th>
                                <th colspan="4">{{ __('krs_preparation.modal.kesiapan.group_execution') }}</th>
                            </tr>
                            <tr>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_krs_open') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_classes_vs_prev') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_payment_rule') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_curriculum_match') }}</th>
                                <th>{{ __('krs_preparation.report.cols.score') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_active_has_akm') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_has_advisor') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_class_has_lecturer') }}</th>
                                <th>{{ __('krs_preparation.report.cols.score') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_krs_filled') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_krs_submitted') }}</th>
                                <th>{{ __('krs_preparation.modal.kesiapan.ind_krs_approved') }}</th>
                                <th>{{ __('krs_preparation.report.cols.score') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['a1_groups'] as $group)
                                <tr class="faculty-banner-row">
                                    <td colspan="14">{{ $group['faculty'] }}</td>
                                </tr>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                        @foreach ($row['cells'] as $cell)
                                            <td class="text-center num tone-{{ $cell['tone'] }}" style="{{ $cell['bold'] ? 'background: #F8FAFC;' : '' }}">
                                                {{ $cell['label'] }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('krs_preparation.report.empty_rows') }}</div>
                @endif

                <!-- A2. ALUR MAHASISWA MENUJU KRS DISETUJUI (7 COLS) -->
                <h3 class="sub-heading">{{ __('krs_preparation.report.sections.a2') }}</h3>
                @if (! empty($report['a2_groups']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left" style="width: 22%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                                <th style="width: 13%;">{{ __('krs_preparation.modal.mahasiswa.step_akm') }}</th>
                                <th style="width: 13%;">{{ __('krs_preparation.modal.mahasiswa.step_advisor') }}</th>
                                <th style="width: 13%;">{{ __('krs_preparation.modal.mahasiswa.step_payment') }}</th>
                                <th style="width: 13%;">{{ __('krs_preparation.modal.mahasiswa.step_filled') }}</th>
                                <th style="width: 13%;">{{ __('krs_preparation.modal.mahasiswa.step_submitted') }}</th>
                                <th style="width: 13%;">{{ __('krs_preparation.modal.mahasiswa.step_approved') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['a2_groups'] as $group)
                                <tr class="faculty-banner-row">
                                    <td colspan="7">{{ $group['faculty'] }}</td>
                                </tr>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                        @foreach ($row['steps'] as $st)
                                            <td class="text-center num tone-{{ $st['tone'] }}">{{ $st['display'] }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('krs_preparation.report.empty_rows') }}</div>
                @endif

                <!-- A3. MAHASISWA, DOSEN PA, DAN CEKAL (13 LEAF COLS) -->
                <h3 class="sub-heading">{{ __('krs_preparation.report.sections.a3') }}</h3>
                @if (! empty($report['a3_groups']))
                    <table class="report-table wide-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-left" style="width: 17%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                                <th rowspan="2">{{ __('krs_preparation.report.cols.akm_status') }}</th>
                                <th rowspan="2">{{ __('krs_preparation.report.cols.active_without_akm') }}</th>
                                <th colspan="3">{{ __('krs_preparation.report.cols.advisor') }}</th>
                                <th colspan="2">{{ __('krs_preparation.report.cols.blocked') }}</th>
                                <th colspan="3">{{ __('krs_preparation.report.cols.akm') }}</th>
                                <th colspan="2">{{ __('krs_preparation.report.cols.unpaid_rule') }}</th>
                            </tr>
                            <tr>
                                <th>{{ __('krs_preparation.report.cols.count') }}</th>
                                <th>{{ __('krs_preparation.report.cols.avg_students') }}</th>
                                <th>{{ __('krs_preparation.report.cols.max_load') }}</th>
                                <th>{{ __('krs_preparation.report.cols.finance') }}</th>
                                <th>{{ __('krs_preparation.report.cols.academic') }}</th>
                                <th>{{ __('krs_preparation.report.cols.prev') }}</th>
                                <th>{{ __('krs_preparation.report.cols.curr') }}</th>
                                <th>{{ __('krs_preparation.report.cols.ratio') }}</th>
                                <th>{{ __('krs_preparation.report.cols.prev') }}</th>
                                <th>{{ __('krs_preparation.report.cols.curr') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['a3_groups'] as $group)
                                <tr class="faculty-banner-row">
                                    <td colspan="13">{{ $group['faculty'] }}</td>
                                </tr>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                        <td class="text-center nowrap num">{{ $row['akm_status_compact'] }}</td>
                                        <td class="text-center num {{ $row['active_without_akm'] > 0 ? 'tone-danger' : '' }}">{{ $row['active_without_akm'] }}</td>
                                        <td class="text-center num">{{ $row['advisor_count'] }}</td>
                                        <td class="text-center num">{{ $row['advisor_avg'] }}</td>
                                        <td class="text-center num">{{ $row['advisor_max'] }}</td>
                                        <td class="text-center num {{ $row['blocked_finance'] > 0 ? 'tone-danger' : '' }}">{{ $row['blocked_finance'] }}</td>
                                        <td class="text-center num {{ $row['blocked_academic'] > 0 ? 'tone-danger' : '' }}">{{ $row['blocked_academic'] }}</td>
                                        <td class="text-center num">{{ $row['prev_akm'] }}</td>
                                        <td class="text-center num">{{ $row['curr_akm'] }}</td>
                                        <td class="text-center num tone-{{ $row['akm_ratio_tone'] }}">{{ $row['akm_ratio_label'] }}</td>
                                        <td class="text-center num">{{ $row['prev_unpaid'] }}</td>
                                        <td class="text-center num {{ $row['unpaid_increased'] ? 'tone-danger' : '' }}">{{ $row['curr_unpaid'] }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('krs_preparation.report.empty_rows') }}</div>
                @endif

                <!-- A4. KELAS DAN KURIKULUM (11 LEAF COLS) -->
                <h3 class="sub-heading">{{ __('krs_preparation.report.sections.a4') }}</h3>
                @if (! empty($report['a4_groups']))
                    <table class="report-table wide-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-left" style="width: 17%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                                <th colspan="5">{{ __('krs_preparation.report.cols.classes') }}</th>
                                <th colspan="3">{{ __('krs_preparation.report.cols.curriculum') }}</th>
                                <th colspan="2">{{ __('krs_preparation.report.cols.study_system') }}</th>
                            </tr>
                            <tr>
                                <th>{{ __('krs_preparation.report.cols.prev_curr') }}</th>
                                <th>{{ __('krs_preparation.report.cols.without_lecturer') }}</th>
                                <th>{{ __('krs_preparation.report.cols.capacity') }}</th>
                                <th>{{ __('krs_preparation.report.cols.akm') }}</th>
                                <th>{{ __('krs_preparation.report.cols.full') }}</th>
                                <th>{{ __('krs_preparation.report.cols.class_label') }}</th>
                                <th>{{ __('krs_preparation.report.cols.advised_students') }}</th>
                                <th>{{ __('krs_preparation.report.cols.students_no_class') }}</th>
                                <th>{{ __('krs_preparation.report.cols.class_label') }}</th>
                                <th>{{ __('krs_preparation.report.cols.students_no_class') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['a4_groups'] as $group)
                                <tr class="faculty-banner-row">
                                    <td colspan="11">{{ $group['faculty'] }}</td>
                                </tr>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                        <td class="text-center nowrap num">{{ $row['classes_prev_curr'] }}</td>
                                        <td class="text-center num {{ $row['without_lecturer'] > 0 ? 'tone-danger' : '' }}">{{ $row['without_lecturer'] }}</td>
                                        <td class="text-center num">{{ $row['capacity'] }}</td>
                                        <td class="text-center num">{{ $row['akm'] }}</td>
                                        <td class="text-center num">{{ $row['full_classes'] }}</td>
                                        <td class="text-center">{{ $row['class_curricula'] }}</td>
                                        <td class="text-center">{{ $row['advised_curricula'] }}</td>
                                        <td class="text-center {{ $row['has_unmatched_curricula'] ? 'tone-danger' : '' }}">{{ $row['unmatched_curricula'] }}</td>
                                        <td class="text-left">{{ $row['class_systems'] }}</td>
                                        <td class="text-left {{ $row['has_unmatched_systems'] ? 'tone-danger' : '' }}">{{ $row['unmatched_systems'] }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('krs_preparation.report.empty_rows') }}</div>
                @endif

                <!-- A5. TINDAKAN YANG DIBUTUHKAN (4 COLS) -->
                <h3 class="sub-heading">{{ __('krs_preparation.report.sections.a5') }}</h3>
                @if (! empty($report['a5_groups']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left" style="width: 22%;">{{ __('krs_preparation.report.cols.prodi') }}</th>
                                <th style="width: 5%;">{{ __('krs_preparation.report.cols.no') }}</th>
                                <th class="text-left" style="width: 25%;">{{ __('krs_preparation.report.cols.action') }}</th>
                                <th class="text-left" style="width: 48%;">{{ __('krs_preparation.report.cols.description') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['a5_groups'] as $group)
                                <tr class="faculty-banner-row">
                                    <td colspan="4">{{ $group['faculty'] }}</td>
                                </tr>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td class="text-left">
                                            @if ($row['show_prodi_name'])
                                                <strong>{{ $row['prodi_label'] }}</strong>
                                            @endif
                                        </td>
                                        <td class="text-center num">{{ $row['number'] }}</td>
                                        <td class="text-left"><strong>{{ $row['title'] }}</strong></td>
                                        <td class="text-left">{{ $row['description'] }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('krs_preparation.report.a5_empty') }}</div>
                @endif
                <p class="footnote">{{ __('krs_preparation.report.a5_footer_note') }}</p>
            </div>

            <!-- LAMPIRAN B: CARA MEMBACA LAPORAN (4 BULLETS) -->
            <div>
                <h2 class="section-heading">{{ __('krs_preparation.report.sections.appendix_b') }}</h2>
                <ul class="bullet-list">
                    @foreach ($report['appendix_b_bullets'] as $bullet)
                        <li>{{ $bullet }}</li>
                    @endforeach
                </ul>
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
