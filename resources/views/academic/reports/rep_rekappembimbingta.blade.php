@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        .recap-table thead th {
            background: #F4F4F5;
            color: #18181B;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Rekap Pembimbing TA (rep-rekappembimbingta); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.thesis_advisor_recap.meta.unit') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['unit_label'] }}</td>
                <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.thesis_advisor_recap.meta.cohort') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['cohort_label'] }}</td>
            </tr>
        </table>

        <table class="report-table recap-table">
            <thead>
                <tr>
                    <th style="width: 7%;">{{ __('academic_reports.thesis_advisor_recap.columns.no') }}</th>
                    <th style="width: 21%;">{{ __('academic_reports.thesis_advisor_recap.columns.nip') }}</th>
                    <th style="width: 30%;">{{ __('academic_reports.thesis_advisor_recap.columns.name') }}</th>
                    <th style="width: 24%;">{{ __('academic_reports.thesis_advisor_recap.columns.study_program') }}</th>
                    <th style="width: 18%;">{{ __('academic_reports.thesis_advisor_recap.columns.student_count') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['nip'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-left">{{ $row['study_program_name'] }}</td>
                        <td class="text-center">{{ $row['student_count'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.thesis_advisor_recap.empty') }}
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
