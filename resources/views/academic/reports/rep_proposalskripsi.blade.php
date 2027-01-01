@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .proposal-subtitle {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin: -6px 0 10px 0;
        }

        .proposal-table {
            table-layout: fixed;
            width: 100%;
        }

        .proposal-table th,
        .proposal-table td {
            font-size: 8.5px;
            padding: 4px 5px;
            word-wrap: break-word;
            vertical-align: top;
        }

        .proposal-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .advisor-line {
            margin: 0 0 2px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Landscape Daftar Proposal Tugas Akhir (rep-proposalskripsi, 8 cols); logic-free Blade template -->
    @foreach ($report['groups'] as $group)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>
            <p class="proposal-subtitle">{{ $group['study_program_upper'] }}</p>

            <table class="report-table proposal-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic_reports.thesis_proposals.columns.no') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.thesis_proposals.columns.nim') }}</th>
                        <th style="width: 15%;">{{ __('academic_reports.thesis_proposals.columns.student_name') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.thesis_proposals.columns.passed_sks') }}</th>
                        <th style="width: 6%;">{{ __('academic_reports.thesis_proposals.columns.semester') }}</th>
                        <th style="width: 28%;">{{ __('academic_reports.thesis_proposals.columns.proposal_title') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.thesis_proposals.columns.submission_date') }}</th>
                        <th style="width: 20%;">{{ __('academic_reports.thesis_proposals.columns.advisors') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($group['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['student_name'] }}</td>
                            <td class="text-center">{{ $row['passed_sks'] }}</td>
                            <td class="text-center">{{ $row['semester'] }}</td>
                            <td class="text-left">{{ $row['proposal_title'] }}</td>
                            <td class="text-center">{{ $row['submission_date_label'] }}</td>
                            <td class="text-left">
                                @forelse ($row['advisors'] as $advisorLine)
                                    <p class="advisor-line">{{ $advisorLine }}</p>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.thesis_proposals.empty') }}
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
