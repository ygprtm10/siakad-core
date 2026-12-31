@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .empty-warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 10px;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .course-list-table th,
        .course-list-table td {
            font-size: 8px;
            padding: 3px 4px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Daftar Mata Kuliah (rep-matakuliah, 15 columns); logic-free Blade template -->
    <div class="sheet">
        @if ($report['is_empty'])
            <div class="empty-warning-banner">
                {{ __('academic_reports.course_list.empty_banner') }}
            </div>
        @endif

        @include('academic.reports._kop')

        <h1 class="report-title" style="text-decoration: underline;">{{ $report['heading'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.course_list.meta.curriculum_year') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['curriculum_year'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.course_list.meta.course_type') }}</td>
                <td style="width: 32%;">: {{ $report['meta']['course_type_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic_reports.course_list.meta.unit') }}</td>
                <td>: {{ $report['meta']['unit_label'] }}</td>
                <td style="font-weight: 700;">{{ __('academic_reports.course_list.meta.course_group') }}</td>
                <td>: {{ $report['meta']['course_group_label'] }}</td>
            </tr>
        </table>

        <table class="report-table course-list-table">
            <thead>
                <tr>
                    <th style="width: 3.5%;">{{ __('academic_reports.course_list.columns.no') }}</th>
                    <th style="width: 7%;">{{ __('academic_reports.course_list.columns.code') }}</th>
                    <th class="text-left" style="width: 17%;">{{ __('academic_reports.course_list.columns.name') }}</th>
                    <th style="width: 5%;">{{ __('academic_reports.course_list.columns.total_sks') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.course_list.columns.sks_lecture') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.course_list.columns.sks_practicum') }}</th>
                    <th style="width: 6.5%;">{{ __('academic_reports.course_list.columns.sks_field_practice') }}</th>
                    <th style="width: 5.5%;">{{ __('academic_reports.course_list.columns.sks_simulation') }}</th>
                    <th class="text-left" style="width: 12%;">{{ __('academic_reports.course_list.columns.unit') }}</th>
                    <th class="text-left" style="width: 12%;">{{ __('academic_reports.course_list.columns.coordinator') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.course_list.columns.mku') }}</th>
                    <th style="width: 4%;">{{ __('academic_reports.course_list.columns.sap') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.course_list.columns.syllabus') }}</th>
                    <th style="width: 4.5%;">{{ __('academic_reports.course_list.columns.material') }}</th>
                    <th style="width: 3.5%;">{{ __('academic_reports.course_list.columns.diktat') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['code'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <td class="text-center" style="font-weight: 700;">{{ $row['total_sks'] }}</td>
                        <td class="text-center">{{ $row['sks_lecture'] }}</td>
                        <td class="text-center">{{ $row['sks_practicum'] }}</td>
                        <td class="text-center">{{ $row['sks_field_practice'] }}</td>
                        <td class="text-center">{{ $row['sks_simulation'] }}</td>
                        <td class="text-left">{{ $row['unit_name'] }}</td>
                        <td class="text-left">{{ $row['coordinator_name'] }}</td>
                        <td class="text-center">{{ $row['is_mku_label'] }}</td>
                        <td class="text-center">{{ $row['has_sap_label'] }}</td>
                        <td class="text-center">{{ $row['has_syllabus_label'] }}</td>
                        <td class="text-center">{{ $row['has_material_label'] }}</td>
                        <td class="text-center">{{ $row['has_diktat_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="text-center" style="padding: 12px;">
                            {{ __('academic_reports.course_list.empty_row') }}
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
