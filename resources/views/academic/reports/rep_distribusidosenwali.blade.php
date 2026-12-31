@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 {{ $report['orientation'] ?? 'portrait' }};
            margin: 10mm;
        }

        .dist-title-stack {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .dist-title-stack h1 {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }

        .dist-title-stack p {
            font-size: 10.5px;
            font-weight: 600;
            margin: 1px 0;
        }

        .dist-table th,
        .dist-table td {
            font-size: 9.5px;
            padding: 4px 6px;
        }

        .total-row td {
            background: #F4F4F5;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable Distribusi Dosen Wali (rep-distribusidosenwali); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="dist-title-stack">
            <h1>{{ $report['heading'] }}</h1>
            <p>{{ $report['unit_subtitle'] }}</p>
            <p>{{ $report['period_subtitle'] }}</p>
        </div>

        <table class="report-table dist-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 5%;">{{ __('academic_reports.advisor_distribution.columns.no') }}</th>
                    <th rowspan="2" class="text-left">{{ __('academic_reports.advisor_distribution.columns.lecturer') }}</th>
                    <th colspan="{{ $report['cohort_colspan'] }}">{{ __('academic_reports.advisor_distribution.columns.cohort') }}</th>
                    <th rowspan="2" style="width: 9%;">{{ __('academic_reports.advisor_distribution.columns.total') }}</th>
                </tr>
                <tr>
                    @if ($report['has_cohorts'])
                        @foreach ($report['cohort_years'] as $year)
                            <th style="width: 7%;">{{ $year }}</th>
                        @endforeach
                    @else
                        <th>-</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['lecturer_label'] }}</td>
                        @if ($report['has_cohorts'])
                            @foreach ($row['cohort_counts'] as $count)
                                <td class="text-center">{{ $count }}</td>
                            @endforeach
                        @else
                            <td class="text-center">0</td>
                        @endif
                        <td class="text-center" style="font-weight: 700;">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['total_col_count'] }}" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.advisor_distribution.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="2" class="text-center">{{ __('academic_reports.advisor_distribution.columns.total') }}</td>
                    @if ($report['has_cohorts'])
                        @foreach ($report['cohort_totals'] as $cohortTotal)
                            <td class="text-center">{{ $cohortTotal }}</td>
                        @endforeach
                    @else
                        <td class="text-center">0</td>
                    @endif
                    <td class="text-center">{{ $report['grand_total'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
