@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .lecturer-list-table th,
        .lecturer-list-table td {
            font-size: 8.5px;
            padding: 3px 4px;
            word-wrap: break-word;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Daftar Dosen (rep-daftardosen); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.lecturer_list.meta.employee_type') }}</td>
                <td style="width: 32%;">: {{ $report['filter_meta']['employee_type'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.lecturer_list.meta.functional_position') }}</td>
                <td style="width: 32%;">: {{ $report['filter_meta']['functional_position'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_list.meta.rank_grade') }}</td>
                <td>: {{ $report['filter_meta']['rank_grade'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_list.meta.structural_position') }}</td>
                <td>: {{ $report['filter_meta']['structural_position'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_list.meta.last_education') }}</td>
                <td>: {{ $report['filter_meta']['last_education'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.lecturer_list.meta.active_status') }}</td>
                <td>: {{ $report['filter_meta']['active_status'] }}</td>
            </tr>
        </table>

        <table class="report-table lecturer-list-table">
            <thead>
                <tr>
                    <th style="width: 3%;">{{ __('academic_reports.lecturer_list.columns.no') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.lecturer_list.columns.nip') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.lecturer_list.columns.nidn') }}</th>
                    <th class="text-left">{{ __('academic_reports.lecturer_list.columns.name') }}</th>
                    <th style="width: 3%;">{{ __('academic_reports.lecturer_list.columns.gender') }}</th>
                    <th>{{ __('academic_reports.lecturer_list.columns.birth_place') }}</th>
                    <th>{{ __('academic_reports.lecturer_list.columns.birth_date') }}</th>
                    <th>{{ __('academic_reports.lecturer_list.columns.religion') }}</th>
                    <th class="text-left">{{ __('academic_reports.lecturer_list.columns.address') }}</th>
                    <th class="text-left">{{ __('academic_reports.lecturer_list.columns.email') }}</th>
                    <th>{{ __('academic_reports.lecturer_list.columns.phone') }}</th>
                    @if ($report['flags']['show_homebase'])
                        <th class="text-left">{{ __('academic_reports.lecturer_list.columns.homebase') }}</th>
                    @endif
                    @if ($report['flags']['show_employee_type'])
                        <th class="text-left">{{ __('academic_reports.lecturer_list.columns.employee_type') }}</th>
                    @endif
                    @if ($report['flags']['show_rank_grade'])
                        <th class="text-left">{{ __('academic_reports.lecturer_list.columns.rank_grade') }}</th>
                    @endif
                    @if ($report['flags']['show_last_education'])
                        <th>{{ __('academic_reports.lecturer_list.columns.last_education') }}</th>
                    @endif
                    @if ($report['flags']['show_functional_position'])
                        <th class="text-left">{{ __('academic_reports.lecturer_list.columns.functional_position') }}</th>
                    @endif
                    @if ($report['flags']['show_structural_position'])
                        <th class="text-left">{{ __('academic_reports.lecturer_list.columns.structural_position') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-center">{{ $row['nidn'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['gender'] }}</td>
                        <td class="text-left">{{ $row['birth_place'] }}</td>
                        <td class="text-center">{{ $row['birth_date_label'] }}</td>
                        <td class="text-center">{{ $row['religion'] }}</td>
                        <td class="text-left">{{ $row['address'] }}</td>
                        <td class="text-left">{{ $row['email'] }}</td>
                        <td class="text-center">{{ $row['phone'] }}</td>
                        @if ($report['flags']['show_homebase'])
                            <td class="text-left">{{ $row['homebase'] }}</td>
                        @endif
                        @if ($report['flags']['show_employee_type'])
                            <td class="text-left">{{ $row['employee_type'] }}</td>
                        @endif
                        @if ($report['flags']['show_rank_grade'])
                            <td class="text-left">{{ $row['rank_grade'] }}</td>
                        @endif
                        @if ($report['flags']['show_last_education'])
                            <td class="text-center">{{ $row['last_education'] }}</td>
                        @endif
                        @if ($report['flags']['show_functional_position'])
                            <td class="text-left">{{ $row['functional_position'] }}</td>
                        @endif
                        @if ($report['flags']['show_structural_position'])
                            <td class="text-left">{{ $row['structural_position'] }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['col_count'] }}" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.lecturer_list.empty') }}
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
