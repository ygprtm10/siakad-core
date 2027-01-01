@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .guidance-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .guidance-meta td {
            padding: 2.5px 4px;
            font-size: 9.5px;
            vertical-align: top;
        }

        .guidance-table {
            table-layout: fixed;
            width: 100%;
        }

        .guidance-table th,
        .guidance-table td {
            font-size: 9px;
            padding: 4px 5px;
            word-wrap: break-word;
            vertical-align: top;
        }

        .guidance-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .guidance-advisor-line {
            margin: 0 0 2px 0;
        }

        .guidance-sign-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }

        .guidance-sign-wrap td {
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Bimbingan TA / Proposal (rep-bimbinganta, 5 cols); logic-free Blade template -->
    @forelse ($report['items'] as $item)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $item['report_title'] }}</h1>

            <table class="guidance-meta">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.thesis_guidance.meta.nim') }}</td>
                    <td style="width: 32%;">: {{ $item['nim'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.thesis_guidance.meta.study_program') }}</td>
                    <td style="width: 32%;">: {{ $item['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.thesis_guidance.meta.name') }}</td>
                    <td>: {{ $item['name'] }}</td>
                    <td style="font-weight: 700;">{{ $item['status_label_key'] }}</td>
                    <td>: {{ $item['status'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ $item['title_label'] }}</td>
                    <td>: {{ $item['title'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.thesis_guidance.meta.advisors') }}</td>
                    <td>
                        @forelse ($item['advisors'] as $advisorLine)
                            <p class="guidance-advisor-line">: {{ $advisorLine }}</p>
                        @empty
                            : -
                        @endforelse
                    </td>
                </tr>
            </table>

            <table class="report-table guidance-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.thesis_guidance.columns.no') }}</th>
                        <th style="width: 24%;">{{ __('academic_reports.thesis_guidance.columns.advisor') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.thesis_guidance.columns.date') }}</th>
                        <th style="width: 22%;">{{ __('academic_reports.thesis_guidance.columns.topic') }}</th>
                        <th style="width: 32%;">{{ __('academic_reports.thesis_guidance.columns.discussion') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($item['logs'] as $log)
                        <tr>
                            <td class="text-center">{{ $log['no'] }}</td>
                            <td class="text-left">{{ $log['advisor_name'] }}</td>
                            <td class="text-center">{{ $log['date_label'] }}</td>
                            <td class="text-left">{{ $log['topic'] }}</td>
                            <td class="text-left">{{ $log['discussion'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.thesis_guidance.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <table class="guidance-sign-wrap">
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="width: 40%; text-align: left;">
                        <div>{{ $item['city_date_label'] }}</div>
                        <div style="font-weight: 700;">{{ $item['head_title'] }}</div>
                        @if (! empty($item['signature_data_uri']))
                            <div style="margin: 6px 0;">
                                <img src="{{ $item['signature_data_uri'] }}" alt="Tanda Tangan" class="signature-img">
                            </div>
                        @else
                            <div style="height: 44px;"></div>
                        @endif
                        <div style="font-weight: 700; text-decoration: underline;">{{ $item['head_name'] ?: '-' }}</div>
                        @if (! empty($item['head_id_number']))
                            <div>{{ $item['head_id_label'] }} {{ $item['head_id_number'] }}</div>
                        @endif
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

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="report-table guidance-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.thesis_guidance.columns.no') }}</th>
                        <th style="width: 24%;">{{ __('academic_reports.thesis_guidance.columns.advisor') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.thesis_guidance.columns.date') }}</th>
                        <th style="width: 22%;">{{ __('academic_reports.thesis_guidance.columns.topic') }}</th>
                        <th style="width: 32%;">{{ __('academic_reports.thesis_guidance.columns.discussion') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="5" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_guidance.empty') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
