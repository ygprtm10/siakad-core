@extends('academic.reports._layout')

<!-- Printable A4 Student Study Progress report (Cetak Grafik); logic-free Blade template with pure SVG charts -->
@section('content')
    <div class="sheet">
        @include('academic.reports._kop', ['report' => $report])

        <div class="report-title">{{ $report['heading'] }}</div>

        <!-- 2-column Student Identity Block -->
        <table class="meta-table" style="border: 1px solid #18181B; background: #E6F2F8; margin-bottom: 12px;">
            <tr>
                <td style="width: 17%; font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.nim') }}</td>
                <td style="width: 33%; padding: 4px 6px;">: {{ $report['summary']['nim'] ?? '-' }}</td>
                <td style="width: 20%; font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.curriculum_year') }}</td>
                <td style="width: 30%; padding: 4px 6px;">: {{ $report['summary']['curriculum_year'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.full_name') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['full_name'] ?? '-' }}</td>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.semester') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['semester'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.study_program') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['study_program'] ?? '-' }}</td>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.academic_advisor') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['academic_advisor'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.student_status') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['student_status'] ?? '-' }}</td>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.passed_sks_ipk') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['passed_sks_ipk'] ?? '0 / 0.00' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.entry_period') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['entry_period'] ?? '-' }}</td>
                <td style="font-weight: 700; padding: 4px 6px;">{{ __('academic.students.summary_strip.total_sks_ipk') }}</td>
                <td style="padding: 4px 6px;">: {{ $report['summary']['total_sks_ipk'] ?? '0 / 0.00' }}</td>
            </tr>
        </table>

        <!-- Inline SVG Charts Block (Zero External JS) -->
        <div style="font-weight: 700; font-size: 10.5px; margin-bottom: 6px; text-transform: uppercase;">
            {{ __('academic.study_progress.print.sections.charts_overview') }}
        </div>

        <!-- Chart 1: Perkuliahan Mahasiswa (Full Width SVG) -->
        <div style="border: 1px solid #18181B; padding: 8px; margin-bottom: 10px;">
            <div style="font-weight: 700; font-size: 10px; margin-bottom: 4px; background: #E6F2F8; padding: 3px 6px; border: 1px solid #18181B;">
                {{ __('academic.study_progress.charts.lecture_progress.heading') }}
            </div>
            <svg viewBox="0 0 {{ $report['svg_charts']['lecture_progress']['width'] }} {{ $report['svg_charts']['lecture_progress']['height'] }}" width="100%" height="175" role="img" aria-label="{{ __('academic.study_progress.charts.lecture_progress.heading') }}">
                <!-- Warning & DO Zone Shading -->
                <rect x="{{ $report['svg_charts']['lecture_progress']['warning_x'] }}" y="{{ $report['svg_charts']['lecture_progress']['pad_t'] }}" width="{{ $report['svg_charts']['lecture_progress']['warning_w'] }}" height="{{ $report['svg_charts']['lecture_progress']['plot_h'] }}" fill="#FEF3C7" />
                <rect x="{{ $report['svg_charts']['lecture_progress']['do_x'] }}" y="{{ $report['svg_charts']['lecture_progress']['pad_t'] }}" width="{{ $report['svg_charts']['lecture_progress']['do_w'] }}" height="{{ $report['svg_charts']['lecture_progress']['plot_h'] }}" fill="#FEE2E2" />

                <!-- Horizontal Grid Lines & Y Ticks -->
                @foreach ($report['svg_charts']['lecture_progress']['y_ticks'] as $tick)
                    <line x1="{{ $report['svg_charts']['lecture_progress']['pad_l'] }}" y1="{{ $tick['y'] }}" x2="{{ $report['svg_charts']['lecture_progress']['pad_l'] + $report['svg_charts']['lecture_progress']['plot_w'] }}" y2="{{ $tick['y'] }}" stroke="#D4D4D8" stroke-width="0.7" />
                    <text x="{{ $report['svg_charts']['lecture_progress']['pad_l'] - 6 }}" y="{{ $tick['y'] + 3 }}" text-anchor="end" font-size="8.5" fill="#18181B">{{ $tick['label'] }}</text>
                @endforeach

                <!-- Axes -->
                <line x1="{{ $report['svg_charts']['lecture_progress']['pad_l'] }}" y1="{{ $report['svg_charts']['lecture_progress']['pad_t'] }}" x2="{{ $report['svg_charts']['lecture_progress']['pad_l'] }}" y2="{{ $report['svg_charts']['lecture_progress']['base_y'] }}" stroke="#18181B" stroke-width="1" />
                <line x1="{{ $report['svg_charts']['lecture_progress']['pad_l'] }}" y1="{{ $report['svg_charts']['lecture_progress']['base_y'] }}" x2="{{ $report['svg_charts']['lecture_progress']['pad_l'] + $report['svg_charts']['lecture_progress']['plot_w'] }}" y2="{{ $report['svg_charts']['lecture_progress']['base_y'] }}" stroke="#18181B" stroke-width="1" />

                <!-- X Ticks -->
                @foreach ($report['svg_charts']['lecture_progress']['x_ticks'] as $tick)
                    <text x="{{ $tick['x'] }}" y="{{ $report['svg_charts']['lecture_progress']['base_y'] + 12 }}" text-anchor="middle" font-size="8.5" fill="#18181B">{{ $tick['label'] }}</text>
                @endforeach

                <!-- Area + Line -->
                @if (! empty($report['svg_charts']['lecture_progress']['area_path']))
                    <path d="{{ $report['svg_charts']['lecture_progress']['area_path'] }}" fill="rgba(2, 132, 199, 0.22)" />
                @endif
                @if (! empty($report['svg_charts']['lecture_progress']['polyline']))
                    <polyline points="{{ $report['svg_charts']['lecture_progress']['polyline'] }}" fill="none" stroke="#0284C7" stroke-width="2" />
                @endif
                @foreach ($report['svg_charts']['lecture_progress']['dots'] as $dot)
                    <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="3" fill="#0284C7" />
                @endforeach
            </svg>
            <div style="font-size: 8.5px; color: #3F3F46; margin-top: 2px;">
                <span style="display: inline-block; width: 10px; height: 8px; background: #0284C7; margin-right: 3px;"></span>{{ __('academic.study_progress.charts.lecture_progress.sks_taken') }}
                &nbsp;&nbsp;
                <span style="display: inline-block; width: 10px; height: 8px; background: #FEF3C7; border: 1px solid #D97706; margin-right: 3px;"></span>{{ __('academic.study_progress.charts.lecture_progress.warning_zone') }}
                &nbsp;&nbsp;
                <span style="display: inline-block; width: 10px; height: 8px; background: #FEE2E2; border: 1px solid #DC2626; margin-right: 3px;"></span>{{ __('academic.study_progress.charts.lecture_progress.do_zone') }}
            </div>
        </div>

        <!-- Paired Charts: SKS Lulus & Indeks Prestasi -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding-right: 5px;">
                    <div style="border: 1px solid #18181B; padding: 6px;">
                        <div style="font-weight: 700; font-size: 9.5px; margin-bottom: 4px; background: #E6F2F8; padding: 3px 6px; border: 1px solid #18181B;">
                            {{ __('academic.study_progress.charts.passed_credits.heading') }}
                        </div>
                        <svg viewBox="0 0 {{ $report['svg_charts']['passed_credits']['width'] }} {{ $report['svg_charts']['passed_credits']['height'] }}" width="100%" height="145" role="img" aria-label="{{ __('academic.study_progress.charts.passed_credits.heading') }}">
                            @foreach ($report['svg_charts']['passed_credits']['y_ticks'] as $tick)
                                <line x1="{{ $report['svg_charts']['passed_credits']['pad_l'] }}" y1="{{ $tick['y'] }}" x2="{{ $report['svg_charts']['passed_credits']['pad_l'] + $report['svg_charts']['passed_credits']['plot_w'] }}" y2="{{ $tick['y'] }}" stroke="#E4E4E7" stroke-width="0.7" />
                                <text x="{{ $report['svg_charts']['passed_credits']['pad_l'] - 5 }}" y="{{ $tick['y'] + 3 }}" text-anchor="end" font-size="8" fill="#18181B">{{ $tick['label'] }}</text>
                            @endforeach
                            <line x1="{{ $report['svg_charts']['passed_credits']['pad_l'] }}" y1="{{ $report['svg_charts']['passed_credits']['pad_t'] }}" x2="{{ $report['svg_charts']['passed_credits']['pad_l'] }}" y2="{{ $report['svg_charts']['passed_credits']['base_y'] }}" stroke="#18181B" stroke-width="1" />
                            <line x1="{{ $report['svg_charts']['passed_credits']['pad_l'] }}" y1="{{ $report['svg_charts']['passed_credits']['base_y'] }}" x2="{{ $report['svg_charts']['passed_credits']['pad_l'] + $report['svg_charts']['passed_credits']['plot_w'] }}" y2="{{ $report['svg_charts']['passed_credits']['base_y'] }}" stroke="#18181B" stroke-width="1" />
                            <line x1="{{ $report['svg_charts']['passed_credits']['pad_l'] }}" y1="{{ $report['svg_charts']['passed_credits']['threshold_y'] }}" x2="{{ $report['svg_charts']['passed_credits']['pad_l'] + $report['svg_charts']['passed_credits']['plot_w'] }}" y2="{{ $report['svg_charts']['passed_credits']['threshold_y'] }}" stroke="#16A34A" stroke-width="1.4" stroke-dasharray="4 3" />
                            @if (! empty($report['svg_charts']['passed_credits']['polyline']))
                                <polyline points="{{ $report['svg_charts']['passed_credits']['polyline'] }}" fill="none" stroke="#0284C7" stroke-width="2" />
                            @endif
                            @foreach ($report['svg_charts']['passed_credits']['dots'] as $dot)
                                <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="3" fill="#0284C7" />
                            @endforeach
                            @foreach ($report['svg_charts']['passed_credits']['x_ticks'] as $tick)
                                <text x="{{ $tick['x'] }}" y="{{ $report['svg_charts']['passed_credits']['base_y'] + 12 }}" text-anchor="middle" font-size="8" fill="#18181B">{{ $tick['label'] }}</text>
                            @endforeach
                        </svg>
                        <div style="font-size: 8px; color: #3F3F46;">
                            {{ __('academic.study_progress.charts.passed_credits.threshold', ['credits' => $report['svg_charts']['passed_credits']['threshold']]) }}
                            · {{ __('academic.study_progress.charts.completed_credits.passed', ['credits' => $report['analytics']['completed_credits']['passed_sks']]) }}
                        </div>
                    </div>
                </td>
                <td style="width: 50%; vertical-align: top; padding-left: 5px;">
                    <div style="border: 1px solid #18181B; padding: 6px;">
                        <div style="font-weight: 700; font-size: 9.5px; margin-bottom: 4px; background: #E6F2F8; padding: 3px 6px; border: 1px solid #18181B;">
                            {{ __('academic.study_progress.charts.gpa_progress.heading') }}
                        </div>
                        <svg viewBox="0 0 {{ $report['svg_charts']['gpa_progress']['width'] }} {{ $report['svg_charts']['gpa_progress']['height'] }}" width="100%" height="145" role="img" aria-label="{{ __('academic.study_progress.charts.gpa_progress.heading') }}">
                            @foreach ($report['svg_charts']['gpa_progress']['y_ticks'] as $tick)
                                <line x1="{{ $report['svg_charts']['gpa_progress']['pad_l'] }}" y1="{{ $tick['y'] }}" x2="{{ $report['svg_charts']['gpa_progress']['pad_l'] + $report['svg_charts']['gpa_progress']['plot_w'] }}" y2="{{ $tick['y'] }}" stroke="#E4E4E7" stroke-width="0.7" />
                                <text x="{{ $report['svg_charts']['gpa_progress']['pad_l'] - 5 }}" y="{{ $tick['y'] + 3 }}" text-anchor="end" font-size="8" fill="#18181B">{{ $tick['label'] }}</text>
                            @endforeach
                            <line x1="{{ $report['svg_charts']['gpa_progress']['pad_l'] }}" y1="{{ $report['svg_charts']['gpa_progress']['pad_t'] }}" x2="{{ $report['svg_charts']['gpa_progress']['pad_l'] }}" y2="{{ $report['svg_charts']['gpa_progress']['base_y'] }}" stroke="#18181B" stroke-width="1" />
                            <line x1="{{ $report['svg_charts']['gpa_progress']['pad_l'] }}" y1="{{ $report['svg_charts']['gpa_progress']['base_y'] }}" x2="{{ $report['svg_charts']['gpa_progress']['pad_l'] + $report['svg_charts']['gpa_progress']['plot_w'] }}" y2="{{ $report['svg_charts']['gpa_progress']['base_y'] }}" stroke="#18181B" stroke-width="1" />
                            <line x1="{{ $report['svg_charts']['gpa_progress']['pad_l'] }}" y1="{{ $report['svg_charts']['gpa_progress']['min_gpa_y'] }}" x2="{{ $report['svg_charts']['gpa_progress']['pad_l'] + $report['svg_charts']['gpa_progress']['plot_w'] }}" y2="{{ $report['svg_charts']['gpa_progress']['min_gpa_y'] }}" stroke="#DC2626" stroke-width="1.3" stroke-dasharray="4 3" />
                            @if (! empty($report['svg_charts']['gpa_progress']['ips']['polyline']))
                                <polyline points="{{ $report['svg_charts']['gpa_progress']['ips']['polyline'] }}" fill="none" stroke="#0284C7" stroke-width="2" />
                            @endif
                            @if (! empty($report['svg_charts']['gpa_progress']['ipk']['polyline']))
                                <polyline points="{{ $report['svg_charts']['gpa_progress']['ipk']['polyline'] }}" fill="none" stroke="#16A34A" stroke-width="2" />
                            @endif
                            @foreach ($report['svg_charts']['gpa_progress']['ips']['dots'] as $dot)
                                <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="2.8" fill="#0284C7" />
                            @endforeach
                            @foreach ($report['svg_charts']['gpa_progress']['ipk']['dots'] as $dot)
                                <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="2.8" fill="#16A34A" />
                            @endforeach
                            @foreach ($report['svg_charts']['gpa_progress']['x_ticks'] as $tick)
                                <text x="{{ $tick['x'] }}" y="{{ $report['svg_charts']['gpa_progress']['base_y'] + 12 }}" text-anchor="middle" font-size="8" fill="#18181B">{{ $tick['label'] }}</text>
                            @endforeach
                        </svg>
                        <div style="font-size: 8px; color: #3F3F46;">
                            <span style="color: #0284C7; font-weight: 700;">— {{ __('academic.study_progress.charts.gpa_progress.ips') }}</span>
                            &nbsp;
                            <span style="color: #16A34A; font-weight: 700;">— {{ __('academic.study_progress.charts.gpa_progress.ipk') }}</span>
                            &nbsp;
                            <span style="color: #DC2626; font-weight: 700;">-- {{ __('academic.study_progress.charts.gpa_progress.min_gpa', ['gpa' => $report['svg_charts']['gpa_progress']['min_gpa_label']]) }}</span>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Rekap Kemajuan Studi Table -->
        <div style="font-weight: 700; font-size: 10.5px; margin-bottom: 5px; text-transform: uppercase;">
            {{ __('academic.study_progress.print.sections.semester_recap') }}
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 7%;">{{ __('academic.study_progress.print.columns.semester') }}</th>
                    <th style="width: 22%;">{{ __('academic.study_progress.print.columns.period') }}</th>
                    <th style="width: 17%;">{{ __('academic.study_progress.print.columns.status') }}</th>
                    <th style="width: 11%;">{{ __('academic.study_progress.print.columns.sks_taken') }}</th>
                    <th style="width: 11%;">{{ __('academic.study_progress.print.columns.sks_passed') }}</th>
                    <th style="width: 10%;">{{ __('academic.study_progress.print.columns.ips') }}</th>
                    <th style="width: 10%;">{{ __('academic.study_progress.print.columns.ipk') }}</th>
                    <th style="width: 12%;">{{ __('academic.study_progress.print.columns.credit_limit') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['analytics']['semester_rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['semester_number'] }}</td>
                        <td class="text-left">{{ $row['period_code'] }} - {{ $row['period_name'] }}</td>
                        <td class="text-center">{{ $row['status_label'] }}</td>
                        <td class="text-center">{{ $row['semester_credits'] }}</td>
                        <td class="text-center">{{ $row['passed_credits'] }}</td>
                        <td class="text-right">{{ $row['ips_display'] }}</td>
                        <td class="text-right">{{ $row['ipk_display'] }}</td>
                        <td class="text-center">{{ $row['max_credit_limit'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">{{ __('academic.study_progress.print.empty_semesters') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Distribusi Nilai per Huruf Table -->
        <div style="font-weight: 700; font-size: 10.5px; margin-bottom: 5px; text-transform: uppercase;">
            {{ __('academic.study_progress.print.sections.grade_distribution') }}
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 20%;">{{ __('academic.study_progress.print.columns.grade') }}</th>
                    <th style="width: 25%;">{{ __('academic.study_progress.print.columns.sks_total') }}</th>
                    <th style="width: 55%;">{{ __('academic.study_progress.print.columns.percentage') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['svg_charts']['grade_bars'] as $bar)
                    <tr>
                        <td class="text-center" style="font-weight: 700;">{{ $bar['letter'] }}</td>
                        <td class="text-center">{{ $bar['sks'] }} {{ __('academic.study_progress.charts.grade_comparison.sks_unit') }}</td>
                        <td class="text-left">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <div style="flex: 1; height: 8px; border: 1px solid #18181B; background: #FFFFFF;">
                                    <div style="height: 100%; width: {{ $bar['pct'] }}%; background: #0284C7;"></div>
                                </div>
                                <span style="min-width: 38px; text-align: right;">{{ number_format($bar['pct'], 1, ',', '.') }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic.study_progress.print.printed_at') }}: {{ $report['kop']['printed_at'] ?? '-' }}
            · {{ $report['kop']['printed_by'] ?? '-' }}
        </div>
    </div>
@endsection
