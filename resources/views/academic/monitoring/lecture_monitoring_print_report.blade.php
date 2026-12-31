<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} — {{ $report['meta']['period'] }}</title>
    <!-- Formal A4 Landscape Laporan Monitoring Perkuliahan (/academic/monitoring-perkuliahancetak); logic-free Blade -->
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
            background: #1D4ED8;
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
            border-bottom: 2px solid #0F172A;
            padding-bottom: 10px;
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
        }

        .kop-inst {
            font-size: 13px;
            font-weight: 700;
            margin: 0;
            color: #0F172A;
        }

        .kop-meta {
            font-size: 8.8px;
            color: #52525B;
            margin: 2px 0 0 0;
        }

        .kop-badge {
            border: 1px solid #0F172A;
            color: #0F172A;
            font-size: 9px;
            font-weight: 700;
            padding: 4px 10px;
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
            font-size: 10.2px;
            color: #52525B;
            margin: 0 0 9px 0;
            font-weight: 600;
        }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-strip td {
            border: 1px solid #D4D4D8;
            padding: 4px 8px;
            font-size: 8.8px;
        }

        .meta-label {
            font-weight: 700;
            background: #F4F4F5;
            white-space: nowrap;
            width: 1%;
        }

        .section-heading {
            font-size: 11.5px;
            font-weight: 700;
            color: #0F172A;
            margin: 14px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1.5px solid #CBD5E1;
            page-break-after: avoid;
        }

        .sub-heading {
            font-size: 10px;
            font-weight: 700;
            color: #1E293B;
            margin: 11px 0 5px 0;
            page-break-after: avoid;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 10px;
            break-inside: avoid;
        }

        .kpi-card {
            border: 1px solid #D4D4D8;
            border-radius: 5px;
            padding: 8px 11px;
            background: #FAFAFA;
        }

        .kpi-val {
            font-size: 15px;
            font-weight: 800;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }

        .kpi-lbl {
            font-size: 8.8px;
            color: #52525B;
            margin-top: 2px;
        }

        .conditions-box {
            border: 1px solid #D4D4D8;
            border-radius: 5px;
            padding: 8px 12px;
            background: #FAFAFA;
            margin-bottom: 10px;
            break-inside: avoid;
        }

        .conditions-box strong {
            display: block;
            margin-bottom: 4px;
            font-size: 9.5px;
        }

        .bullet-list {
            margin: 0;
            padding-left: 16px;
        }

        .bullet-list li {
            margin-bottom: 2px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.6px;
        }

        .report-table--compact {
            font-size: 8.1px;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #CBD5E1;
            padding: 4px 5px;
            vertical-align: middle;
        }

        .report-table thead th {
            background: #F1F5F9;
            color: #0F172A;
            font-weight: 700;
            text-align: center;
        }

        .report-table tr {
            page-break-inside: avoid;
        }

        .faculty-banner-row td {
            background: #E2E8F0;
            color: #0F172A;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            font-size: 8.2px;
            letter-spacing: 0.02em;
        }

        .total-row td {
            background: #F8FAFC;
            font-weight: 700;
            border-top: 1.5px solid #64748B;
        }

        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .num { font-variant-numeric: tabular-nums; }

        .score-success { color: #15803D; font-weight: 700; }
        .score-warning { color: #B45309; font-weight: 700; }
        .score-danger { color: #DC2626; font-weight: 700; }

        .empty-box {
            border: 1px dashed #CBD5E1;
            padding: 8px 10px;
            color: #52525B;
            font-style: italic;
            margin-bottom: 10px;
        }

        .appendix-block {
            margin-top: 12px;
            page-break-before: always;
        }

        .report-footer {
            margin-top: 14px;
            border-top: 1px solid #CBD5E1;
            padding-top: 7px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            font-size: 8.4px;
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
<body x-data="{ includeAppendix: true }">
    <!-- Screen-Only Toolbar -->
    <div class="screen-toolbar">
        <div class="toolbar-group">
            <a href="{{ $report['back_url'] }}" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                {{ __('lecture_monitoring.report.back_to_monitoring') }}
            </a>

            <button type="button" class="btn-print" onclick="window.print()">
                {{ __('lecture_monitoring.report.print_or_save_pdf') }}
            </button>

            <label class="appendix-checkbox-label">
                <input type="checkbox" x-model="includeAppendix" checked>
                <span>{{ __('lecture_monitoring.report.include_appendix_label') }}</span>
            </label>
        </div>

        <span class="toolbar-helper">
            {{ __('lecture_monitoring.report.toolbar_helper') }}
        </span>
    </div>

    <div class="sheet">
        <!-- Institutional Header -->
        <div class="kop-banner">
            <div class="kop-left">
                @if (! empty($report['kop']['institution_logo_url']))
                    <img src="{{ $report['kop']['institution_logo_url'] }}" alt="Logo" class="kop-logo">
                @endif
                <div>
                    <p class="kop-inst">{{ $report['kop']['institution_name'] }}</p>
                    @if (! empty($report['kop']['institution_address_line']))
                        <p class="kop-meta">{{ $report['kop']['institution_address_line'] }}</p>
                    @endif
                </div>
            </div>
            <div class="kop-badge">{{ __('lecture_monitoring.report.kop_badge') }}</div>
        </div>

        <h1 class="report-main-title">{{ $report['title'] }}</h1>
        <p class="report-subtitle">{{ $report['subtitle'] }}</p>

        <!-- Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('lecture_monitoring.report.meta.scope') }}</td>
                <td>{{ $report['meta']['scope'] }}</td>
                <td class="meta-label">{{ __('lecture_monitoring.report.meta.data_state') }}</td>
                <td>{{ $report['meta']['data_state'] }}</td>
                <td class="meta-label">{{ __('lecture_monitoring.report.meta.printed_at') }}</td>
                <td>{{ $report['meta']['printed_at'] }}</td>
            </tr>
        </table>

        <!-- SECTION 1: RINGKASAN EKSEKUTIF -->
        <h2 class="section-heading">{{ __('lecture_monitoring.report.sections.s1') }}</h2>
        <div class="kpi-grid">
            <div class="kpi-card" style="border-top: 3px solid #1D4ED8;">
                <div class="kpi-val" style="color: #1D4ED8;">{{ $report['kpis']['sessions_held'] }}</div>
                <div class="kpi-lbl">{{ __('lecture_monitoring.report.kpi.sessions_held') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #15803D;">
                <div class="kpi-val" style="color: #15803D;">{{ $report['kpis']['attendance_recorded'] }}</div>
                <div class="kpi-lbl">{{ __('lecture_monitoring.report.kpi.attendance_recorded') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #DC2626;">
                <div class="kpi-val" style="color: #DC2626;">{{ $report['kpis']['attention_programs'] }}</div>
                <div class="kpi-lbl">{{ __('lecture_monitoring.report.kpi.attention_programs') }}</div>
            </div>
        </div>

        <div class="conditions-box">
            <strong>{{ __('lecture_monitoring.report.sections.s1_conditions') }}</strong>
            <ul class="bullet-list">
                @foreach ($report['conditions'] as $cond)
                    <li>{{ $cond }}</li>
                @endforeach
            </ul>
        </div>

        <!-- SECTION 2: PELAKSANAAN PERKULIAHAN PER PROGRAM STUDI (9 LEAF COLUMNS) -->
        <h2 class="section-heading">{{ __('lecture_monitoring.report.sections.s2') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" class="text-left" style="width: 24%;">{{ __('lecture_monitoring.report.cols.study_program') }}</th>
                    <th rowspan="2" style="width: 14%;">{{ __('lecture_monitoring.report.cols.readiness_score') }}</th>
                    <th rowspan="2" style="width: 7%;">{{ __('lecture_monitoring.report.cols.class') }}</th>
                    <th colspan="4">{{ __('lecture_monitoring.report.cols.sessions_group') }}</th>
                    <th colspan="2">{{ __('lecture_monitoring.report.cols.attendance_group') }}</th>
                </tr>
                <tr>
                    <th style="width: 9%;">{{ __('lecture_monitoring.report.cols.scheduled') }}</th>
                    <th style="width: 8%;">{{ __('lecture_monitoring.report.cols.completed') }}</th>
                    <th style="width: 11%;">{{ __('lecture_monitoring.report.cols.manual') }}</th>
                    <th style="width: 10%;">{{ __('lecture_monitoring.report.cols.edlink') }}</th>
                    <th style="width: 8.5%;">{{ __('lecture_monitoring.report.cols.recorded') }}</th>
                    <th style="width: 8.5%;">{{ __('lecture_monitoring.report.cols.on_time') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['s2_faculties'] as $group)
                    <tr class="faculty-banner-row">
                        <td colspan="9">{{ $group['faculty_name'] }}</td>
                    </tr>
                    @foreach ($group['rows'] as $row)
                        <tr>
                            <td class="text-left">{{ $row['unit_label'] }}</td>
                            <td class="text-center score-{{ $row['score_color'] }}">{{ $row['score_display'] }}</td>
                            <td class="text-center num">{{ $row['class_count'] }}</td>
                            <td class="text-center num">{{ $row['scheduled_sessions'] }}</td>
                            <td class="text-center num">{{ $row['completed_sessions'] }}</td>
                            <td class="text-center num">{{ $row['manual_completed_sessions'] }}</td>
                            <td class="text-center num">{{ $row['edlink_completed_sessions'] }}</td>
                            <td class="text-center num">{{ $row['attendance_recorded_label'] }}</td>
                            <td class="text-center num">{{ $row['attendance_on_time_label'] }}</td>
                        </tr>
                    @endforeach
                @endforeach

                @if (! empty($report['s2_total_row']))
                    <tr class="total-row">
                        <td class="text-left">{{ $report['s2_total_row']['unit_label'] }}</td>
                        <td class="text-center">{{ $report['s2_total_row']['score_display'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['class_count'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['scheduled_sessions'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['completed_sessions'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['manual_completed_sessions'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['edlink_completed_sessions'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['attendance_recorded_label'] }}</td>
                        <td class="text-center num">{{ $report['s2_total_row']['attendance_on_time_label'] }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- SECTION 3: LAMPIRAN PENDUKUNG -->
        <h2 class="section-heading">{{ __('lecture_monitoring.report.sections.s3') }}</h2>
        <p style="margin: 0 0 8px 0; color: #3F3F46;">
            {{ __('lecture_monitoring.report.sections.s3_desc') }}
        </p>

        <!-- LAMPIRAN A: DETAIL PER PROGRAM STUDI (TOGGLED BY ALPINE CHECKBOX) -->
        <div class="appendix-block" x-show="includeAppendix">
            <h2 class="section-heading">{{ __('lecture_monitoring.report.sections.appendix_a') }}</h2>

            <!-- A1. KELAS, SESI, DAN PRESENSI (13 LEAF COLUMNS) -->
            <h3 class="sub-heading">{{ __('lecture_monitoring.report.sections.a1') }}</h3>
            <table class="report-table report-table--compact">
                <thead>
                    <tr>
                        <th rowspan="2" class="text-left" style="width: 21%;">{{ __('lecture_monitoring.report.cols.study_program') }}</th>
                        <th colspan="3">{{ __('lecture_monitoring.report.cols.class_lecturer_group') }}</th>
                        <th colspan="6">{{ __('lecture_monitoring.report.cols.session_status_group') }}</th>
                        <th colspan="3">{{ __('lecture_monitoring.report.cols.attendance_recorded_group') }}</th>
                    </tr>
                    <tr>
                        <th>{{ __('lecture_monitoring.report.cols.class') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.with_lecturer') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.lecturers') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.scheduled') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.started') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.completed') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.rescheduled') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.manual_short') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.edlink_short') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.held') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.has_attendance') }}</th>
                        <th>{{ __('lecture_monitoring.report.cols.percent') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['a1_faculties'] as $group)
                        <tr class="faculty-banner-row">
                            <td colspan="13">{{ $group['faculty_name'] }}</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-left">{{ $row['unit_label'] }}</td>
                                <td class="text-center num">{{ $row['class_count'] }}</td>
                                <td class="text-center num">{{ $row['classes_with_lecturer'] }}</td>
                                <td class="text-center num">{{ $row['teaching_lecturers'] }}</td>
                                <td class="text-center num">{{ $row['scheduled'] }}</td>
                                <td class="text-center num">{{ $row['started'] }}</td>
                                <td class="text-center num">{{ $row['completed'] }}</td>
                                <td class="text-center num">{{ $row['rescheduled'] }}</td>
                                <td class="text-center num">{{ $row['self_closed'] }}</td>
                                <td class="text-center num">{{ $row['edlink_closed'] }}</td>
                                <td class="text-center num">{{ $row['started_or_completed'] }}</td>
                                <td class="text-center num">{{ $row['has_attendance'] }}</td>
                                <td class="text-center num">{{ $row['has_attendance_pct_label'] }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            <!-- A2. KETEPATAN WAKTU PRESENSI (6 COLUMNS) -->
            <h3 class="sub-heading">{{ __('lecture_monitoring.report.sections.a2') }}</h3>
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 28%;">{{ __('lecture_monitoring.report.cols.study_program') }}</th>
                        <th style="width: 17%;">{{ __('lecture_monitoring.report.cols.same_or_next_day') }}</th>
                        <th style="width: 13%;">{{ __('lecture_monitoring.report.cols.late_2_3') }}</th>
                        <th style="width: 13%;">{{ __('lecture_monitoring.report.cols.late_4_7') }}</th>
                        <th style="width: 15%;">{{ __('lecture_monitoring.report.cols.late_over_7') }}</th>
                        <th style="width: 14%;">{{ __('lecture_monitoring.report.cols.no_attendance') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['a2_faculties'] as $group)
                        <tr class="faculty-banner-row">
                            <td colspan="6">{{ $group['faculty_name'] }}</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-left">{{ $row['unit_label'] }}</td>
                                <td class="text-center num">{{ $row['same_or_next_day'] }}</td>
                                <td class="text-center num">{{ $row['late_2_3'] }}</td>
                                <td class="text-center num">{{ $row['late_4_7'] }}</td>
                                <td class="text-center num">{{ $row['late_over_7'] }}</td>
                                <td class="text-center num">{{ $row['no_attendance'] }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            <!-- A3. DOSEN RAJIN MENGISI PRESENSI (7 COLUMNS) -->
            <h3 class="sub-heading">{{ __('lecture_monitoring.report.sections.a3') }}</h3>
            @if (! empty($report['a3_rows']))
                <table class="report-table">
                    <thead>
                        <tr>
                            <th class="text-left" style="width: 24%;">{{ __('lecture_monitoring.report.cols.study_program') }}</th>
                            <th class="text-left" style="width: 26%;">{{ __('lecture_monitoring.report.cols.lecturer') }}</th>
                            <th style="width: 8%;">{{ __('lecture_monitoring.report.cols.class') }}</th>
                            <th style="width: 10%;">{{ __('lecture_monitoring.report.cols.completed_sessions') }}</th>
                            <th style="width: 10%;">{{ __('lecture_monitoring.report.cols.pct_attendance') }}</th>
                            <th style="width: 11%;">{{ __('lecture_monitoring.report.cols.pct_on_time') }}</th>
                            <th style="width: 11%;">{{ __('lecture_monitoring.report.cols.discipline_score') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['a3_rows'] as $row)
                            <tr>
                                <td class="text-left">{{ $row['unit_label'] }}</td>
                                <td class="text-left"><strong>{{ $row['lecturer_name'] }}</strong></td>
                                <td class="text-center num">{{ $row['class_count'] }}</td>
                                <td class="text-center num">{{ $row['completed_sessions'] }}</td>
                                <td class="text-center num">{{ $row['attendance_pct_label'] }}</td>
                                <td class="text-center num">{{ $row['on_time_pct_label'] }}</td>
                                <td class="text-center num score-success">{{ $row['discipline_score_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-box">{{ __('lecture_monitoring.report.a3_empty') }}</div>
            @endif

            <!-- A4. CATATAN DAN TINDAK LANJUT PER PROGRAM STUDI (4 COLUMNS) -->
            <h3 class="sub-heading">{{ __('lecture_monitoring.report.sections.a4') }}</h3>
            <table class="report-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 22%;">{{ __('lecture_monitoring.report.cols.study_program') }}</th>
                        <th style="width: 14%;">{{ __('lecture_monitoring.report.cols.score') }}</th>
                        <th class="text-left" style="width: 32%;">{{ __('lecture_monitoring.report.cols.notes') }}</th>
                        <th class="text-left" style="width: 32%;">{{ __('lecture_monitoring.report.cols.follow_ups') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['a4_faculties'] as $group)
                        <tr class="faculty-banner-row">
                            <td colspan="4">{{ $group['faculty_name'] }}</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-left"><strong>{{ $row['unit_label'] }}</strong></td>
                                <td class="text-center score-{{ $row['score_color'] }}">{{ $row['score_display'] }}</td>
                                <td class="text-left">
                                    @if (! empty($row['notes']))
                                        <ul class="bullet-list">
                                            @foreach ($row['notes'] as $note)
                                                <li>{{ $note }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td class="text-left">
                                    @if (! empty($row['follow_ups']))
                                        <ul class="bullet-list">
                                            @foreach ($row['follow_ups'] as $followUp)
                                                <li>{{ $followUp }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="report-footer">
            <span>{{ $report['footer_prepared_line'] }}</span>
            <span>{{ $report['footer_source_line'] }}</span>
        </div>
    </div>

    @livewireScripts
</body>
</html>
