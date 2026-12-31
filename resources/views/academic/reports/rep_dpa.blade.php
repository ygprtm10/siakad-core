@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .dpa-title-stack {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .dpa-title-stack h1 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }

        .dpa-title-stack p {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
        }

        .dpa-table th,
        .dpa-table td {
            font-size: 9.5px;
            padding: 4px 6px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Dosen Pembimbing (rep-dpa); logic-free Blade template -->
    @foreach ($report['supervisors'] as $supervisor)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="dpa-title-stack">
                <h1>{{ $report['heading_line_1'] }}</h1>
                <p>{{ $report['heading_line_2'] }}</p>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.supervisor_students.meta.guidance_type') }}</td>
                    <td style="width: 32%;">: {{ $supervisor['guidance_type_label'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.supervisor_students.meta.period') }}</td>
                    <td style="width: 32%;">: {{ $supervisor['period_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.supervisor_students.meta.study_program') }}</td>
                    <td>: {{ $supervisor['study_program_name'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.supervisor_students.meta.lecturer') }}</td>
                    <td>: {{ $supervisor['lecturer_label'] }}</td>
                </tr>
            </table>

            <table class="report-table dpa-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.supervisor_students.columns.no') }}</th>
                        <th style="width: 15%;">{{ __('academic_reports.supervisor_students.columns.nim') }}</th>
                        <th class="text-left" style="width: 28%;">{{ __('academic_reports.supervisor_students.columns.name') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.supervisor_students.columns.phone') }}</th>
                        <th class="text-left" style="width: 25%;">{{ __('academic_reports.supervisor_students.columns.email') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.supervisor_students.columns.semester') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($supervisor['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['phone'] }}</td>
                            <td class="text-left">{{ $row['email'] }}</td>
                            <td class="text-center">{{ $row['semester'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.supervisor_students.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforeach
@endsection
