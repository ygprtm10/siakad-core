@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .krs-recap-title-stack {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .krs-recap-title-stack h1 {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .krs-recap-title-stack p {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
        }

        .krs-recap-footer-row td {
            font-weight: 700;
            background: #F4F4F5;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait LAPORAN REKAP KRS (rep-rekapkrs, 2-row grouped 7-leaf-col table); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="krs-recap-title-stack">
            <h1>{{ $report['heading'] }}</h1>
            <p>{{ $report['period_subheading'] }}</p>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 6%;">{{ __('academic_reports.krs_recap.columns.no') }}</th>
                    <th rowspan="2" class="text-left" style="width: 34%;">{{ __('academic_reports.krs_recap.columns.study_program') }}</th>
                    <th rowspan="2" style="width: 12%;">{{ __('academic_reports.krs_recap.columns.entry_year') }}</th>
                    <th colspan="2">{{ __('academic_reports.krs_recap.columns.taken_group') }}</th>
                    <th rowspan="2" style="width: 12%;">{{ __('academic_reports.krs_recap.columns.not_taken') }}</th>
                    <th rowspan="2" style="width: 12%;">{{ __('academic_reports.krs_recap.columns.total') }}</th>
                </tr>
                <tr>
                    <th style="width: 12%;">{{ __('academic_reports.krs_recap.columns.taken_valid') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.krs_recap.columns.taken_unvalid') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['study_program_label'] }}</td>
                        <td class="text-center">{{ $row['entry_year'] }}</td>
                        <td class="text-right">{{ $row['taken_valid'] }}</td>
                        <td class="text-right">{{ $row['taken_unvalid'] }}</td>
                        <td class="text-right">{{ $row['not_taken'] }}</td>
                        <td class="text-right">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.krs_recap.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="krs-recap-footer-row">
                    <td colspan="3" class="text-center">{{ __('academic_reports.krs_recap.totals.grand_total') }}</td>
                    <td class="text-right">{{ $report['totals']['sum_taken_valid'] }}</td>
                    <td class="text-right">{{ $report['totals']['sum_taken_unvalid'] }}</td>
                    <td class="text-right">{{ $report['totals']['sum_not_taken'] }}</td>
                    <td class="text-right">{{ $report['totals']['grand_total'] }}</td>
                </tr>
                <tr class="krs-recap-footer-row">
                    <td colspan="3" class="text-center">{{ __('academic_reports.krs_recap.totals.percentage') }}</td>
                    <td class="text-right">{{ $report['percentages']['pct_taken_valid'] }}</td>
                    <td class="text-right">{{ $report['percentages']['pct_taken_unvalid'] }}</td>
                    <td class="text-right">{{ $report['percentages']['pct_not_taken'] }}</td>
                    <td class="text-right">{{ $report['percentages']['pct_total'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
