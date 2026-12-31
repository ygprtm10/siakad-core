@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .biodata-table {
            table-layout: fixed;
            width: 100%;
        }

        .biodata-table th,
        .biodata-table td {
            font-size: 7.8px;
            padding: 3px 3px;
            line-height: 1.25;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .biodata-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
        }

        .sym-ok {
            font-family: 'DejaVu Sans', sans-serif;
            color: #16a34a;
            font-weight: 700;
            font-size: 10px;
        }

        .sym-no {
            font-family: 'DejaVu Sans', sans-serif;
            color: #dc2626;
            font-weight: 700;
            font-size: 10px;
        }

        .unit-sign-block {
            width: 100%;
            margin-top: 14px;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.45;
        }

        .unit-sign-block .unit-sign-name {
            font-weight: 700;
            margin-top: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Kelengkapan Biodata Dosen (rep-kelengkapanbiodosen, 15 cols); logic-free Blade template -->
    @foreach ($report['sections'] as $section)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.lecturer_biodata_completeness.meta.study_program') }}</td>
                    <td style="width: 38%;">: {{ $section['unit_name'] }}</td>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.lecturer_biodata_completeness.meta.employee_type') }}</td>
                    <td style="width: 34%;">: {{ $report['meta']['employee_type_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.lecturer_biodata_completeness.meta.active_status') }}</td>
                    <td colspan="3">: {{ $report['meta']['active_status_label'] }}</td>
                </tr>
            </table>

            <table class="report-table biodata-table">
                <thead>
                    <tr>
                        <th style="width: 3.2%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.no') }}</th>
                        <th style="width: 9.8%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.nip') }}</th>
                        <th class="text-left" style="width: 15%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.name') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.nidn') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.birth_place') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.birth_date') }}</th>
                        <th style="width: 5.2%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.religion') }}</th>
                        <th style="width: 6.2%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.address') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.phone') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.campus_email') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.personal_email') }}</th>
                        <th style="width: 6.3%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.functional_position') }}</th>
                        <th style="width: 6.3%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.structural_position') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.last_education') }}</th>
                        <th style="width: 6.5%;">{{ __('academic_reports.lecturer_biodata_completeness.columns.origin_university') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($section['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nip'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">@if ($row['has_nidn'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_birth_place'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_birth_date'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_religion'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_address'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_phone'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_campus_email'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_personal_email'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_functional_position'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_structural_position'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_last_education'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                            <td class="text-center">@if ($row['has_origin_university'])<span class="sym-ok">&#10003;</span>@else<span class="sym-no">&#215;</span>@endif</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.lecturer_biodata_completeness.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="unit-sign-block">
                <div>{{ $report['meta']['city_date_label'] }}</div>
                <div class="unit-sign-name">{{ $section['unit_name'] }}</div>
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforeach
@endsection
