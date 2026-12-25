<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('academic.administrasi.student_evaluation.summary.modal_heading') }}</title>
    <!-- Clean print-only Ringkasan Evaluasi Mahasiswa sheet; logic-free Blade template -->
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
            margin: 0 auto 12px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            padding: 10px 14px;
        }

        .btn-back {
            display: inline-block;
            background: #FFFFFF;
            color: #18181B;
            border: 1px solid #18181B;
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

        .sheet {
            max-width: 190mm;
            margin: 0 auto;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            padding: 20px 22px;
        }

        .header-bar {
            background: #0E4D82;
            color: #FFFFFF;
            padding: 12px 16px;
            margin-bottom: 14px;
        }

        .header-bar h1 {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
        }

        .header-bar p {
            margin: 3px 0 0 0;
            font-size: 10px;
            color: rgba(255, 255, 255, 0.88);
        }

        .section-title {
            font-size: 11.5px;
            font-weight: 700;
            color: #0E4D82;
            border-bottom: 1px solid #18181B;
            padding-bottom: 3px;
            margin: 14px 0 6px 0;
        }

        .summary-list {
            margin: 0;
            padding-left: 18px;
        }

        .summary-list li {
            margin-bottom: 5px;
        }

        .footer {
            margin-top: 20px;
            border-top: 1px solid #18181B;
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #52525B;
        }

        @media print {
            body { padding: 0; background: #FFFFFF; }
            .toolbar { display: none !important; }
            .sheet { border: none; padding: 0; max-width: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="toolbar">
        <a href="{{ $report['back_url'] }}" class="btn-back">
            &larr; {{ __('academic.administrasi.student_evaluation.report.back_button') }}
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            {{ __('academic.administrasi.student_evaluation.actions.print') }}
        </button>
    </div>

    <div class="sheet">
        <div class="header-bar">
            <h1>{{ __('academic.administrasi.student_evaluation.summary.modal_heading') }}</h1>
            <p>{{ $report['kop']['institution_name'] ?? config('app.name') }} · {{ $report['unit_label'] }} · {{ $report['period_name'] }}</p>
        </div>

        <h2 class="section-title">{{ __('academic.administrasi.student_evaluation.summary.kondisi_umum_label') }}</h2>
        <p style="margin: 0;">{{ $report['summary']['kondisi_umum'] ?? '' }}</p>

        @if (! empty($report['summary']['saran_utama']))
            <h2 class="section-title">{{ __('academic.administrasi.student_evaluation.summary.saran_utama_label') }}</h2>
            <ul class="summary-list">
                @foreach ($report['summary']['saran_utama'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        @endif

        <div class="footer">
            <span>{{ __('academic.administrasi.student_evaluation.report.prepared_by', ['user' => $report['prepared_by']]) }}</span>
            <span>{{ __('academic.administrasi.student_evaluation.report.printed_at', ['time' => $report['printed_at_label']]) }}</span>
        </div>
    </div>
</body>
</html>
