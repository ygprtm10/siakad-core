<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <!-- Formal A4 Landscape Laporan Siklus Akademik (/academic/monitoring-siklusakademikcetak); logic-free Blade -->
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
            font-size: 10px;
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
            font-size: 10px;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 4px;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }

        .report-main-title {
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 8px 0;
            color: #18181B;
        }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-strip td {
            border: 1px solid #18181B;
            padding: 4px 8px;
            font-size: 9.2px;
        }

        .meta-label {
            font-weight: 700;
            background: #F4F4F5;
            width: 14%;
        }

        .section-heading {
            font-size: 11px;
            font-weight: 700;
            color: #0E4D82;
            border-bottom: 2px solid #0E4D82;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
        }

        .sub-heading {
            font-size: 10px;
            font-weight: 700;
            color: #0E4D82;
            margin: 10px 0 5px 0;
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
        }

        .kpi-title {
            font-size: 8.5px;
            font-weight: 600;
            color: #3F3F46;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 14px;
            font-weight: 700;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .kpi-sub {
            font-size: 8px;
            color: #52525B;
            margin-top: 2px;
        }

        .exec-notes {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 10px;
        }

        .exec-note-card {
            border: 1px solid #18181B;
            background: #F8FAFC;
            padding: 8px 10px;
        }

        .exec-note-card h4 {
            margin: 0 0 4px 0;
            font-size: 9.5px;
            font-weight: 700;
            color: #0E4D82;
        }

        .exec-note-card p,
        .exec-note-card ul {
            margin: 0;
            font-size: 9px;
        }

        .exec-note-card ul {
            padding-left: 15px;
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
            font-size: 8.8px;
            vertical-align: middle;
        }

        .report-table thead th {
            background: #0E4D82;
            color: #FFFFFF;
            font-weight: 700;
            text-align: center;
        }

        .target-row td,
        .target-row th {
            background: #F1F5F9;
            color: #18181B;
            font-weight: 600;
            font-size: 8.3px;
        }

        .faculty-row td {
            background: #E6F2F8;
            font-weight: 700;
            font-size: 9.2px;
        }

        .status-pill {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 8px;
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

        .report-footer {
            margin-top: 14px;
            border-top: 1px solid #18181B;
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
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
    <!-- Screen-only Toolbar -->
    <div class="screen-toolbar">
        <div class="toolbar-group">
            <a href="{{ $report['back_url'] }}" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                {{ __('academic_cycle.report.back_to_monitoring') }}
            </a>

            <button type="button" class="btn-print" onclick="window.print()">
                {{ __('academic_cycle.report.print_button') }}
            </button>

            <label class="appendix-checkbox-label">
                <input type="checkbox" x-model="includeAppendices" checked>
                <span>{{ __('academic_cycle.report.include_appendix_checkbox') }}</span>
            </label>
        </div>

        <span class="toolbar-helper">{{ __('academic_cycle.report.landscape_helper') }}</span>
    </div>

    <div class="sheet">
        <!-- Institution Header Bar -->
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
            <div class="kop-badge">{{ __('academic_cycle.report.kop_badge') }}</div>
        </div>

        <h1 class="report-main-title">{{ __('academic_cycle.report.document_title') }}</h1>

        <!-- Metadata Strip -->
        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('academic_cycle.report.meta.scope_label') }}</td>
                <td>{{ $report['meta']['scope'] }}</td>
                <td class="meta-label">{{ __('academic_cycle.report.meta.data_state_label') }}</td>
                <td>{{ $report['meta']['data_state'] }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ __('academic_cycle.report.meta.position_date_label') }}</td>
                <td>{{ $report['meta']['position_date'] }}</td>
                <td class="meta-label">{{ __('academic_cycle.report.meta.printed_label') }}</td>
                <td>{{ $report['meta']['printed_at'] }} ({{ $report['meta']['printed_by'] }})</td>
            </tr>
        </table>

        <!-- SECTION 1: RINGKASAN EKSEKUTIF -->
        <h2 class="section-heading">{{ __('academic_cycle.report.sections.s1') }}</h2>
        <div class="kpi-grid">
            @foreach ($report['executive_kpis'] as $box)
                <div class="kpi-box" style="border-top: 3px solid {{ $box['accent'] }};">
                    <div class="kpi-title">{{ $box['label'] }}</div>
                    <div class="kpi-value" style="color: {{ $box['accent'] }};">{{ $box['value'] }}</div>
                    <div class="kpi-sub">{{ $box['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="exec-notes">
            <div class="exec-note-card">
                <h4>{{ __('academic_cycle.report.exec_cards.current_condition') }}</h4>
                <p>{{ $report['summary']['kondisi_umum'] ?? '-' }}</p>
            </div>
            <div class="exec-note-card">
                <h4>{{ $report['summary']['perlu_perhatian_heading'] ?? __('academic_cycle.summary_modal.perlu_perhatian_fallback') }}</h4>
                @if (! empty($report['summary']['perlu_perhatian']))
                    <ul>
                        @foreach ($report['summary']['perlu_perhatian'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p>{{ __('academic_cycle.summary_modal.no_attention_prodi') }}</p>
                @endif
            </div>
            <div class="exec-note-card">
                <h4>{{ __('academic_cycle.report.exec_cards.main_recommendations') }}</h4>
                <ul>
                    @foreach (($report['summary']['saran_utama'] ?? []) as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ul>
            </div>
        </div>

        <!-- SECTION 2: STATUS EMPAT TAHAP -->
        <h2 class="section-heading">{{ __('academic_cycle.report.sections.s2') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic_cycle.report.s2_cols.no') }}</th>
                    <th style="width: 16%;">{{ __('academic_cycle.report.s2_cols.stage') }}</th>
                    <th style="width: 10%;">{{ __('academic_cycle.report.s2_cols.start') }}</th>
                    <th style="width: 10%;">{{ __('academic_cycle.report.s2_cols.end') }}</th>
                    <th style="width: 12%;">{{ __('academic_cycle.report.s2_cols.stage_status') }}</th>
                    <th style="width: 8%;">Lolos</th>
                    <th style="width: 8%;">Perlu Perhatian</th>
                    <th style="width: 8%;">Belum Tercapai</th>
                    <th style="width: 8%;">Tertahan</th>
                    <th style="width: 8%;">Belum Waktunya</th>
                    <th style="width: 8%;">Tanpa Data</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['stage_summaries'] as $stage)
                    <tr>
                        <td class="text-center">{{ $stage['no'] }}</td>
                        <td><strong>{{ $stage['label'] }}</strong></td>
                        <td class="text-center">{{ $stage['start_label'] }}</td>
                        <td class="text-center">{{ $stage['end_label'] }}</td>
                        <td class="text-center">{{ $stage['stage_state'] }}</td>
                        <td class="text-center">{{ $stage['passed'] }}</td>
                        <td class="text-center">{{ $stage['needs_attention'] }}</td>
                        <td class="text-center">{{ $stage['not_achieved'] }}</td>
                        <td class="text-center">{{ $stage['blocked'] }}</td>
                        <td class="text-center">{{ $stage['not_yet_due'] }}</td>
                        <td class="text-center">{{ $stage['no_data'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">{{ __('academic_cycle.empty.no_prodi_in_scope') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- SECTION 3: TENGGAT TERLEWAT DAN BELUM TERPENUHI -->
        <h2 class="section-heading">{{ __('academic_cycle.report.sections.s3') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 24%;">{{ __('academic_cycle.report.s3_cols.deadline') }}</th>
                    <th style="width: 10%;">{{ __('academic_cycle.report.s3_cols.date') }}</th>
                    <th style="width: 13%;">{{ __('academic_cycle.report.s3_cols.days_left') }}</th>
                    <th style="width: 10%;">{{ __('academic_cycle.report.s3_cols.related_prodi') }}</th>
                    <th style="width: 10%;">{{ __('academic_cycle.report.s3_cols.unmet') }}</th>
                    <th style="width: 33%;">{{ __('academic_cycle.report.s3_cols.affected_prodi') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['overdue_deadlines'] as $dl)
                    <tr>
                        <td><strong>{{ $dl['title'] }}</strong></td>
                        <td class="text-center">{{ $dl['date_label'] }}</td>
                        <td class="text-center">{{ $dl['days_label'] }}</td>
                        <td class="text-center">{{ $dl['total_prodi'] }}</td>
                        <td class="text-center">{{ $dl['behind_count'] }}</td>
                        <td>{{ $dl['affected_summary'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">{{ __('academic_cycle.agenda.no_overdue') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- SECTION 4: STATUS PROGRAM STUDI PER TAHAP -->
        <h2 class="section-heading">{{ __('academic_cycle.report.sections.s4') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 32%;">{{ __('academic_cycle.columns.study_program') }}</th>
                    <th style="width: 17%;">{{ __('academic_cycle.stages.kurikulum') }}</th>
                    <th style="width: 17%;">{{ __('academic_cycle.stages.persiapan_krs') }}</th>
                    <th style="width: 17%;">{{ __('academic_cycle.stages.perkuliahan') }}</th>
                    <th style="width: 17%;">{{ __('academic_cycle.stages.penilaian') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['faculty_groups'] as $group)
                    <tr class="faculty-row">
                        <td colspan="5">{{ $group['faculty_name'] }}</td>
                    </tr>
                    @foreach ($group['programs'] as $prog)
                        <tr>
                            <td>{{ $prog['program_name'] }}</td>
                            @foreach (['kurikulum', 'persiapan_krs', 'perkuliahan', 'penilaian'] as $stKey)
                                <td class="text-center">
                                    <span class="status-pill" style="background: {{ $prog['stages'][$stKey]['bg'] }}; color: {{ $prog['stages'][$stKey]['fg'] }};">
                                        {{ $prog['stages'][$stKey]['status'] }} ({{ $prog['stages'][$stKey]['score'] }})
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="5" class="text-center">{{ __('academic_cycle.empty.no_prodi_in_scope') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- SECTION 5: MASALAH DI BANYAK PROGRAM STUDI (TOP 15) -->
        <h2 class="section-heading">{{ __('academic_cycle.report.sections.s5') }}</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic_cycle.report.s5_cols.no') }}</th>
                    <th style="width: 15%;">{{ __('academic_cycle.report.s5_cols.stage') }}</th>
                    <th style="width: 36%;">{{ __('academic_cycle.report.s5_cols.checkpoint') }}</th>
                    <th style="width: 8%;">{{ __('academic_cycle.report.s5_cols.mandatory') }}</th>
                    <th style="width: 12%;">{{ __('academic_cycle.report.s5_cols.target') }}</th>
                    <th style="width: 12%;">{{ __('academic_cycle.report.s5_cols.not_achieved') }}</th>
                    <th style="width: 12%;">{{ __('academic_cycle.report.s5_cols.needs_attention') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['top_issues'] as $issue)
                    <tr>
                        <td class="text-center">{{ $issue['no'] }}</td>
                        <td>{{ $issue['stage_label'] }}</td>
                        <td>{{ $issue['checkpoint_label'] }}</td>
                        <td class="text-center">{{ $issue['mandatory_label'] }}</td>
                        <td class="text-center">{{ $issue['target'] }}</td>
                        <td class="text-center">{{ $issue['not_achieved_count'] }}</td>
                        <td class="text-center">{{ $issue['needs_attention_count'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">{{ __('academic_cycle.report.no_issues') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- SECTION 6: LAMPIRAN PENDUKUNG -->
        <h2 class="section-heading">{{ __('academic_cycle.report.sections.s6') }}</h2>
        <p style="margin: 0 0 6px 0; font-size: 9.2px;">
            {{ __('academic_cycle.report.s6_intro') }}
        </p>

        <!-- TOGGLEABLE APPENDICES A & B (CONTROLLED BY ALPINE WITHOUT RELOAD) -->
        <div x-show="includeAppendices">
            <div class="page-break">
                <h2 class="section-heading">{{ __('academic_cycle.report.sections.appendix_a') }}</h2>

                <!-- A1. Kurikulum -->
                <h3 class="sub-heading">{{ __('academic_cycle.report.sections.a1') }}</h3>
                @if (! empty($report['stage_tables']['kurikulum']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left">{{ __('academic_cycle.columns.study_program') }}</th>
                                <th>{{ __('academic_cycle.columns.score') }}</th>
                                @foreach ($report['stage_tables']['kurikulum']['columns'] as $col)
                                    <th>{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                            <tr class="target-row">
                                <td class="text-left">{{ __('academic_cycle.columns.target_row') }}</td>
                                <td class="text-center">&ge; 80</td>
                                @foreach ($report['stage_tables']['kurikulum']['columns'] as $col)
                                    <td class="text-center">{{ $col['target'] }}</td>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['stage_tables']['kurikulum']['rows'] as $row)
                                <tr>
                                    <td><strong>{{ $row['program_name'] }}</strong></td>
                                    <td class="text-center"><strong>{{ $row['score'] }}</strong></td>
                                    @foreach ($row['cells'] as $cell)
                                        <td class="text-center">
                                            <span class="status-pill" style="background: {{ $cell['print_bg'] }}; color: {{ $cell['print_fg'] }};">
                                                {{ $cell['display'] }}
                                            </span>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <!-- A2. Persiapan KRS -->
                <h3 class="sub-heading">{{ __('academic_cycle.report.sections.a2') }}</h3>
                @if (! empty($report['stage_tables']['persiapan_krs']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left">{{ __('academic_cycle.columns.study_program') }}</th>
                                <th>{{ __('academic_cycle.columns.score') }}</th>
                                @foreach ($report['stage_tables']['persiapan_krs']['columns'] as $col)
                                    <th>{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                            <tr class="target-row">
                                <td class="text-left">{{ __('academic_cycle.columns.target_row') }}</td>
                                <td class="text-center">&ge; 80</td>
                                @foreach ($report['stage_tables']['persiapan_krs']['columns'] as $col)
                                    <td class="text-center">{{ $col['target'] }}</td>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['stage_tables']['persiapan_krs']['rows'] as $row)
                                <tr>
                                    <td><strong>{{ $row['program_name'] }}</strong></td>
                                    <td class="text-center"><strong>{{ $row['score'] }}</strong></td>
                                    @foreach ($row['cells'] as $cell)
                                        <td class="text-center">
                                            <span class="status-pill" style="background: {{ $cell['print_bg'] }}; color: {{ $cell['print_fg'] }};">
                                                {{ $cell['display'] }}
                                            </span>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <!-- A3. Perkuliahan -->
                <h3 class="sub-heading">{{ __('academic_cycle.report.sections.a3') }}</h3>
                @if (! empty($report['stage_tables']['perkuliahan']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left">{{ __('academic_cycle.columns.study_program') }}</th>
                                <th>{{ __('academic_cycle.columns.score') }}</th>
                                @foreach ($report['stage_tables']['perkuliahan']['columns'] as $col)
                                    <th>{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                            <tr class="target-row">
                                <td class="text-left">{{ __('academic_cycle.columns.target_row') }}</td>
                                <td class="text-center">&ge; 80</td>
                                @foreach ($report['stage_tables']['perkuliahan']['columns'] as $col)
                                    <td class="text-center">{{ $col['target'] }}</td>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['stage_tables']['perkuliahan']['rows'] as $row)
                                <tr>
                                    <td><strong>{{ $row['program_name'] }}</strong></td>
                                    <td class="text-center"><strong>{{ $row['score'] }}</strong></td>
                                    @foreach ($row['cells'] as $cell)
                                        <td class="text-center">
                                            <span class="status-pill" style="background: {{ $cell['print_bg'] }}; color: {{ $cell['print_fg'] }};">
                                                {{ $cell['display'] }}
                                            </span>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <!-- A4. Penilaian -->
                <h3 class="sub-heading">{{ __('academic_cycle.report.sections.a4') }}</h3>
                @if (! empty($report['stage_tables']['penilaian']))
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-left">{{ __('academic_cycle.columns.study_program') }}</th>
                                <th>{{ __('academic_cycle.columns.score') }}</th>
                                @foreach ($report['stage_tables']['penilaian']['columns'] as $col)
                                    <th>{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                            <tr class="target-row">
                                <td class="text-left">{{ __('academic_cycle.columns.target_row') }}</td>
                                <td class="text-center">&ge; 80</td>
                                @foreach ($report['stage_tables']['penilaian']['columns'] as $col)
                                    <td class="text-center">{{ $col['target'] }}</td>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['stage_tables']['penilaian']['rows'] as $row)
                                <tr>
                                    <td><strong>{{ $row['program_name'] }}</strong></td>
                                    <td class="text-center"><strong>{{ $row['score'] }}</strong></td>
                                    @foreach ($row['cells'] as $cell)
                                        <td class="text-center">
                                            <span class="status-pill" style="background: {{ $cell['print_bg'] }}; color: {{ $cell['print_fg'] }};">
                                                {{ $cell['display'] }}
                                            </span>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <!-- LAMPIRAN B: TENGGAT SEMESTER DAN CARA MEMBACA LAPORAN -->
            <div style="margin-top: 14px;">
                <h2 class="section-heading">{{ __('academic_cycle.report.sections.appendix_b') }}</h2>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 30%;">{{ __('academic_cycle.report.s3_cols.deadline') }}</th>
                            <th style="width: 14%;">{{ __('academic_cycle.report.s3_cols.date') }}</th>
                            <th style="width: 16%;">{{ __('academic_cycle.report.s3_cols.days_left') }}</th>
                            <th style="width: 14%;">{{ __('academic_cycle.report.s3_cols.unmet') }}</th>
                            <th style="width: 26%;">{{ __('academic_cycle.report.s3_cols.affected_prodi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['all_deadlines'] as $dl)
                            <tr>
                                <td>{{ $dl['title'] }}</td>
                                <td class="text-center">{{ $dl['date_label'] }}</td>
                                <td class="text-center">{{ $dl['days_label'] }}</td>
                                <td class="text-center">{{ $dl['behind_count'] }} / {{ $dl['total_prodi'] }}</td>
                                <td>{{ $dl['affected_summary'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 22%;">{{ __('academic_cycle.columns.status') }}</th>
                            <th style="width: 78%;">{{ __('academic_cycle.report.legend_meaning') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['status_legend'] as $legend)
                            <tr>
                                <td class="text-center">
                                    <span class="status-pill" style="background: {{ $legend['bg'] }}; color: {{ $legend['fg'] }};">
                                        {{ $legend['status'] }}
                                    </span>
                                </td>
                                <td>{{ $legend['desc'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="report-footer">
            <span>{{ __('academic_cycle.report.meta.data_state_label') }}: {{ $report['meta']['data_state'] }}</span>
            <span>{{ __('academic_cycle.report.meta.printed_label') }}: {{ $report['meta']['printed_at'] }}</span>
        </div>
    </div>

    @livewireScripts
</body>
</html>
