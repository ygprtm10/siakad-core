@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 {{ $report['orientation'] ?? 'portrait' }};
            margin: 10mm;
        }

        .status-count-total-row td {
            font-weight: 700;
            background: #F4F4F5;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 REKAP MAHASISWA BERDASARKAN STATUS (rep-statusmhs5thn); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.student_count_by_status.meta.study_program') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['unit_label'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.student_count_by_status.meta.academic_year') }}</td>
                <td style="width: 30%;">: {{ $report['meta']['period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.student_count_by_status.meta.cohort') }}</td>
                <td>: {{ $report['meta']['cohort_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.student_count_by_status.meta.status') }}</td>
                <td>: {{ $report['meta']['status_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 6%;">{{ __('academic_reports.student_count_by_status.columns.no') }}</th>
                    <th rowspan="2" class="text-left" style="width: 38%;">{{ __('academic_reports.student_count_by_status.columns.faculty_program') }}</th>
                    <th colspan="{{ count($report['cohort_years']) }}">{{ __('academic_reports.student_count_by_status.columns.cohort_group') }}</th>
                    <th rowspan="2" style="width: 10%;">{{ __('academic_reports.student_count_by_status.columns.total') }}</th>
                </tr>
                <tr>
                    @foreach ($report['cohort_years'] as $year)
                        <th>{{ $year }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['faculty_program_label'] }}</td>
                        @foreach ($row['year_counts'] as $count)
                            <td class="text-right">{{ $count }}</td>
                        @endforeach
                        <td class="text-right" style="font-weight: 600;">{{ $row['row_total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['total_colspan'] + 1 }}" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.student_count_by_status.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="status-count-total-row">
                    <td colspan="{{ $report['total_colspan'] }}" class="text-right">{{ __('academic_reports.student_count_by_status.columns.grand_total') }}</td>
                    <td class="text-right">{{ $report['grand_total'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
