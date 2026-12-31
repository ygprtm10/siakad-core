@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        .student-list-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: auto;
        }

        .student-list-table thead {
            display: table-header-group;
        }

        .student-list-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .student-list-table th,
        .student-list-table td {
            border: 1px solid #18181B;
            padding: 2.5px 3px;
            font-size: 7.5px;
            line-height: 1.25;
            vertical-align: top;
            word-break: break-word;
        }

        .student-list-table thead th {
            background: #E6F2F8;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .student-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .student-meta-table td {
            padding: 1.5px 4px;
            font-size: 8.5px;
            vertical-align: top;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Laporan Daftar Mahasiswa (rep-daftarmhs); logic-free Blade template -->
    @foreach ($report['pages'] as $pageRows)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="student-meta-table">
                <tr>
                    <td style="width: 15%; font-weight: 600;">{{ __('academic_reports.student_list.meta.study_program') }}</td>
                    <td style="width: 35%;">: {{ $report['meta']['study_program'] }}</td>
                    <td style="width: 15%; font-weight: 600;">{{ __('academic_reports.student_list.meta.entry_period') }}</td>
                    <td style="width: 35%;">: {{ $report['meta']['entry_period'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.student_status') }}</td>
                    <td>: {{ $report['meta']['student_status'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.lecture_system') }}</td>
                    <td>: {{ $report['meta']['lecture_system'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.class_group') }}</td>
                    <td>: {{ $report['meta']['class_group'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.admission_track') }}</td>
                    <td>: {{ $report['meta']['admission_track'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.admission_wave') }}</td>
                    <td>: {{ $report['meta']['admission_wave'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.concentration') }}</td>
                    <td>: {{ $report['meta']['concentration'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.semester_period') }}</td>
                    <td>: {{ $report['meta']['semester_period'] }}</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.student_list.meta.semester_status') }}</td>
                    <td>: {{ $report['meta']['semester_status'] }}</td>
                </tr>
            </table>

            <table class="student-list-table">
                <thead>
                    <tr>
                        <th style="width: 2.5%;">{{ __('academic_reports.student_list.columns.no') }}</th>
                        <th style="width: 6.5%;">{{ __('academic_reports.student_list.columns.nim') }}</th>
                        <th style="width: 9%;">{{ __('academic_reports.student_list.columns.full_name') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.student_list.columns.nik') }}</th>
                        <th style="width: 2.5%;">{{ __('academic_reports.student_list.columns.gender') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.student_list.columns.mother_name') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_list.columns.religion') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.student_list.columns.class_group') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.student_list.columns.concentration') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.student_list.columns.birth_place') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.student_list.columns.birth_date') }}</th>
                        <th style="width: 9.5%;">{{ __('academic_reports.student_list.columns.address') }}</th>
                        <th style="width: 5.5%;">{{ __('academic_reports.student_list.columns.phone') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.student_list.columns.campus_email') }}</th>
                        <th style="width: 7%;">{{ __('academic_reports.student_list.columns.personal_email') }}</th>
                        <th style="width: 4.5%;">{{ __('academic_reports.student_list.columns.special_needs') }}</th>
                        <th style="width: 5%;">{{ __('academic_reports.student_list.columns.e_diploma_birth_date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pageRows as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['full_name'] }}</td>
                            <td class="text-center">{{ $row['nik'] }}</td>
                            <td class="text-center">{{ $row['gender'] }}</td>
                            <td class="text-left">{{ $row['mother_name'] }}</td>
                            <td class="text-center">{{ $row['religion'] }}</td>
                            <td class="text-center">{{ $row['class_group'] }}</td>
                            <td class="text-left">{{ $row['concentration'] }}</td>
                            <td class="text-left">{{ $row['birth_place'] }}</td>
                            <td class="text-center">{{ $row['birth_date'] }}</td>
                            <td class="text-left">{{ $row['address'] }}</td>
                            <td class="text-center">{{ $row['phone'] }}</td>
                            <td class="text-left">{{ $row['campus_email'] }}</td>
                            <td class="text-left">{{ $row['personal_email'] }}</td>
                            <td class="text-center">{{ $row['special_needs'] }}</td>
                            <td class="text-center">{{ $row['e_diploma_birth_date'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="17" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.student_list.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($loop->last)
                <table class="signature-table">
                    <tr>
                        <td style="width: 68%;"></td>
                        <td style="width: 32%;">
                            <div>{{ $report['footer_date_label'] }}</div>
                            <div style="font-weight: 700; margin-top: 2px;">{{ $report['footer_study_program'] }}</div>
                            @if ($report['use_signature'])
                                <div style="height: 46px;"></div>
                                <div style="font-weight: 700; text-decoration: underline;">
                                    {{ $report['kop']['signatory']['name'] ?: '........................................' }}
                                </div>
                                @if (! empty($report['kop']['signatory']['id_number']))
                                    <div>{{ __('academic_reports.krs.nip_prefix', ['nip' => $report['kop']['signatory']['id_number']]) }}</div>
                                @endif
                            @endif
                        </td>
                    </tr>
                </table>
            @endif

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforeach
@endsection
