<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <!-- Executive A4 Landscape Evaluasi Mahasiswa Report (list-evaluasimhscetak); logic-free Blade template, flat solid #0E4D82 headers, #18181B thin borders -->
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
            font-size: 10.5px;
            line-height: 1.45;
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
            display: inline-block;
            background: #FFFFFF;
            color: #18181B;
            border: 1px solid #18181B;
            border-radius: 5px;
            padding: 6px 12px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-print {
            background: #0E4D82;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F8FAFC;
            color: #18181B;
            border: 1px solid #94A3B8;
            border-radius: 5px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
        }

        .toggle-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 14px;
            height: 14px;
            border: 1px solid #0E4D82;
            border-radius: 3px;
            font-size: 10px;
            font-weight: 700;
            color: #FFFFFF;
            background: #0E4D82;
        }

        .toggle-box.is-unchecked {
            background: #FFFFFF;
            color: transparent;
        }

        .landscape-note {
            font-size: 10.5px;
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
            margin-bottom: 14px;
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
            width: 48px;
            height: 48px;
            object-fit: contain;
            background: #FFFFFF;
            border-radius: 4px;
            padding: 2px;
        }

        .kop-inst {
            font-size: 14px;
            font-weight: 700;
            margin: 0;
        }

        .kop-meta {
            font-size: 9.5px;
            color: rgba(255, 255, 255, 0.88);
            margin: 2px 0 0 0;
        }

        .kop-tag {
            background: #FFFFFF;
            color: #0E4D82;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 4px;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-strip td {
            border: 1px solid #18181B;
            padding: 5px 8px;
            font-size: 9.5px;
        }

        .meta-label {
            font-weight: 700;
            background: #F4F4F5;
            width: 15%;
        }

        .section-heading {
            font-size: 11.5px;
            font-weight: 700;
            color: #0E4D82;
            border-bottom: 2px solid #0E4D82;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 10px;
        }

        .kpi-box {
            border: 1px solid #18181B;
            padding: 8px 9px;
            background: #FFFFFF;
        }

        .kpi-title {
            font-size: 8.8px;
            font-weight: 600;
            color: #3F3F46;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .kpi-sub {
            font-size: 8.5px;
            color: #52525B;
            margin-top: 2px;
        }

        .recommendation-box {
            border: 1px solid #18181B;
            background: #F8FAFC;
            padding: 8px 11px;
            margin-bottom: 10px;
        }

        .recommendation-box h4 {
            margin: 0 0 4px 0;
            font-size: 10px;
            font-weight: 700;
            color: #0E4D82;
        }

        .recommendation-box p {
            margin: 0 0 5px 0;
            font-size: 9.5px;
        }

        .recommendation-box ul {
            margin: 0;
            padding-left: 16px;
            font-size: 9.5px;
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
            padding: 4px 6px;
            font-size: 9.2px;
            vertical-align: middle;
        }

        .report-table thead th {
            background: #0E4D82;
            color: #FFFFFF;
            font-weight: 700;
            text-align: center;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        .group-subhead {
            font-size: 10px;
            font-weight: 700;
            background: #E6F2F8;
            border: 1px solid #18181B;
            border-bottom: none;
            padding: 5px 8px;
            margin-top: 8px;
        }

        .appendix-hidden {
            display: none !important;
        }

        .report-footer {
            margin-top: 14px;
            border-top: 1px solid #18181B;
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 8.8px;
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
<body>
    <div class="screen-toolbar">
        <div class="toolbar-group">
            <a href="{{ $report['back_url'] }}" class="btn-back">
                &larr; {{ __('academic.administrasi.student_evaluation.report.back_button') }}
            </a>
            <button type="button" class="btn-print" onclick="window.print()">
                {{ __('academic.administrasi.student_evaluation.report.print_button') }}
            </button>
            <button
                type="button"
                id="appendixToggleBtn"
                class="btn-toggle"
                role="checkbox"
                aria-checked="{{ ($report['include_appendix'] ?? true) ? 'true' : 'false' }}"
                onclick="toggleAppendixSections()"
            >
                <span id="appendixToggleBox" class="toggle-box {{ ($report['include_appendix'] ?? true) ? '' : 'is-unchecked' }}">&#10003;</span>
                <span>{{ __('academic.administrasi.student_evaluation.report.include_appendix_label') }}</span>
            </button>
        </div>
        <span class="landscape-note">{{ __('academic.administrasi.student_evaluation.report.landscape_note') }}</span>
    </div>

    <div class="sheet">
        <!-- Dark-Blue KOP Header -->
        <div class="kop-banner">
            <div class="kop-left">
                @if (! empty($report['kop']['logo_src']))
                    <img src="{{ $report['kop']['logo_src'] }}" alt="Logo" class="kop-logo">
                @endif
                <div>
                    <p class="kop-inst">{{ $report['kop']['institution_name'] ?? config('app.name') }}</p>
                    @if (! empty($report['kop']['subtitle']))
                        <p class="kop-meta">{{ $report['kop']['subtitle'] }}</p>
                    @endif
                    @if (! empty($report['kop']['address']))
                        <p class="kop-meta">{{ $report['kop']['address'] }}</p>
                    @endif
                </div>
            </div>
            <div class="kop-tag">{{ __('academic.administrasi.student_evaluation.report.kop_tag') }}</div>
        </div>

        <!-- Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('academic.administrasi.student_evaluation.filters.period') }}</td>
                <td>{{ $report['period_name'] }}</td>
                <td class="meta-label">{{ __('academic.administrasi.student_evaluation.filters.unit') }}</td>
                <td>{{ $report['unit_label'] }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ __('academic.administrasi.student_evaluation.filters.status') }}</td>
                <td>{{ $report['status_filter_label'] }}</td>
                <td class="meta-label">{{ __('academic.administrasi.student_evaluation.report.computed_at_label') }}</td>
                <td>{{ $report['computed_at_label'] }}</td>
            </tr>
        </table>

        <!-- Section 1: Ringkasan Eksekutif -->
        <h3 class="section-heading">{{ __('academic.administrasi.student_evaluation.report.sections.executive_summary') }}</h3>
        <div class="kpi-grid">
            @foreach ($report['executive_kpis'] as $box)
                <div class="kpi-box" style="border-top: 3px solid {{ $box['accent'] }};">
                    <div class="kpi-title">{{ $box['label'] }}</div>
                    <div class="kpi-value" style="color: {{ $box['accent'] }};">{{ $box['value'] }}</div>
                    <div class="kpi-sub">{{ $box['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="recommendation-box">
            <h4>{{ __('academic.administrasi.student_evaluation.report.main_recommendations') }}</h4>
            <p>{{ $report['summary']['kondisi_umum'] ?? '' }}</p>
            @if (! empty($report['summary']['saran_utama']))
                <ul>
                    @foreach ($report['summary']['saran_utama'] as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Section 2: Sebaran Status Evaluasi -->
        <h3 class="section-heading">{{ __('academic.administrasi.student_evaluation.report.sections.status_distribution') }}</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 45%;">{{ __('academic.administrasi.student_evaluation.columns.status') }}</th>
                    <th style="width: 25%;">{{ __('academic.administrasi.student_evaluation.report.columns.student_count') }}</th>
                    <th style="width: 30%;">{{ __('academic.administrasi.student_evaluation.report.columns.percentage') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['status_distribution'] as $dist)
                    <tr>
                        <td>
                            <span class="status-pill" style="background: {{ $dist['badge_bg_hex'] }}; color: {{ $dist['hex_color'] }};">
                                {{ $dist['label'] }}
                            </span>
                        </td>
                        <td class="text-center">{{ $dist['count'] }}</td>
                        <td class="text-center">{{ $dist['percentage_formatted'] }}</td>
                    </tr>
                @endforeach
                <tr style="font-weight: 700; background: #F4F4F5;">
                    <td>{{ __('academic.administrasi.student_evaluation.report.columns.total') }}</td>
                    <td class="text-center">{{ $report['total_students'] }}</td>
                    <td class="text-center">100,0%</td>
                </tr>
            </tbody>
        </table>

        <!-- Section 3: Rekap per Program Studi -->
        <h3 class="section-heading">{{ __('academic.administrasi.student_evaluation.report.sections.program_recap') }}</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th>{{ __('academic.administrasi.student_evaluation.report.columns.faculty') }}</th>
                    <th>{{ __('academic.administrasi.student_evaluation.columns.study_program') }}</th>
                    <th>{{ __('academic.administrasi.student_evaluation.report.columns.total') }}</th>
                    <th>{{ __('academic.administrasi.student_evaluation.kpi.dropout_risk') }}</th>
                    <th>{{ __('academic.administrasi.student_evaluation.kpi.not_on_time') }}</th>
                    <th>{{ __('academic.administrasi.student_evaluation.kpi.needs_attention') }}</th>
                    <th>{{ __('academic.administrasi.student_evaluation.kpi.on_track') }}</th>
                    <th>% {{ __('academic.administrasi.student_evaluation.kpi.on_track') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['program_recaps'] as $prog)
                    <tr>
                        <td class="text-center">{{ $prog['no'] }}</td>
                        <td>{{ $prog['faculty_name'] }}</td>
                        <td>{{ $prog['program_name'] }}</td>
                        <td class="text-center">{{ $prog['total'] }}</td>
                        <td class="text-center">{{ $prog['dropout_risk'] }}</td>
                        <td class="text-center">{{ $prog['not_on_time'] }}</td>
                        <td class="text-center">{{ $prog['needs_attention'] }}</td>
                        <td class="text-center">{{ $prog['on_track'] }}</td>
                        <td class="text-center">{{ $prog['on_track_pct'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">{{ __('academic.administrasi.student_evaluation.empty_table') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Section 4: Lampiran Pendukung -->
        <h3 class="section-heading">{{ __('academic.administrasi.student_evaluation.report.sections.supporting_appendices') }}</h3>
        <p style="margin: 0 0 6px 0; font-size: 9.5px;">
            {{ __('academic.administrasi.student_evaluation.report.appendix_intro', ['count' => $report['lampiran_a_count']]) }}
        </p>

        <!-- Toggleable Lampiran A & Lampiran B -->
        <div id="appendixContainer" class="{{ ($report['include_appendix'] ?? true) ? '' : 'appendix-hidden' }}">
            <!-- Lampiran A -->
            <div class="page-break">
                <h3 class="section-heading">{{ __('academic.administrasi.student_evaluation.report.sections.lampiran_a') }}</h3>
                @forelse ($report['lampiran_a_groups'] as $group)
                    <div class="group-subhead">
                        {{ $group['faculty_name'] }} — {{ $group['program_name'] }}
                    </div>
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th style="width: 4%;">No</th>
                                <th style="width: 11%;">NIM</th>
                                <th style="width: 18%;">{{ __('academic.administrasi.student_evaluation.columns.student') }}</th>
                                <th style="width: 10%;">{{ __('academic.administrasi.student_evaluation.columns.entry_period') }}</th>
                                <th style="width: 6%;">{{ __('academic.administrasi.student_evaluation.columns.semester') }}</th>
                                <th style="width: 7%;">{{ __('academic.administrasi.student_evaluation.columns.passed_credits') }}</th>
                                <th style="width: 6%;">{{ __('academic.administrasi.student_evaluation.columns.ipk') }}</th>
                                <th style="width: 8%;">{{ __('academic.administrasi.student_evaluation.columns.attendance') }}</th>
                                <th style="width: 14%;">{{ __('academic.administrasi.student_evaluation.columns.status') }}</th>
                                <th style="width: 16%;">{{ __('academic.administrasi.student_evaluation.report.columns.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['students'] as $stu)
                                <tr>
                                    <td class="text-center">{{ $stu['no'] }}</td>
                                    <td>{{ $stu['nim'] }}</td>
                                    <td>{{ $stu['name'] }}</td>
                                    <td class="text-center">{{ $stu['entry_period'] }}</td>
                                    <td class="text-center">{{ $stu['semester'] }}</td>
                                    <td class="text-center">{{ $stu['passed_credits'] }}</td>
                                    <td class="text-center">{{ $stu['ipk'] }}</td>
                                    <td class="text-center">{{ $stu['attendance'] }}</td>
                                    <td class="text-center">
                                        <span class="status-pill" style="background: {{ $stu['status_bg_hex'] }}; color: {{ $stu['status_hex'] }};">
                                            {{ $stu['status_label'] }}
                                        </span>
                                    </td>
                                    <td>{{ $stu['risk_notes'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @empty
                    <p style="font-size: 9.5px; color: #52525B;">
                        {{ __('academic.administrasi.student_evaluation.report.lampiran_a_empty') }}
                    </p>
                @endforelse
            </div>

            <!-- Lampiran B -->
            <div style="margin-top: 14px;">
                <h3 class="section-heading">{{ __('academic.administrasi.student_evaluation.report.sections.lampiran_b') }}</h3>
                <p style="margin: 0 0 8px 0; font-size: 9.5px;">
                    {{ __('academic.administrasi.student_evaluation.report.lampiran_b.formula_note') }}
                </p>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 26%;">{{ __('academic.administrasi.student_evaluation.columns.status') }}</th>
                            <th style="width: 74%;">{{ __('academic.administrasi.student_evaluation.report.lampiran_b.criteria_column') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['lampiran_b_legend'] as $legend)
                            <tr>
                                <td>
                                    <span class="status-pill" style="background: {{ $legend['badge_bg_hex'] }}; color: {{ $legend['hex_color'] }};">
                                        {{ $legend['label'] }}
                                    </span>
                                </td>
                                <td>{{ $legend['description'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="report-footer">
            <span>{{ __('academic.administrasi.student_evaluation.report.prepared_by', ['user' => $report['prepared_by']]) }}</span>
            <span>{{ __('academic.administrasi.student_evaluation.report.printed_at', ['time' => $report['printed_at_label']]) }}</span>
        </div>
    </div>

    <script>
        function toggleAppendixSections() {
            var container = document.getElementById('appendixContainer');
            var btn = document.getElementById('appendixToggleBtn');
            var box = document.getElementById('appendixToggleBox');
            if (!container || !btn || !box) {
                return;
            }
            var isHidden = container.classList.toggle('appendix-hidden');
            btn.setAttribute('aria-checked', isHidden ? 'false' : 'true');
            box.classList.toggle('is-unchecked', isHidden);
        }
    </script>
</body>
</html>
