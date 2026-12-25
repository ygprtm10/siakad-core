@extends('academic.reports._layout')

@section('content')
    <!-- Printable Laporan Jumlah Mahasiswa Tugas Akhir (rep-totalmhsskripsi); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 600;">{{ __('academic.reports_final_level.final_thesis_total_students.fields.academic_period') }}</td>
                <td>: {{ $report['meta']['academic_period'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic.reports_final_level.final_thesis_total_students.columns.no') }}</th>
                    <th style="width: 12%;">{{ __('academic.reports_final_level.final_thesis_total_students.columns.code') }}</th>
                    <th style="width: 34%;">{{ __('academic.reports_final_level.final_thesis_total_students.columns.study_program') }}</th>
                    <th style="width: 9%;">{{ __('academic.final_theses.statuses.active') }}</th>
                    <th style="width: 9%;">{{ __('academic.final_theses.statuses.completed') }}</th>
                    <th style="width: 9%;">{{ __('academic.final_theses.statuses.failed') }}</th>
                    <th style="width: 11%;">{{ __('academic.final_theses.statuses.cancelled') }}</th>
                    <th style="width: 10%;">{{ __('academic.reports_final_level.final_thesis_total_students.columns.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['faculty_groups'] as $group)
                    <tr style="background: #F4F4F5; font-weight: 700;">
                        <td colspan="8" class="text-left">{{ $group['faculty_name'] }}</td>
                    </tr>
                    @foreach ($group['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['program_code'] }}</td>
                            <td class="text-left">{{ $row['study_program'] }}</td>
                            <td class="text-center">{{ $row['active'] }}</td>
                            <td class="text-center">{{ $row['completed'] }}</td>
                            <td class="text-center">{{ $row['failed'] }}</td>
                            <td class="text-center">{{ $row['cancelled'] }}</td>
                            <td class="text-center" style="font-weight: 700;">{{ $row['total'] }}</td>
                        </tr>
                    @endforeach
                    <tr style="background: #FAFAFA; font-weight: 600;">
                        <td colspan="3" class="text-right">
                            {{ __('academic.reports_final_level.final_thesis_total_students.subtotal_label', ['faculty' => $group['faculty_name']]) }}
                        </td>
                        <td class="text-center">{{ $group['subtotal']['active'] }}</td>
                        <td class="text-center">{{ $group['subtotal']['completed'] }}</td>
                        <td class="text-center">{{ $group['subtotal']['failed'] }}</td>
                        <td class="text-center">{{ $group['subtotal']['cancelled'] }}</td>
                        <td class="text-center">{{ $group['subtotal']['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">
                            {{ __('academic.reports_final_level.final_thesis_total_students.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (! empty($report['faculty_groups']))
                <tfoot>
                    <tr style="background: #E4E4E7; font-weight: 700;">
                        <td colspan="3" class="text-right">{{ __('academic.reports_final_level.final_thesis_total_students.total_label') }}</td>
                        <td class="text-center">{{ $report['totals']['active'] }}</td>
                        <td class="text-center">{{ $report['totals']['completed'] }}</td>
                        <td class="text-center">{{ $report['totals']['failed'] }}</td>
                        <td class="text-center">{{ $report['totals']['cancelled'] }}</td>
                        <td class="text-center">{{ $report['totals']['total'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
