<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['summary_title'] }}</title>
    <!-- Clean 1-page A4 Portrait Ringkasan Agenda print view (/academic/monitoring-siklusakademik/cetak-ringkasan); logic-free Blade -->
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
            margin: 0 0 14px 0;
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
            font-size: 10.8px;
        }

        .section-box ul {
            margin: 0;
            padding-left: 18px;
            font-size: 10.5px;
        }

        .section-box li {
            margin-bottom: 4px;
        }

        .meta-footer {
            margin-top: 18px;
            border-top: 1px solid #D4D4D8;
            padding-top: 8px;
            display: flex;
            justify-content: space-between;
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
        <a href="{{ $report['back_url'] }}" class="btn-back">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
            </svg>
            {{ __('academic_cycle.report.back_to_monitoring') }}
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            {{ __('academic_cycle.summary_print.print_button') }}
        </button>
    </div>

    <div class="sheet">
        <div class="kop">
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
            <div class="doc-tag">{{ __('academic_cycle.report.kop_badge') }}</div>
        </div>

        <h1 class="doc-title">{{ __('academic_cycle.summary_modal.heading') }}</h1>
        <p class="doc-subtitle">{{ $report['summary']['subtitle'] ?? '' }}</p>

        <div class="section-box">
            <h2>{{ __('academic_cycle.summary_modal.kondisi_umum_heading') }}</h2>
            <p>{{ $report['summary']['kondisi_umum'] ?? __('academic_cycle.empty.description') }}</p>
        </div>

        <div class="section-box">
            <h2>{{ $report['summary']['perlu_perhatian_heading'] ?? __('academic_cycle.summary_modal.perlu_perhatian_fallback') }}</h2>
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

        <div class="section-box">
            <h2>{{ __('academic_cycle.summary_modal.saran_utama_heading') }}</h2>
            <ul>
                @foreach (($report['summary']['saran_utama'] ?? []) as $rec)
                    <li>{{ $rec }}</li>
                @endforeach
            </ul>
        </div>

        <div class="meta-footer">
            <span>{{ __('academic_cycle.report.meta.data_state_label') }}: {{ $report['meta']['data_state'] }}</span>
            <span>{{ __('academic_cycle.report.meta.printed_label') }}: {{ $report['meta']['printed_at'] }} ({{ $report['meta']['printed_by'] }})</span>
        </div>
    </div>
</body>
</html>
