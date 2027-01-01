@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .grade-lock-total-row td {
            background: #F4F4F5;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait LAPORAN KUNCI NILAI PERKULIAHAN (rep-kuncinilai, 6 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.grade_lock.meta.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['period_label'] }}</td>
                <td style="width: 12%; font-weight: 700;">{{ __('academic_reports.grade_lock.meta.unit') }}</td>
                <td style="width: 38%;">: {{ $report['meta']['unit_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.grade_lock.columns.no') }}</th>
                    <th class="text-left" style="width: 24%;">{{ __('academic_reports.grade_lock.columns.study_program') }}</th>
                    <th class="text-left" style="width: 37%;">{{ __('academic_reports.grade_lock.columns.course') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.grade_lock.columns.executor') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.grade_lock.columns.lock_count') }}</th>
                    <th style="width: 11%;">{{ __('academic_reports.grade_lock.columns.unlock_count') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['study_program_label'] }}</td>
                        <td class="text-left">{{ $row['course_label'] }}</td>
                        <td class="text-right">{{ $row['executor_count'] }}</td>
                        <td class="text-right">{{ $row['lock_count'] }}</td>
                        <td class="text-right">{{ $row['unlock_count'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.grade_lock.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="grade-lock-total-row">
                    <td colspan="4" class="text-center">{{ __('academic_reports.grade_lock.columns.total') }}</td>
                    <td class="text-right">{{ $report['totals']['total_lock_count'] }}</td>
                    <td class="text-right">{{ $report['totals']['total_unlock_count'] }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
