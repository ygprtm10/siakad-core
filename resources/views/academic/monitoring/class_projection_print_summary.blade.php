<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $summary['title'] }}</title>
    <!-- Clean A4 Portrait Ringkasan Proyeksi Kelas print view (/academic/proyeksikelas/cetak-ringkasan); logic-free Blade -->
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 18px;
            background: #F4F4F5;
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.55;
        }

        .toolbar {
            max-width: 190mm;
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

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F4F4F5;
            color: #27272A;
            border: 1px solid #A1A1AA;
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

        .sheet {
            max-width: 190mm;
            margin: 0 auto;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            padding: 20px 24px;
        }

        .kop {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border-bottom: 2px solid #0E4D82;
            padding-bottom: 10px;
            margin-bottom: 14px;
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
        }

        .kop-inst {
            font-size: 13px;
            font-weight: 700;
            margin: 0;
            color: #0E4D82;
        }

        .kop-meta {
            font-size: 9.5px;
            color: #52525B;
            margin: 2px 0 0 0;
        }

        .doc-tag {
            font-size: 9px;
            font-weight: 700;
            color: #0E4D82;
            border: 1px solid #0E4D82;
            border-radius: 4px;
            padding: 4px 8px;
            white-space: nowrap;
            letter-spacing: 0.04em;
        }

        .doc-title {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 2px 0;
            color: #18181B;
        }

        .doc-subtitle {
            font-size: 11px;
            color: #52525B;
            margin: 0 0 12px 0;
        }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-strip td {
            border: 1px solid #D4D4D8;
            padding: 4px 8px;
            font-size: 9.5px;
        }

        .meta-label {
            font-weight: 700;
            background: #F4F4F5;
            white-space: nowrap;
        }

        .kpi-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 14px;
            break-inside: avoid;
        }

        .kpi-card {
            border: 1px solid #D4D4D8;
            border-radius: 5px;
            padding: 7px 9px;
            background: #FAFAFA;
        }

        .kpi-val {
            font-size: 13.5px;
            font-weight: 800;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }

        .kpi-lbl {
            font-size: 8.5px;
            color: #52525B;
            margin-top: 2px;
        }

        .section-box {
            border: 1px solid #D4D4D8;
            border-radius: 5px;
            padding: 11px 14px;
            margin-bottom: 12px;
            break-inside: avoid;
        }

        .section-box h2 {
            margin: 0 0 6px 0;
            font-size: 11.5px;
            font-weight: 700;
            color: #0E4D82;
            border-bottom: 1px solid #E4E4E7;
            padding-bottom: 4px;
        }

        .section-box p {
            margin: 0;
            font-size: 10.5px;
        }

        .section-box ul,
        .section-box ol {
            margin: 0;
            padding-left: 18px;
            font-size: 10.3px;
        }

        .section-box li {
            margin-bottom: 4px;
        }

        .meta-footer {
            margin-top: 16px;
            border-top: 1px solid #D4D4D8;
            padding-top: 8px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            font-size: 9px;
            color: #52525B;
        }

        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }

            .toolbar {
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
    <div class="toolbar">
        <a href="{{ $summary['back_url'] }}" class="btn-back">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
            </svg>
            {{ __('class_projection.report.back_to_projection') }}
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            {{ __('class_projection.summary_modal.print_button') }}
        </button>
    </div>

    <div class="sheet">
        <div class="kop">
            <div class="kop-left">
                @if (! empty($summary['kop']['institution_logo_url']))
                    <img src="{{ $summary['kop']['institution_logo_url'] }}" alt="Logo" class="kop-logo">
                @endif
                <div>
                    <p class="kop-inst">{{ $summary['kop']['institution_name'] }}</p>
                    @if (! empty($summary['kop']['institution_address_line']))
                        <p class="kop-meta">{{ $summary['kop']['institution_address_line'] }}</p>
                    @endif
                </div>
            </div>
            <div class="doc-tag">{{ __('class_projection.report.kop_badge') }}</div>
        </div>

        <h1 class="doc-title">{{ $summary['title'] }}</h1>
        <p class="doc-subtitle">{{ $summary['subtitle'] }}</p>

        <table class="meta-strip">
            <tr>
                <td class="meta-label">{{ __('class_projection.report.meta.scope') }}</td>
                <td>{{ $summary['scope_label'] }}</td>
                <td class="meta-label">{{ __('class_projection.report.meta.data_state') }}</td>
                <td>{{ $summary['data_timestamp'] }}</td>
                <td class="meta-label">{{ __('class_projection.report.meta.printed_at') }}</td>
                <td>{{ $summary['printed_at'] }}</td>
            </tr>
        </table>

        <!-- Compact 6-KPI Summary Row -->
        <div class="kpi-row">
            <div class="kpi-card" style="border-top: 3px solid #0E4D82;">
                <div class="kpi-val" style="color: #0E4D82;">{{ $summary['report_kpis']['total_courses'] }}</div>
                <div class="kpi-lbl">{{ __('class_projection.report.kpi.projected_courses') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #15803D;">
                <div class="kpi-val" style="color: #15803D;">{{ $summary['report_kpis']['sufficient_courses'] }}</div>
                <div class="kpi-lbl">{{ __('class_projection.report.kpi.sufficient_classes') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #DC2626;">
                <div class="kpi-val" style="color: #DC2626;">{{ $summary['report_kpis']['shortage_courses'] }}</div>
                <div class="kpi-lbl">{{ __('class_projection.report.kpi.shortage_classes') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #334155;">
                <div class="kpi-val" style="color: #334155;">{{ $summary['report_kpis']['projected_students'] }}</div>
                <div class="kpi-lbl">{{ __('class_projection.report.kpi.projected_students') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #15803D;">
                <div class="kpi-val" style="color: #15803D;">{{ $summary['report_kpis']['ready_students'] }}</div>
                <div class="kpi-lbl">{{ __('class_projection.report.kpi.ready_krs') }}</div>
            </div>
            <div class="kpi-card" style="border-top: 3px solid #B45309;">
                <div class="kpi-val" style="color: #B45309;">{{ $summary['report_kpis']['no_akm_or_advisor'] }}</div>
                <div class="kpi-lbl">{{ __('class_projection.report.kpi.no_akm_or_advisor') }}</div>
            </div>
        </div>

        <div class="section-box">
            <h2>{{ __('class_projection.summary_modal.conditions_heading') }}</h2>
            <ul>
                @foreach ($summary['conditions'] as $cond)
                    <li>{{ $cond }}</li>
                @endforeach
            </ul>
        </div>

        <div class="section-box">
            <h2>{{ $summary['shortage_heading'] }}</h2>
            @if (! empty($summary['shortage_courses']))
                <ol>
                    @foreach ($summary['shortage_courses'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ol>
            @else
                <p>{{ $summary['shortage_empty'] }}</p>
            @endif
        </div>

        <div class="section-box">
            <h2>{{ __('class_projection.summary_modal.recommendations_heading') }}</h2>
            @if (! empty($summary['recommendations']))
                <ul>
                    @foreach ($summary['recommendations'] as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ul>
            @else
                <p>{{ $summary['recommendations_empty'] }}</p>
            @endif
        </div>

        <div class="meta-footer">
            <span>{{ $summary['footer_prepared_line'] }}</span>
            <span>{{ $summary['footer_source_line'] }}</span>
        </div>
    </div>
</body>
</html>
