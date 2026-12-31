@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 10mm 10mm 10mm;
        }

        .preprinted-spacer {
            height: 22mm;
        }

        .transcript-title {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
            letter-spacing: 0.03em;
            margin: 2px 0 2px 0;
        }

        .transcript-number {
            text-align: center;
            font-size: 9.5px;
            margin: 0 0 8px 0;
        }

        .transcript-dual-wrap {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 8px;
        }

        .transcript-dual-wrap > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .transcript-col-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .transcript-col-table thead {
            display: table-header-group;
        }

        .transcript-col-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .transcript-col-table th,
        .transcript-col-table td {
            border: 1px solid #18181B;
            padding: 2px 3px;
            font-size: 7.5px;
            line-height: 1.25;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .transcript-col-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .thesis-box {
            border: 1px solid #18181B;
            padding: 5px 8px;
            margin-bottom: 8px;
            font-size: 8.5px;
        }

        .summary-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .summary-totals td {
            border: 1px solid #18181B;
            padding: 2.5px 6px;
            font-size: 8.5px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Multi-Student TRANSKRIP AKADEMIK (rep-transkrip); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @if ($report['use_kop'])
                @include('academic.reports._kop')
            @else
                <div class="preprinted-spacer"></div>
            @endif

            <div class="transcript-title">{{ $report['heading'] }}</div>
            <div class="transcript-number">
                {{ __('academic_reports.transcript.number_prefix') }} {{ $student['transcript_number'] }}
            </div>

            <table class="meta-table" style="margin-bottom: 8px;">
                <tr>
                    <td style="width: 19%; font-weight: 700;">{{ __('academic_reports.transcript.meta.study_program') }}</td>
                    <td style="width: 34%;">: {{ $student['study_program'] }}</td>
                    <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.transcript.meta.nim') }}</td>
                    <td style="width: 30%;">: {{ $student['nim'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.transcript.meta.education_level') }}</td>
                    <td>: {{ $student['education_level'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.transcript.meta.full_name') }}</td>
                    <td>: {{ $student['full_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.transcript.meta.birth_place') }}</td>
                    <td>: {{ $student['birth_place'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.transcript.meta.entry_year') }}</td>
                    <td>: {{ $student['entry_year'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.transcript.meta.birth_date') }}</td>
                    <td colspan="3">: {{ $student['birth_date'] }}</td>
                </tr>
            </table>

            <!-- Dual Side-by-Side Course Tables -->
            <table class="transcript-dual-wrap">
                <tbody>
                    <tr>
                        <td style="width: 49.2%; padding-right: 4px;">
                            <table class="transcript-col-table">
                                <thead>
                                    <tr>
                                        <th style="width: 7%;">{{ __('academic_reports.transcript.columns.no') }}</th>
                                        <th style="width: 15%;">{{ __('academic_reports.transcript.columns.code') }}</th>
                                        <th class="text-left" style="width: 42%;">{{ __('academic_reports.transcript.columns.course_name') }}</th>
                                        <th style="width: 8%;">{{ __('academic_reports.transcript.columns.sks') }}</th>
                                        <th style="width: 8%;">{{ __('academic_reports.transcript.columns.hm') }}</th>
                                        <th style="width: 10%;">{{ __('academic_reports.transcript.columns.am') }}</th>
                                        <th style="width: 10%;">{{ __('academic_reports.transcript.columns.m') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($student['left_rows'] as $row)
                                        <tr>
                                            <td class="text-center">{{ $row['no'] }}</td>
                                            <td class="text-center">{{ $row['code'] }}</td>
                                            <td class="text-left">{{ $row['name'] }}</td>
                                            <td class="text-center">{{ $row['sks'] }}</td>
                                            <td class="text-center" style="font-weight: 600;">{{ $row['hm'] }}</td>
                                            <td class="text-center">{{ $row['am'] }}</td>
                                            <td class="text-center">{{ $row['m'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center" style="padding: 8px;">
                                                {{ __('academic_reports.transcript.empty_courses') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </td>
                        <td style="width: 49.2%; padding-left: 4px;">
                            <table class="transcript-col-table">
                                <thead>
                                    <tr>
                                        <th style="width: 7%;">{{ __('academic_reports.transcript.columns.no') }}</th>
                                        <th style="width: 15%;">{{ __('academic_reports.transcript.columns.code') }}</th>
                                        <th class="text-left" style="width: 42%;">{{ __('academic_reports.transcript.columns.course_name') }}</th>
                                        <th style="width: 8%;">{{ __('academic_reports.transcript.columns.sks') }}</th>
                                        <th style="width: 8%;">{{ __('academic_reports.transcript.columns.hm') }}</th>
                                        <th style="width: 10%;">{{ __('academic_reports.transcript.columns.am') }}</th>
                                        <th style="width: 10%;">{{ __('academic_reports.transcript.columns.m') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($student['right_rows'] as $row)
                                        <tr>
                                            <td class="text-center">{{ $row['no'] }}</td>
                                            <td class="text-center">{{ $row['code'] }}</td>
                                            <td class="text-left">{{ $row['name'] }}</td>
                                            <td class="text-center">{{ $row['sks'] }}</td>
                                            <td class="text-center" style="font-weight: 600;">{{ $row['hm'] }}</td>
                                            <td class="text-center">{{ $row['am'] }}</td>
                                            <td class="text-center">{{ $row['m'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center" style="padding: 8px;">-</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Thesis Title Strip -->
            <div class="thesis-box">
                <span style="font-weight: 700;">{{ __('academic_reports.transcript.thesis_label') }}</span>
                <span>{{ $student['thesis_title'] }}</span>
            </div>

            <!-- KETERANGAN + Academic Totals -->
            <table class="summary-wrap">
                <tr>
                    <td style="width: 46%; vertical-align: top; padding-right: 10px; font-size: 8.5px;">
                        <div style="font-weight: 700; margin-bottom: 2px;">{{ __('academic_reports.transcript.legend_title') }}</div>
                        <div>{{ __('academic_reports.transcript.legend.sks') }}</div>
                        <div>{{ __('academic_reports.transcript.legend.hm') }}</div>
                        <div>{{ __('academic_reports.transcript.legend.am') }}</div>
                        <div>{{ __('academic_reports.transcript.legend.m') }}</div>
                    </td>
                    <td style="width: 54%; vertical-align: top;">
                        <table class="summary-totals" style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: 700; background: #E6F2F8;">{{ __('academic_reports.transcript.totals.sks_taken') }}</td>
                                <td class="text-center" style="width: 24%;">{{ $student['total_sks_taken'] }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; background: #E6F2F8;">{{ __('academic_reports.transcript.totals.sks_passed') }}</td>
                                <td class="text-center">{{ $student['total_sks_passed'] }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; background: #E6F2F8;">{{ __('academic_reports.transcript.totals.quality_points') }}</td>
                                <td class="text-center">{{ $student['total_quality_points'] }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; background: #E6F2F8;">{{ __('academic_reports.transcript.totals.ipk') }}</td>
                                <td class="text-center" style="font-weight: 700;">{{ $student['ipk'] }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <!-- Bottom 2-Column University Leadership Signatures -->
            <table class="signature-table">
                <tr>
                    <td style="width: 50%; padding: 0 10px;">
                        <div>&nbsp;</div>
                        <div style="font-weight: 600;">{{ $student['vice_rector_1_label'] }}</div>
                        <div style="height: 48px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">
                            {{ $student['vice_rector_1_name'] ?: '........................................' }}
                        </div>
                    </td>
                    <td style="width: 50%; padding: 0 10px;">
                        <div>{{ $student['city_date_prefix'] }}</div>
                        <div style="font-weight: 600;">{{ $student['rector_label'] }}</div>
                        <div style="font-size: 9px;">{{ $student['institution_name'] }}</div>
                        <div style="height: 40px;"></div>
                        <div style="font-weight: 700; text-decoration: underline;">
                            {{ $student['rector_name'] ?: '........................................' }}
                        </div>
                    </td>
                </tr>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <div class="transcript-title">{{ $report['heading'] }}</div>
            <div class="notice-box text-center" style="margin-top: 10px;">
                {{ __('academic_reports.transcript.empty') }}
            </div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
