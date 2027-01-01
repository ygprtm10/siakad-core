@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .rekapmhs-table th,
        .rekapmhs-table td {
            font-size: 9px;
            padding: 4px 5px;
        }

        .rekapmhs-total-row td {
            font-weight: 700;
            background: #F4F4F5;
        }

        .rekapmhs-sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .rekapmhs-sign-table td {
            font-size: 9.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait REKAP MAHASISWA PERIODE (rep-rekapmhsprodi, 11 leaf cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.student_recap_by_program.meta.study_program') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['study_program_name'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.student_recap_by_program.meta.entry_year') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['entry_year_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_recap_by_program.meta.admission_wave') }}</td>
                <td>: {{ $report['meta']['wave_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.student_recap_by_program.meta.admission_path') }}</td>
                <td>: {{ $report['meta']['path_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_recap_by_program.meta.study_system') }}</td>
                <td colspan="3">: {{ $report['meta']['study_system_label'] }}</td>
            </tr>
        </table>

        <table class="report-table rekapmhs-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 5%;">{{ __('academic_reports.student_recap_by_program.columns.no') }}</th>
                    <th rowspan="2" class="text-left" style="width: 32%;">{{ __('academic_reports.student_recap_by_program.columns.prodi') }}</th>
                    <th colspan="3">{{ __('academic_reports.student_recap_by_program.columns.new_students') }}</th>
                    <th colspan="3">{{ __('academic_reports.student_recap_by_program.columns.graduates') }}</th>
                    <th colspan="3">{{ __('academic_reports.student_recap_by_program.columns.current_students') }}</th>
                </tr>
                <tr>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.male') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.female') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.total') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.male') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.female') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.total') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.male') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.female') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.student_recap_by_program.columns.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['study_program_name'] }}</td>
                        <td class="text-right">{{ $row['new_l'] }}</td>
                        <td class="text-right">{{ $row['new_p'] }}</td>
                        <td class="text-right">{{ $row['new_total'] }}</td>
                        <td class="text-right">{{ $row['grad_l'] }}</td>
                        <td class="text-right">{{ $row['grad_p'] }}</td>
                        <td class="text-right">{{ $row['grad_total'] }}</td>
                        <td class="text-right">{{ $row['cur_l'] }}</td>
                        <td class="text-right">{{ $row['cur_p'] }}</td>
                        <td class="text-right">{{ $row['cur_total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.student_recap_by_program.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($report['rows']) > 0)
                <tfoot>
                    <tr class="rekapmhs-total-row">
                        <td colspan="2" class="text-center">{{ __('academic_reports.student_recap_by_program.total_label') }}</td>
                        <td class="text-right">{{ $report['totals']['new_l'] }}</td>
                        <td class="text-right">{{ $report['totals']['new_p'] }}</td>
                        <td class="text-right">{{ $report['totals']['new_total'] }}</td>
                        <td class="text-right">{{ $report['totals']['grad_l'] }}</td>
                        <td class="text-right">{{ $report['totals']['grad_p'] }}</td>
                        <td class="text-right">{{ $report['totals']['grad_total'] }}</td>
                        <td class="text-right">{{ $report['totals']['cur_l'] }}</td>
                        <td class="text-right">{{ $report['totals']['cur_p'] }}</td>
                        <td class="text-right">{{ $report['totals']['cur_total'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <table class="rekapmhs-sign-table">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: right;">
                    <div>{{ $report['city_date_label'] }}</div>
                    <div style="font-weight: 700; margin-top: 2px;">{{ $report['signer_unit_label'] }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
