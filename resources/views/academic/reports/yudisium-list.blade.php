@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Daftar Yudisium (rep-yudisium); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('yudisium.reports.yudisium_list.fields.yudisium_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['yudisium_period'] }}</td>
                <td style="width: 22%; font-weight: 600;">{{ __('yudisium.reports.yudisium_list.fields.diploma_collection_status') }}</td>
                <td style="width: 28%;">: {{ $report['meta']['diploma_collection_status'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('yudisium.reports.yudisium_list.fields.unit') }}</td>
                <td>: {{ $report['meta']['unit'] }}</td>
                <td style="font-weight: 600;">{{ __('yudisium.reports.yudisium_list.fields.entry_year') }}</td>
                <td>: {{ $report['meta']['entry_year'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('yudisium.reports.yudisium_list.columns.no') }}</th>
                    <th style="width: 8%;">{{ __('yudisium.reports.yudisium_list.columns.nim') }}</th>
                    <th style="width: 13%;">{{ __('yudisium.reports.yudisium_list.columns.student_name') }}</th>
                    <th style="width: 12%;">{{ __('yudisium.reports.yudisium_list.columns.study_program') }}</th>
                    <th style="width: 5%;">{{ __('yudisium.reports.yudisium_list.columns.entry_year') }}</th>
                    <th style="width: 10%;">{{ __('yudisium.reports.yudisium_list.columns.sk_number') }}</th>
                    <th style="width: 7%;">{{ __('yudisium.reports.yudisium_list.columns.graduation_date') }}</th>
                    <th style="width: 10%;">{{ __('yudisium.reports.yudisium_list.columns.diploma_number') }}</th>
                    <th style="width: 11%;">{{ __('yudisium.reports.yudisium_list.columns.pisn_number') }}</th>
                    <th style="width: 8%;">{{ __('yudisium.reports.yudisium_list.columns.diploma_status') }}</th>
                    <th style="width: 5%;">{{ __('yudisium.reports.yudisium_list.columns.ipk') }}</th>
                    <th style="width: 8%;">{{ __('yudisium.reports.yudisium_list.columns.predicate') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['student_name'] }}</td>
                        <td class="text-left">{{ $row['study_program'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-left">{{ $row['sk_number'] }}</td>
                        <td class="text-center">{{ $row['graduation_date'] }}</td>
                        <td class="text-left">{{ $row['diploma_number'] }}</td>
                        <td class="text-left">{{ $row['pisn_number'] }}</td>
                        <td class="text-center">{{ $row['diploma_status'] }}</td>
                        <td class="text-center">{{ $row['ipk'] }}</td>
                        <td class="text-center">{{ $row['predicate'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 10px;">
                            {{ __('yudisium.reports.yudisium_list.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
