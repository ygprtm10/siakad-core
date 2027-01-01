@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .yudisium-title-line {
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            margin: 0 0 2px 0;
        }

        .yudisium-meta-line {
            text-align: center;
            font-size: 9px;
            font-weight: 600;
            margin: 0 0 2px 0;
        }

        .yudisium-table {
            table-layout: fixed;
            width: 100%;
            margin-top: 8px;
        }

        .yudisium-table th,
        .yudisium-table td {
            font-size: 7px;
            padding: 3px 3.5px;
            line-height: 1.25;
            word-wrap: break-word;
            vertical-align: middle;
        }

        .yudisium-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Daftar Peserta Yudisium (rep-yudisium, 14 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title" style="margin-bottom: 2px;">{{ $report['heading'] }}</h1>
        <p class="yudisium-title-line">{{ $report['unit_upper'] }}</p>
        <p class="yudisium-meta-line">{{ __('academic_reports.yudisium_participants.meta.yudisium_period') }}: {{ $report['yudisium_period_label'] }}</p>
        <p class="yudisium-meta-line">{{ __('academic_reports.yudisium_participants.meta.cohort') }}: {{ $report['cohort_label'] }}</p>

        <table class="report-table yudisium-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic_reports.yudisium_participants.columns.no') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.yudisium_participants.columns.nim') }}</th>
                    <th style="width: 10.5%;">{{ __('academic_reports.yudisium_participants.columns.name') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.yudisium_participants.columns.sk_date') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.yudisium_participants.columns.sk_number') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.yudisium_participants.columns.diploma_date') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.yudisium_participants.columns.diploma_number') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.yudisium_participants.columns.transcript_date') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.yudisium_participants.columns.transcript_number') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.yudisium_participants.columns.exit_date') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.yudisium_participants.columns.gpa') }}</th>
                    <th style="width: 8.5%;">{{ __('academic_reports.yudisium_participants.columns.pisn') }}</th>
                    <th style="width: 7.5%;">{{ __('academic_reports.yudisium_participants.columns.diploma_pickup_date') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.yudisium_participants.columns.predicate') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['sk_date_label'] }}</td>
                        <td class="text-center">{{ $row['sk_number'] }}</td>
                        <td class="text-center">{{ $row['diploma_date_label'] }}</td>
                        <td class="text-center">{{ $row['diploma_number'] }}</td>
                        <td class="text-center">{{ $row['transcript_date_label'] }}</td>
                        <td class="text-center">{{ $row['transcript_number'] }}</td>
                        <td class="text-center">{{ $row['exit_date_label'] }}</td>
                        <td class="text-center">{{ $row['gpa_label'] }}</td>
                        <td class="text-center">{{ $row['pisn'] }}</td>
                        <td class="text-center">{{ $row['diploma_pickup_date_label'] }}</td>
                        <td class="text-center">{{ $row['predicate_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.yudisium_participants.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
