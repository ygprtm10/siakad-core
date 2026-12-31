<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} — {{ $report['period_code'] }}</title>
    <!-- Formal A4 Landscape Laporan Proyeksi Kelas (/academic/proyeksikelascetak); logic-free Blade -->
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
            grid-template-columns: repeat(6, minmax(0, 1fr));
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
            font-size: 8px;
            font-weight: 600;
            color: #3F3F46;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 12.8px;
            font-weight: 700;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .bullet-list,
        .ordered-list {
            margin: 0 0 8px 0;
            padding-left: 17px;
            font-size: 8.9px;
        }

        .bullet-list li,
        .ordered-list li {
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

        .warning-note {
            margin: 4px 0 8px 0;
            padding: 5px 8px;
            border-left: 3px solid #D97706;
            background: #FFFBEB;
            color: #92400E;
            font-size: 8.5px;
            font-weight: 600;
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
            font-size: 8.2px;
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
        }

        .tone-success { color: #15803D; font-weight: 700; }
        .tone-warning { color: #B45309; font-weight: 700; }
        .tone-danger { color: #DC2626; font-weight: 700; }
        .tone-normal { color: #18181B; font-weight: 600; }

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
    <!-- Screen-only Toolbar -->
    <div class="screen-toolbar">
        <div class="toolbar-group">
            <a href="{{ $report['back_url'] }}" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                {{ __('class_projection.report.back_to_projection') }}
            </a>

            <button type="button" class="btn-print" onclick="window.print()">
                {{ __('class_projection.report.print_button') }}
            </button>

            <label class="appendix-checkbox-label">
                <input type="checkbox" x-model="includeAppendices" checked>
                <span>{{ __('class_projection.report.include_appendices_checkbox') }}</span>
            </label>
        </div>

        <span class="toolbar-helper">{{ __('class_projection.report.landscape_helper') }}</span>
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
            <div class="kop-badge">{{ __('class_projection.report.kop_badge') }}</div>
        </div>

        <h1 class="report-main-title">{{ $report['title'] }}</h1>
        <p class="report-subtitle">{{ $report['subtitle'] }}</p>

        <!-- Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('class_projection.report.meta.scope') }}</td>
                <td>{{ $report['scope_label'] }}</td>
                <td class="meta-label">{{ __('class_projection.report.meta.data_state') }}</td>
                <td>{{ $report['data_timestamp'] }}</td>
                <td class="meta-label">{{ __('class_projection.report.meta.printed_at') }}</td>
                <td class="num">{{ $report['printed_at'] }}</td>
            </tr>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 1: RINGKASAN EKSEKUTIF -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('class_projection.report.sections.s1') }}</h2>
        <div class="kpi-grid">
            @foreach ($report['kpi_boxes'] as $box)
                <div class="kpi-box" style="border-top: 3px solid {{ $box['accent'] }};">
                    <div class="kpi-title">{{ $box['label'] }}</div>
                    <div class="kpi-value" style="color: {{ $box['accent'] }};">{{ $box['value'] }}</div>
                </div>
            @endforeach
        </div>

        <h3 class="sub-heading">{{ __('class_projection.summary_modal.conditions_report_heading') }}</h3>
        <ul class="bullet-list">
            @foreach ($report['conditions'] as $cond)
                <li>{{ $cond }}</li>
            @endforeach
        </ul>

        <h3 class="sub-heading">{{ $report['shortage_heading'] }}</h3>
        @if (! empty($report['shortage_courses']))
            <ol class="ordered-list">
                @foreach ($report['shortage_courses'] as $sc)
                    <li>{{ $sc }}</li>
                @endforeach
            </ol>
        @else
            <div class="empty-box">{{ $report['shortage_empty'] }}</div>
        @endif

        <h3 class="sub-heading">{{ __('class_projection.summary_modal.recommendations_report_heading') }}</h3>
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
        <!-- SECTION 2: KESIAPAN KRS MAHASISWA (EXACT 7 ROWS) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('class_projection.report.sections.s2') }}</h2>
        <table class="report-table" style="width: 55%;">
            <thead>
                <tr>
                    <th class="text-left" style="width: 68%;">{{ __('class_projection.report.s2_cols.label') }}</th>
                    <th class="text-right" style="width: 32%;">{{ __('class_projection.report.s2_cols.students') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['section2_rows'] as $row)
                    <tr>
                        <td class="text-left">{{ $row['label'] }}</td>
                        <td class="text-right num tone-{{ $row['tone'] }}">{{ $row['value'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- ====================================================================== -->
        <!-- SECTION 3: SETTING KRS PER PROGRAM STUDI (5 COLS FACULTY-GROUPED) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('class_projection.report.sections.s3') }}</h2>
        @if (! empty($report['section3_groups']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 32%;">{{ __('class_projection.readiness.col_prodi') }}</th>
                        <th style="width: 12%;">{{ __('class_projection.readiness.col_students') }}</th>
                        <th style="width: 14%;">{{ __('class_projection.readiness.col_krs_setting') }}</th>
                        <th class="text-left" style="width: 21%;">{{ __('class_projection.readiness.col_krs_dates') }}</th>
                        <th class="text-left" style="width: 21%;">{{ __('class_projection.readiness.col_krs_validation') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['section3_groups'] as $group)
                        <tr class="faculty-banner-row">
                            <td colspan="5">{{ $group['faculty'] }}</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-left"><strong>{{ $row['prodi_label'] }}</strong></td>
                                <td class="text-center num">{{ $row['students_count'] }}</td>
                                <td class="text-center">
                                    <span class="pill {{ $row['krs_is_open'] ? 'pill-success' : 'pill-danger' }}">{{ $row['krs_status_label'] }}</span>
                                </td>
                                <td class="text-left">{{ $row['krs_dates_label'] }}</td>
                                <td class="text-left">{{ $row['krs_validation_dates_label'] }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('class_projection.readiness.empty_prodi') }}</div>
        @endif

        @if ($report['closed_krs_prodi_count'] > 0)
            <div class="warning-note">
                {{ __('class_projection.readiness.closed_warning', ['count' => $report['closed_krs_prodi_count']]) }}
            </div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 4: MATA KULIAH YANG KELASNYA KURANG (TOP 20, 9 COLS) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('class_projection.report.sections.s4') }}</h2>
        @if (! empty($report['section4_rows']))
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('class_projection.report.s4_cols.no') }}</th>
                        <th class="text-left" style="width: 34%;">{{ __('class_projection.report.s4_cols.course') }}</th>
                        <th style="width: 6%;">{{ __('class_projection.report.s4_cols.sem') }}</th>
                        <th style="width: 7%;">{{ __('class_projection.report.s4_cols.prodi') }}</th>
                        <th style="width: 10%;">{{ __('class_projection.report.s4_cols.students') }}</th>
                        <th style="width: 10%;">{{ __('class_projection.report.s4_cols.capacity') }}</th>
                        <th style="width: 9%;">{{ __('class_projection.report.s4_cols.classes') }}</th>
                        <th style="width: 10%;">{{ __('class_projection.report.s4_cols.seat_shortage') }}</th>
                        <th style="width: 10%;">{{ __('class_projection.report.s4_cols.class_shortage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['section4_rows'] as $row)
                        <tr>
                            <td class="text-center num">{{ $row['no'] }}</td>
                            <td class="text-left"><strong>{{ $row['course_label'] }}</strong></td>
                            <td class="text-center num">{{ $row['semester'] }}</td>
                            <td class="text-center num">{{ $row['prodi_count'] }}</td>
                            <td class="text-center num">{{ $row['student_count'] }}</td>
                            <td class="text-center num">{{ $row['class_capacity'] }}</td>
                            <td class="text-center num">{{ $row['class_count'] }}</td>
                            <td class="text-center num tone-danger">{{ $row['seat_shortage'] }}</td>
                            <td class="text-center num tone-danger">{{ $row['class_shortage'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('class_projection.report.s4_empty') }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 5: PROYEKSI PER MATA KULIAH (15 COLS) -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('class_projection.report.sections.s5') }}</h2>
        @if (! empty($report['section5_rows']))
            <table class="report-table wide-table">
                <thead>
                    <tr>
                        <th>{{ __('class_projection.table.cols.no') }}</th>
                        <th class="text-left">{{ __('class_projection.table.cols.course_code') }}</th>
                        <th class="text-left">{{ __('class_projection.table.cols.course_name') }}</th>
                        <th>{{ __('class_projection.table.cols.mandatory') }}</th>
                        <th>{{ __('class_projection.table.cols.semester') }}</th>
                        <th>{{ __('class_projection.table.cols.prodi_count') }}</th>
                        <th>{{ __('class_projection.table.cols.student_count') }}</th>
                        <th>{{ __('class_projection.table.cols.krs_taken') }}</th>
                        <th>{{ __('class_projection.table.cols.retake') }}</th>
                        <th>{{ __('class_projection.table.cols.class_capacity') }}</th>
                        <th>{{ __('class_projection.table.cols.class_count') }}</th>
                        <th>{{ __('class_projection.table.cols.avg_capacity') }}</th>
                        <th>{{ __('class_projection.table.cols.ideal_class_count') }}</th>
                        <th>{{ __('class_projection.table.cols.status') }}</th>
                        <th class="text-left">{{ __('class_projection.table.cols.classes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['section5_rows'] as $row)
                        <tr>
                            <td class="text-center num">{{ $row['no'] }}</td>
                            <td class="text-left nowrap"><strong>{{ $row['course_code'] }}</strong></td>
                            <td class="text-left">{{ $row['course_name'] }}</td>
                            <td class="text-center">{{ $row['mandatory_code'] }}</td>
                            <td class="text-center num">{{ $row['semester'] }}</td>
                            <td class="text-center num">{{ $row['prodi_count'] }}</td>
                            <td class="text-center num"><strong>{{ $row['student_count'] }}</strong></td>
                            <td class="text-center num">{{ $row['krs_taken_count'] }}</td>
                            <td class="text-center num">{{ $row['retake_label'] }}</td>
                            <td class="text-center num">{{ $row['class_capacity'] }}</td>
                            <td class="text-center num">{{ $row['class_count'] }}</td>
                            <td class="text-center num">{{ $row['avg_capacity_label'] }}</td>
                            <td class="text-center num">{{ $row['ideal_class_label'] }}</td>
                            <td class="text-center">
                                <span class="pill pill-{{ $row['status_tone'] }}">{{ $row['status_label'] }}</span>
                            </td>
                            <td class="text-left">{{ $row['class_names'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">{{ __('class_projection.report.s5_empty') }}</div>
        @endif

        <!-- ====================================================================== -->
        <!-- SECTION 6: LAMPIRAN PENDUKUNG -->
        <!-- ====================================================================== -->
        <h2 class="section-heading">{{ __('class_projection.report.sections.s6') }}</h2>
        <p style="margin: 0 0 4px 0; font-size: 8.9px;">{{ __('class_projection.report.sections.s6_intro') }}</p>
        <ul class="bullet-list">
            <li>{{ __('class_projection.report.sections.s6_bullet_a') }}</li>
            <li>{{ __('class_projection.report.sections.s6_bullet_b') }}</li>
        </ul>

        <!-- ====================================================================== -->
        <!-- APPENDICES A & B (LIVE ALPINE TOGGLE x-show="includeAppendices") -->
        <!-- ====================================================================== -->
        <div x-show="includeAppendices">
            <div class="page-break">
                <h2 class="section-heading">{{ __('class_projection.report.sections.appendix_a') }}</h2>
                <p style="margin: 0 0 7px 0; font-size: 8.8px; color: #3F3F46;">
                    {{ __('class_projection.report.sections.appendix_a_intro') }}
                </p>

                @if (! empty($report['appendix_a_courses']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left" style="width: 28%;">{{ __('class_projection.report.a_cols.prodi') }}</th>
                                <th style="width: 6%;">{{ __('class_projection.report.a_cols.sem') }}</th>
                                <th style="width: 10%;">{{ __('class_projection.report.a_cols.students') }}</th>
                                <th style="width: 10%;">{{ __('class_projection.report.a_cols.krs_taken') }}</th>
                                <th style="width: 11%;">{{ __('class_projection.report.a_cols.usable_classes') }}</th>
                                <th style="width: 11%;">{{ __('class_projection.report.a_cols.capacity') }}</th>
                                <th style="width: 10%;">{{ __('class_projection.report.a_cols.shortage') }}</th>
                                <th class="text-left" style="width: 14%;">{{ __('class_projection.report.a_cols.class_names') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['appendix_a_courses'] as $courseBlock)
                                <tr class="faculty-banner-row">
                                    <td colspan="8">{{ $courseBlock['heading'] }}</td>
                                </tr>
                                @foreach ($courseBlock['rows'] as $qr)
                                    <tr>
                                        <td class="text-left"><strong>{{ $qr['prodi_name'] }}</strong></td>
                                        <td class="text-center num">{{ $qr['semester'] }}</td>
                                        <td class="text-center num">{{ $qr['students'] }}</td>
                                        <td class="text-center num">{{ $qr['krs_taken'] }}</td>
                                        <td class="text-center num">{{ $qr['usable_classes'] }}</td>
                                        <td class="text-center num">{{ $qr['capacity'] }}</td>
                                        <td class="text-center num {{ $qr['shortage'] > 0 ? 'tone-danger' : '' }}">{{ $qr['shortage'] }}</td>
                                        <td class="text-left">{{ $qr['class_names'] }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-box">{{ __('class_projection.report.sections.appendix_a_empty') }}</div>
                @endif
            </div>

            <!-- LAMPIRAN B: CARA MEMBACA LAPORAN (EXACT 3 BULLETS) -->
            <div>
                <h2 class="section-heading">{{ __('class_projection.report.sections.appendix_b') }}</h2>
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
