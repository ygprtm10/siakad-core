@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .class-block {
            margin-bottom: 14px;
        }

        .class-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
        }

        .class-meta td {
            padding: 3px 6px;
            font-size: 9px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Mahasiswa Tercekal Ujian (rep-cekalujian); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.exam_blocked.meta.period') }}</td>
                <td style="width: 32%;">: {{ $report['period_label'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.exam_blocked.meta.unit') }}</td>
                <td style="width: 32%;">: {{ $report['unit_label'] }}</td>
            </tr>
        </table>

        @forelse ($report['classes'] as $class)
            <div class="class-block">
                <table class="class-meta">
                    <tr>
                        <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.exam_blocked.meta.study_program') }}</td>
                        <td style="width: 44%;">: {{ $class['study_program_name'] }}</td>
                        <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.exam_blocked.meta.curriculum') }}</td>
                        <td style="width: 26%;">: {{ $class['curriculum_year'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_blocked.meta.course') }}</td>
                        <td>: {{ $class['course_label'] }}</td>
                        <td style="font-weight: 700;">{{ __('academic_reports.exam_blocked.meta.class_name') }}</td>
                        <td>: {{ $class['class_name'] }}</td>
                    </tr>
                </table>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">{{ __('academic_reports.exam_blocked.columns.no') }}</th>
                            <th style="width: 13%;">{{ __('academic_reports.exam_blocked.columns.nim') }}</th>
                            <th class="text-left" style="width: 22%;">{{ __('academic_reports.exam_blocked.columns.name') }}</th>
                            <th class="text-left" style="width: 18%;">{{ __('academic_reports.exam_blocked.columns.study_program') }}</th>
                            <th style="width: 9%;">{{ __('academic_reports.exam_blocked.columns.entry_year') }}</th>
                            <th class="text-left" style="width: 16.5%;">{{ __('academic_reports.exam_blocked.columns.uts_block') }}</th>
                            <th class="text-left" style="width: 16.5%;">{{ __('academic_reports.exam_blocked.columns.uas_block') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($class['rows'] as $row)
                            <tr>
                                <td class="text-center">{{ $row['no'] }}</td>
                                <td class="text-center">{{ $row['nim'] }}</td>
                                <td class="text-left">{{ $row['name'] }}</td>
                                <td class="text-left">{{ $row['study_program_name'] }}</td>
                                <td class="text-center">{{ $row['entry_year'] }}</td>
                                <td class="text-left">{{ $row['uts_reason'] }}</td>
                                <td class="text-left">{{ $row['uas_reason'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="notice-box text-center">
                {{ __('academic_reports.exam_blocked.empty') }}
            </div>
        @endforelse

        <div class="footer-meta">
            {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
