@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .kkn-title-wrap {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .kkn-title {
            font-size: 13px;
            font-weight: 700;
            margin: 0 0 2px 0;
            color: #18181B;
        }

        .kkn-subtitle {
            font-size: 10.5px;
            font-weight: 600;
            margin: 0;
            color: #3F3F46;
        }

        .kkn-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
        }

        .kkn-sign-block {
            width: 100%;
            margin-top: 18px;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.5;
        }

        .kkn-sign-block .kkn-sign-prodi {
            font-weight: 700;
            margin-top: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Nilai KKN (rep-nilaikkn, 7 cols, neutral header); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <div class="kkn-title-wrap">
            <h1 class="kkn-title">{{ $report['heading'] }}</h1>
            <p class="kkn-subtitle">{{ $report['subheading'] }}</p>
        </div>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.kkn_grades.meta.study_program') }}</td>
                <td style="width: 82%;">: {{ $report['meta']['study_program_name'] }}</td>
            </tr>
        </table>

        <table class="report-table kkn-table">
            <thead>
                <tr>
                    <th style="width: 6%;">{{ __('academic_reports.kkn_grades.columns.no') }}</th>
                    <th style="width: 16%;">{{ __('academic_reports.kkn_grades.columns.nim') }}</th>
                    <th class="text-left" style="width: 34%;">{{ __('academic_reports.kkn_grades.columns.name') }}</th>
                    <th style="width: 8%;">{{ __('academic_reports.kkn_grades.columns.sks') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.kkn_grades.columns.numeric_score') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.kkn_grades.columns.letter_grade') }}</th>
                    <th style="width: 12%;">{{ __('academic_reports.kkn_grades.columns.grade_point') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center" style="font-family: monospace;">{{ $row['nim'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['sks'] }}</td>
                        <td class="text-center">{{ $row['numeric_score_label'] }}</td>
                        <td class="text-center" style="font-weight: 600;">{{ $row['letter_grade'] }}</td>
                        <td class="text-center">{{ $row['grade_point_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.kkn_grades.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="kkn-sign-block">
            <div>{{ $report['city_date_label'] }}</div>
            <div class="kkn-sign-prodi">{{ $report['meta']['study_program_name'] }}</div>
        </div>

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
