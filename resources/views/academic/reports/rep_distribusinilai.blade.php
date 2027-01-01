@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .sym-ok {
            font-family: 'DejaVu Sans', sans-serif;
            color: #16a34a;
            font-weight: 700;
            font-size: 11px;
        }

        .sym-no {
            font-family: 'DejaVu Sans', sans-serif;
            color: #dc2626;
            font-weight: 700;
            font-size: 11px;
        }

        .dist-sign-block {
            width: 100%;
            margin-top: 16px;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.5;
        }

        .dist-sign-block .dist-sign-unit {
            font-weight: 700;
            margin-top: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Distribusi Nilai (rep-distribusinilai, 8 cols); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.grade_distribution.meta.period') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['period_label'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.grade_distribution.meta.unit') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['unit_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.grade_distribution.meta.lecturer') }}</td>
                <td>: {{ $report['meta']['lecturer_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.grade_distribution.meta.status') }}</td>
                <td>: {{ $report['meta']['filled_label'] }} / {{ $report['meta']['locked_label'] }}</td>
            </tr>
        </table>

        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">{{ __('academic_reports.grade_distribution.columns.no') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.grade_distribution.columns.curriculum') }}</th>
                    <th class="text-left" style="width: 29%;">{{ __('academic_reports.grade_distribution.columns.course') }}</th>
                    <th style="width: 9%;">{{ __('academic_reports.grade_distribution.columns.class_name') }}</th>
                    <th class="text-left" style="width: 27%;">{{ __('academic_reports.grade_distribution.columns.lecturers') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.grade_distribution.columns.is_filled') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.grade_distribution.columns.percentage') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.grade_distribution.columns.is_locked') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['curriculum_year'] }}</td>
                        <td class="text-left">{{ $row['course_label'] }}</td>
                        <td class="text-center">{{ $row['class_name'] }}</td>
                        <td class="text-left">
                            @forelse ($row['lecturers'] as $lecturerLine)
                                <div>{{ $lecturerLine }}</div>
                            @empty
                                <span>-</span>
                            @endforelse
                        </td>
                        <td class="text-center">
                            @if ($row['is_filled'])
                                <span class="sym-ok">&#10003;</span>
                            @else
                                <span class="sym-no">&#215;</span>
                            @endif
                        </td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['filled_percentage_label'] }}</td>
                        <td class="text-center">
                            @if ($row['is_locked'])
                                <span class="sym-ok">&#10003;</span>
                            @else
                                <span class="sym-no">&#215;</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.grade_distribution.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="dist-sign-block">
            <div>{{ $report['city_date_label'] }}</div>
            <div class="dist-sign-unit">{{ $report['meta']['unit_label'] }}</div>
        </div>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
