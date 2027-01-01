@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .empty-warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 12px;
            border-radius: 3px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait NILAI MATA KULIAH PER PERIODE (rep-nilaimk, 4 cols); logic-free Blade template -->
    <div class="sheet">
        @if (empty($report['rows']))
            <div class="empty-warning-banner">
                {{ __('academic_reports.course_period_grades.empty_banner') }}
            </div>
        @endif

        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 17%; font-weight: 700;">{{ __('academic_reports.course_period_grades.meta.course') }}</td>
                <td style="width: 33%;">: {{ $report['meta']['course_code'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.course_period_grades.meta.academic_period') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['period_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.course_period_grades.meta.study_program') }}</td>
                <td>: {{ $report['meta']['study_program_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.course_period_grades.meta.lecturer') }}</td>
                <td>: {{ $report['meta']['lecturer_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 18%;">{{ __('academic_reports.course_period_grades.columns.nim') }}</th>
                    <th class="text-left" style="width: 46%;">{{ __('academic_reports.course_period_grades.columns.name') }}</th>
                    <th style="width: 18%;">{{ __('academic_reports.course_period_grades.columns.grade') }}</th>
                    <th style="width: 18%;">{{ __('academic_reports.course_period_grades.columns.passed') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center" style="font-family: monospace;">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['grade_display'] }}</td>
                        <td class="text-center">{{ $row['passed_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.course_period_grades.empty_row') }}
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
