@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .journal-table th,
        .journal-table td {
            font-size: 9px;
            padding: 4px 5px;
            word-wrap: break-word;
        }

        .journal-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Jurnal Perwalian (rep-jurnalperwalian); logic-free Blade template -->
    @foreach ($report['groups'] as $group)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.advising_journal.meta.study_program') }}</td>
                    <td>: {{ $group['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.advising_journal.meta.period') }}</td>
                    <td>: {{ $group['period_label'] }}</td>
                </tr>
            </table>

            <table class="report-table journal-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('academic_reports.advising_journal.columns.no') }}</th>
                        <th style="width: 12%;">{{ __('academic_reports.advising_journal.columns.nim') }}</th>
                        <th class="text-left" style="width: 18%;">{{ __('academic_reports.advising_journal.columns.name') }}</th>
                        <th class="text-left" style="width: 19%;">{{ __('academic_reports.advising_journal.columns.lecturer_name') }}</th>
                        <th style="width: 8%;">{{ __('academic_reports.advising_journal.columns.entry_year') }}</th>
                        <th style="width: 15%;">{{ __('academic_reports.advising_journal.columns.consultation_date') }}</th>
                        <th class="text-left" style="width: 23%;">{{ __('academic_reports.advising_journal.columns.topic') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($group['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['student_name'] }}</td>
                            <td class="text-left">{{ $row['lecturer_name'] }}</td>
                            <td class="text-center">{{ $row['entry_year'] }}</td>
                            <td class="text-center">{{ $row['consultation_date_label'] }}</td>
                            <td class="text-left">{{ $row['topic'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.advising_journal.empty') }}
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
