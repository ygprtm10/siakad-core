@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .report-title-stack {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .report-title-stack h1 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .report-title-stack p {
            font-size: 10px;
            font-weight: 700;
            margin: 1px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Detail Mahasiswa Mengulang Mata Kuliah (rep-mhsmkmengulang); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="report-title-stack">
            <h1>{{ $report['heading'] }}</h1>
            <p>{{ $report['course_subtitle'] }}</p>
            <p>{{ $report['period_label'] }}</p>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 8%;">{{ __('academic_reports.repeating_course_students.columns.no') }}</th>
                    <th class="text-left">{{ __('academic_reports.repeating_course_students.columns.student') }}</th>
                    <th style="width: 28%;">{{ __('academic_reports.repeating_course_students.columns.repeating_period') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['student_label'] }}</td>
                        <td class="text-center">{{ $row['repeating_period_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.repeating_course_students.empty') }}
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
