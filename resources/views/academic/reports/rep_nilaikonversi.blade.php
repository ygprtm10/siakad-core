@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Nilai Konversi (rep-nilaikonversi); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.grade_conversion.meta.nim') }}</td>
                    <td style="width: 34%;">: {{ $student['nim'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.grade_conversion.meta.origin_university') }}</td>
                    <td style="width: 32%;">: {{ $student['origin_university'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.grade_conversion.meta.name') }}</td>
                    <td>: {{ $student['name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.grade_conversion.meta.origin_study_program') }}</td>
                    <td>: {{ $student['origin_study_program'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.grade_conversion.meta.study_program') }}</td>
                    <td>: {{ $student['study_program'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.grade_conversion.meta.entry_year') }}</td>
                    <td>: {{ $student['entry_year'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 4%;">{{ __('academic_reports.grade_conversion.columns.no') }}</th>
                        <th colspan="4" style="width: 42%;">{{ __('academic_reports.grade_conversion.columns.origin_group') }}</th>
                        <th colspan="6" style="width: 54%;">{{ __('academic_reports.grade_conversion.columns.target_group') }}</th>
                    </tr>
                    <tr>
                        <th style="width: 8%;">{{ __('academic_reports.grade_conversion.columns.code') }}</th>
                        <th class="text-left" style="width: 22%;">{{ __('academic_reports.grade_conversion.columns.course_name') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.grade_conversion.columns.sks') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.grade_conversion.columns.origin_grade') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.grade_conversion.columns.code') }}</th>
                        <th class="text-left" style="width: 22%;">{{ __('academic_reports.grade_conversion.columns.course_name') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.grade_conversion.columns.sks') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.grade_conversion.columns.hm') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.grade_conversion.columns.am') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.grade_conversion.columns.mutu') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($student['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['origin_code'] }}</td>
                            <td class="text-left">{{ $row['origin_name'] }}</td>
                            <td class="text-center">{{ $row['origin_sks'] }}</td>
                            <td class="text-center">{{ $row['origin_grade'] }}</td>
                            <td class="text-center">{{ $row['target_code'] }}</td>
                            <td class="text-left">{{ $row['target_name'] }}</td>
                            <td class="text-center">{{ $row['target_sks'] }}</td>
                            <td class="text-center" style="font-weight: 600;">{{ $row['target_hm'] }}</td>
                            <td class="text-center">{{ $row['target_am'] }}</td>
                            <td class="text-center">{{ $row['target_mutu'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #E6F2F8; font-weight: 700;">
                        <td colspan="3" class="text-right">{{ __('academic_reports.grade_conversion.columns.subtotal') }}</td>
                        <td class="text-center">{{ $student['total_origin_sks'] }}</td>
                        <td colspan="3"></td>
                        <td class="text-center">{{ $student['total_target_sks'] }}</td>
                        <td colspan="2"></td>
                        <td class="text-center">{{ $student['total_mutu'] }}</td>
                    </tr>
                </tfoot>
            </table>

            @if ($report['use_signature'])
                <table class="signature-table">
                    <tr>
                        <td style="width: 62%;"></td>
                        <td style="width: 38%;">
                            <div>{{ $student['city_date_label'] }}</div>
                            <div style="font-weight: 600; margin-top: 2px;">{{ $student['head_title'] }}</div>
                            @if (! empty($student['signature_data_uri']))
                                <div style="margin: 6px 0;">
                                    <img src="{{ $student['signature_data_uri'] }}" alt="Signature" class="signature-img">
                                </div>
                            @else
                                <div style="height: 48px;"></div>
                            @endif
                            <div style="font-weight: 700; text-decoration: underline;">{{ $student['head_name'] }}</div>
                            @if ($student['head_id_full'] !== '')
                                <div style="margin-top: 2px;">{{ $student['head_id_full'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            @endif

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="report-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 4%;">{{ __('academic_reports.grade_conversion.columns.no') }}</th>
                        <th colspan="4" style="width: 42%;">{{ __('academic_reports.grade_conversion.columns.origin_group') }}</th>
                        <th colspan="6" style="width: 54%;">{{ __('academic_reports.grade_conversion.columns.target_group') }}</th>
                    </tr>
                    <tr>
                        <th>{{ __('academic_reports.grade_conversion.columns.code') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.course_name') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.sks') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.origin_grade') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.code') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.course_name') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.sks') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.hm') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.am') }}</th>
                        <th>{{ __('academic_reports.grade_conversion.columns.mutu') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 14px;">
                            {{ __('academic_reports.grade_conversion.empty') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
