@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .wisuda-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .wisuda-meta td {
            padding: 2px 4px;
            font-size: 9.5px;
            vertical-align: top;
        }

        .wisuda-table {
            table-layout: fixed;
            width: 100%;
            border-collapse: collapse;
        }

        .wisuda-table th,
        .wisuda-table td {
            font-size: 8px;
            padding: 3.5px 4px;
            line-height: 1.3;
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: middle;
        }

        .wisuda-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
        }

        .wisuda-photo-col,
        .wisuda-photo-cell {
            width: 20mm;
            max-width: 20mm;
            text-align: center;
            vertical-align: middle;
            padding: 3px;
        }

        .wisuda-photo-img {
            display: block;
            margin: 0 auto;
            width: auto;
            height: auto;
            max-width: 17mm;
            max-height: 23mm;
        }

        .wisuda-sign-cell {
            height: 24mm;
            vertical-align: bottom;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Daftar Wisuda / Yudisium (rep-daftarwisuda, 11 leaf cols, fixed-width proportional photo); logic-free Blade template -->
    @foreach ($report['groups'] as $group)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $group['report_title'] }}</h1>

            <table class="wisuda-meta">
                <tr>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.graduation_yudisium_list.meta.study_program') }}</td>
                    <td>: {{ $group['study_program_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.graduation_yudisium_list.meta.period') }}</td>
                    <td>: {{ $group['yudisium_period_label'] }}</td>
                </tr>
            </table>

            <table class="report-table wisuda-table">
                <colgroup>
                    <col style="width: 3%;">
                    <col style="width: 9%;">
                    <col style="width: 8%;">
                    <col style="width: 8.5%;">
                    <col style="width: 11.5%;">
                    <col style="width: 8.5%;">
                    <col style="width: 20.5%;">
                    <col style="width: 4.5%;">
                    <col class="wisuda-photo-col" style="width: 20mm;">
                    <col style="width: 9.5%;">
                    <col style="width: 9.5%;">
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.no') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.yudisium_period') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.yudisium_date') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.nim') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.name') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.phone') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.thesis_title') }}</th>
                        <th rowspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.gpa') }}</th>
                        <th rowspan="2" class="wisuda-photo-col" style="width: 20mm; max-width: 20mm;">{{ __('academic_reports.graduation_yudisium_list.columns.photo') }}</th>
                        <th colspan="2">{{ __('academic_reports.graduation_yudisium_list.columns.signature_group') }}</th>
                    </tr>
                    <tr>
                        <th>{{ __('academic_reports.graduation_yudisium_list.columns.graduation_sign') }}</th>
                        <th>{{ __('academic_reports.graduation_yudisium_list.columns.transcript_pickup_sign') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($group['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['yudisium_period_label'] }}</td>
                            <td class="text-center">{{ $row['yudisium_date_label'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['phone'] }}</td>
                            <td class="text-left">{{ $row['thesis_title'] }}</td>
                            <td class="text-center">{{ $row['gpa_label'] }}</td>
                            <td class="wisuda-photo-cell" style="width: 20mm; max-width: 20mm; text-align: center; vertical-align: middle; padding: 3px;">
                                <img
                                    src="{{ $row['photo_data_uri'] }}"
                                    alt="{{ $row['name'] }}"
                                    class="wisuda-photo-img"
                                    style="display: block; margin: 0 auto; width: auto; height: auto; max-width: 17mm; max-height: 23mm;"
                                >
                            </td>
                            <td class="wisuda-sign-cell"></td>
                            <td class="wisuda-sign-cell"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.graduation_yudisium_list.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforeach
@endsection
