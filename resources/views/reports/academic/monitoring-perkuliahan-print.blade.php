<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['document_title'] }}</title>
    <!-- Printable A4 Monitoring Perkuliahan report (Inter, #18181B thin borders, #E6F2F8 pale blue header), logic-free Blade template -->
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 18px;
            background: #F4F4F5;
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 277mm;
            margin: 0 auto 14px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 8px;
            padding: 10px 14px;
        }

        .toolbar-title {
            font-size: 14px;
            font-weight: 700;
            color: #18181B;
            margin: 0;
        }

        .print-btn {
            background: #0E4D82;
            color: #FFFFFF;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .sheet {
            max-width: 277mm;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 18px 20px;
            border: 1px solid #D4D4D8;
        }

        .letterhead {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 2px solid #18181B;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .letterhead-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .letterhead-text {
            flex: 1;
            text-align: center;
        }

        .university-name {
            font-size: 14px;
            font-weight: 700;
            margin: 0 0 2px 0;
        }

        .university-sub {
            font-size: 10px;
            color: #3F3F46;
            margin: 1px 0;
        }

        .report-heading {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 12px 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-table td {
            padding: 2px 6px;
            font-size: 11px;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }

        .kpi-box {
            border: 1px solid #18181B;
            padding: 8px 10px;
            background: #E6F2F8;
        }

        .kpi-value {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .kpi-label {
            font-size: 10px;
            color: #27272A;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #18181B;
            padding: 5px 6px;
            font-size: 10.5px;
        }

        .data-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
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
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <p class="toolbar-title">{{ $report['document_title'] }}</p>
        <button type="button" class="print-btn" onclick="window.print()">
            {{ __('academic.monitoring.lectures.print.print_button') }}
        </button>
    </div>

    <div class="sheet">
        <div class="letterhead">
            @if (! empty($report['campus']['logo_url']))
                <img src="{{ $report['campus']['logo_url'] }}" alt="Logo" class="letterhead-logo">
            @endif
            <div class="letterhead-text">
                <p class="university-name">{{ $report['campus']['institution_name'] }}</p>
                @if (! empty($report['campus']['subtitle']))
                    <p class="university-sub">{{ $report['campus']['subtitle'] }}</p>
                @endif
                @if (! empty($report['campus']['address']))
                    <p class="university-sub">{{ $report['campus']['address'] }}</p>
                @endif
                @if (! empty($report['campus']['contact']))
                    <p class="university-sub">{{ $report['campus']['contact'] }}</p>
                @endif
            </div>
        </div>

        <h1 class="report-heading">{{ $report['document_title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.filters.academic_period') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['period'] }}</td>
                <td style="width: 15%; font-weight: 600;">{{ __('academic.class_data.lecture_classes.filters.curriculum_year') }}</td>
                <td style="width: 35%;">: {{ $report['meta']['curriculum'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.monitoring.lectures.filters.work_unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.class_data.lecture_classes.filters.lecture_system') }}</td>
                <td>: {{ $report['meta']['lecture_system'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.monitoring.lectures.print.generated_at') }}</td>
                <td colspan="3">: {{ $report['meta']['refreshed_at'] }}</td>
            </tr>
        </table>

        <div class="kpi-grid">
            <div class="kpi-box">
                <div class="kpi-value">{{ $report['kpis']['completed_sessions'] ?? '—' }}</div>
                <div class="kpi-label">{{ __('academic.monitoring.lectures.kpis.completed_sessions') }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-value">{{ $report['kpis']['recorded_attendance'] ?? '—' }}</div>
                <div class="kpi-label">{{ __('academic.monitoring.lectures.kpis.recorded_attendance') }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-value">{{ $report['kpis']['attention_programs_count'] ?? 0 }}</div>
                <div class="kpi-label">{{ __('academic.monitoring.lectures.kpis.attention_programs') }}</div>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">{{ __('class_batch.number') }}</th>
                    <th rowspan="2" class="text-left">{{ __('academic.monitoring.lectures.columns.unit') }}</th>
                    <th rowspan="2">{{ __('academic.monitoring.lectures.columns.readiness') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.group_class') }}</th>
                    <th colspan="4">{{ __('academic.monitoring.lectures.columns.group_sessions') }}</th>
                    <th colspan="2">{{ __('academic.monitoring.lectures.columns.group_attendance') }}</th>
                </tr>
                <tr>
                    <th>{{ __('academic.monitoring.lectures.columns.class_count') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.scheduled') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.completed') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.manual_completed') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.edlink_completed') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.attendance_recorded') }}</th>
                    <th>{{ __('academic.monitoring.lectures.columns.attendance_on_time') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['perkuliahan_rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="text-left">{{ $row['unit_label'] }}</td>
                        <td class="text-center">{{ $row['readiness_score'] }}%</td>
                        <td class="text-center">{{ $row['class_count'] }}</td>
                        <td class="text-center">{{ $row['scheduled_sessions'] }}</td>
                        <td class="text-center">{{ $row['completed_sessions'] }}</td>
                        <td class="text-center">{{ $row['manual_completed_sessions'] }}</td>
                        <td class="text-center">{{ $row['edlink_completed_sessions'] }}</td>
                        <td class="text-center">{{ number_format((float) $row['attendance_recorded_pct'], 1) }}%</td>
                        <td class="text-center">{{ number_format((float) $row['attendance_on_time_pct'], 1) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">{{ __('academic.monitoring.lectures.empty.no_rows') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
