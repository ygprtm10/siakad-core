<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <!-- Printable A4 Portrait Multi-Student CR80 KTM Cards (3 cards/page, rep-ktm); logic-free Blade template -->
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: {{ ($isPdf ?? false) ? '0' : '16px' }};
            background: {{ ($isPdf ?? false) ? '#FFFFFF' : '#F4F4F5' }};
            color: #18181B;
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9px;
        }

        .toolbar {
            max-width: 190mm;
            margin: 0 auto 12px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            padding: 10px 14px;
            font-size: 12px;
        }

        .back-btn {
            display: inline-block;
            background: #FFFFFF;
            color: #18181B;
            border: 1px solid #18181B;
            border-radius: 5px;
            padding: 6px 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .print-btn {
            background: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .ktm-sheet {
            max-width: 190mm;
            margin: 0 auto 14px auto;
            background: #FFFFFF;
            padding: {{ ($isPdf ?? false) ? '4mm 0' : '12mm 10mm' }};
            border: {{ ($isPdf ?? false) ? 'none' : '1px solid #D4D4D8' }};
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        .ktm-card {
            position: relative;
            width: 85.6mm;
            height: 54mm;
            margin: 0 auto 12mm auto;
            border: 1px solid #065F46;
            border-radius: 3mm;
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
            background-color: #ECFDF5;
        }

        .ktm-card-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 85.6mm;
            height: 54mm;
            z-index: 0;
        }

        .ktm-card-header {
            position: relative;
            z-index: 1;
            background-color: #065F46;
            border-bottom: 1.5px solid #D97706;
            color: #FFFFFF;
            padding: 2mm 3mm;
            text-align: center;
        }

        .ktm-card-header-with-bg {
            position: relative;
            z-index: 1;
            background-color: rgba(6, 95, 70, 0.84);
            border-bottom: 1.5px solid #D97706;
            color: #FFFFFF;
            padding: 2mm 3mm;
            text-align: center;
        }

        .ktm-inst-name {
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.15;
        }

        .ktm-card-title {
            font-size: 6.5pt;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: #FDE68A;
            margin: 0.5mm 0 0 0;
        }

        .ktm-body-table {
            position: relative;
            z-index: 1;
            width: 100%;
            border-collapse: collapse;
            margin-top: 2mm;
        }

        .ktm-photo-cell {
            width: 23mm;
            padding: 1mm 2mm 1mm 3mm;
            vertical-align: top;
            text-align: center;
        }

        .ktm-photo-img {
            width: 18mm;
            height: 24mm;
            object-fit: cover;
            border: 1px solid #065F46;
            background: #FFFFFF;
        }

        .ktm-photo-box {
            width: 18mm;
            height: 24mm;
            border: 1px dashed #065F46;
            background: #F4F4F5;
            color: #52525B;
            font-size: 6pt;
            font-weight: 700;
            line-height: 24mm;
            text-align: center;
            margin: 0 auto;
        }

        .ktm-info-cell {
            padding: 0.5mm 3mm 1mm 1mm;
            vertical-align: top;
        }

        .ktm-kv {
            width: 100%;
            border-collapse: collapse;
        }

        .ktm-kv td {
            font-size: 6.5pt;
            line-height: 1.25;
            padding: 0.4mm 0.5mm;
            vertical-align: top;
        }

        .ktm-label {
            width: 17mm;
            font-weight: 700;
            color: #064E3B;
        }

        .ktm-footer {
            position: absolute;
            bottom: 1.8mm;
            left: 3mm;
            right: 3mm;
            z-index: 1;
            border-top: 0.5px solid #065F46;
            padding-top: 0.8mm;
            font-size: 5.8pt;
            font-style: italic;
            color: #064E3B;
            text-align: right;
        }

        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }

            .toolbar {
                display: none !important;
            }

            .ktm-sheet {
                border: none;
                padding: 0;
                max-width: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    @if (! ($isPdf ?? false))
        <div class="toolbar">
            <strong>{{ $report['title'] }}</strong>
            <div>
                @if (! empty($report['back_url']))
                    <a href="{{ $report['back_url'] }}" class="back-btn">{{ __('academic_reports.common.actions.back') }}</a>
                @endif
                <button type="button" class="print-btn" onclick="window.print()">{{ __('academic_reports.common.actions.print') }}</button>
            </div>
        </div>
    @endif

    @forelse ($report['card_pages'] as $pageCards)
        <div class="ktm-sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @foreach ($pageCards as $card)
                <div class="ktm-card">
                    @if ($report['has_background'])
                        <img src="{{ $report['background_data_uri'] }}" alt="KTM Background" class="ktm-card-bg">
                    @endif

                    <div class="{{ $report['has_background'] ? 'ktm-card-header-with-bg' : 'ktm-card-header' }}">
                        <p class="ktm-inst-name">{{ $report['kop']['institution_name'] }}</p>
                        <p class="ktm-card-title">{{ $report['heading'] }}</p>
                    </div>

                    <table class="ktm-body-table">
                        <tr>
                            <td class="ktm-photo-cell">
                                @if (! empty($card['photo_data_uri']))
                                    <img src="{{ $card['photo_data_uri'] }}" alt="Photo" class="ktm-photo-img">
                                @else
                                    <div class="ktm-photo-box">{{ __('academic_reports.student_card.labels.photo_placeholder') }}</div>
                                @endif
                            </td>
                            <td class="ktm-info-cell">
                                <table class="ktm-kv">
                                    <tr>
                                        <td class="ktm-label">{{ __('academic_reports.student_card.labels.nim') }}</td>
                                        <td>: <strong>{{ $card['nim'] }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="ktm-label">{{ __('academic_reports.student_card.labels.name') }}</td>
                                        <td>: <strong>{{ $card['name'] }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="ktm-label">{{ __('academic_reports.student_card.labels.birth_info') }}</td>
                                        <td>: {{ $card['birth_info'] }}</td>
                                    </tr>
                                    <tr>
                                        <td class="ktm-label">{{ __('academic_reports.student_card.labels.faculty_program') }}</td>
                                        <td>: {{ $card['faculty_program'] }}</td>
                                    </tr>
                                    <tr>
                                        <td class="ktm-label">{{ __('academic_reports.student_card.labels.entry_period') }}</td>
                                        <td>: {{ $card['entry_period_label'] }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <div class="ktm-footer">{{ $card['validity_label'] }}</div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="ktm-sheet">
            <p style="text-align: center; padding: 20mm 0; font-size: 11px;">
                {{ __('academic_reports.student_card.empty') }}
            </p>
        </div>
    @endforelse
</body>
</html>
