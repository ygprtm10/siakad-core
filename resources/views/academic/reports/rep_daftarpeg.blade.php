@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .employee-list-heading {
            text-align: center;
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 4px 0 12px 0;
            letter-spacing: 0.02em;
        }

        .employee-list-table th,
        .employee-list-table td {
            font-size: 8.8px;
            padding: 4px 5px;
            word-wrap: break-word;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape LAPORAN DAFTAR PEGAWAI (rep-daftarpeg, 9 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="employee-list-heading">{{ $report['heading'] }}</h1>

        <table class="report-table employee-list-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic_reports.employee_list.columns.no') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.employee_list.columns.nip') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.employee_list.columns.nidn') }}</th>
                    <th class="text-left" style="width: 18%;">{{ __('academic_reports.employee_list.columns.name') }}</th>
                    <th class="text-left" style="width: 16%;">{{ __('academic_reports.employee_list.columns.homebase') }}</th>
                    <th class="text-left" style="width: 11%;">{{ __('academic_reports.employee_list.columns.birth_place') }}</th>
                    <th style="width: 10%;">{{ __('academic_reports.employee_list.columns.birth_date') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.employee_list.columns.phone') }}</th>
                    <th class="text-left" style="width: 11%;">{{ __('academic_reports.employee_list.columns.email') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no_label'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-center">{{ $row['nidn'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['homebase_label'] }}</td>
                        <td class="text-left">{{ $row['birth_place'] }}</td>
                        <td class="text-center">{{ $row['birth_date_label'] }}</td>
                        <td class="text-center">{{ $row['phone'] }}</td>
                        <td class="text-left">{{ $row['email'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.employee_list.empty') }}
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
