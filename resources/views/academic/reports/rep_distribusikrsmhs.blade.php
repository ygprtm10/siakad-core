@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 {{ $report['orientation'] ?? 'portrait' }};
            margin: 10mm;
        }

        .report-title-stack {
            text-align: center;
            margin: 4px 0 10px 0;
        }

        .report-title-stack h1 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .report-title-stack p {
            font-size: 10px;
            font-weight: 700;
            margin: 1px 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable Distribusi KRS Mahasiswa (rep-distribusikrsmhs); logic-free Blade template -->
    @foreach ($report['sections'] as $section)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="report-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <p>{{ $report['period_label'] }}</p>
            </div>

            <table class="meta-table">
                <tr>
                    <td style="width: 16%; font-weight: 700;">{{ __('academic_reports.krs_distribution.meta.study_program') }}</td>
                    <td style="width: 44%;">: {{ $section['study_program_name'] }}</td>
                    <td style="width: 14%; font-weight: 700;">{{ __('academic_reports.krs_distribution.meta.entry_year') }}</td>
                    <td style="width: 26%;">: {{ $section['entry_year_label'] }}</td>
                </tr>
            </table>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">{{ __('academic_reports.krs_distribution.columns.no') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.krs_distribution.columns.nim') }}</th>
                        <th class="text-left">{{ __('academic_reports.krs_distribution.columns.name') }}</th>
                        <th style="width: 10%;">{{ __('academic_reports.krs_distribution.columns.entry_year') }}</th>
                        @foreach ($report['study_system_columns'] as $sysCol)
                            <th>{{ $sysCol }}</th>
                        @endforeach
                        <th style="width: 9%;">{{ __('academic_reports.krs_distribution.columns.total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($section['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nim'] }}</td>
                            <td class="text-left">{{ $row['name'] }}</td>
                            <td class="text-center">{{ $row['entry_year'] }}</td>
                            @foreach ($row['system_counts'] as $countVal)
                                <td class="text-center">{{ $countVal }}</td>
                            @endforeach
                            <td class="text-center" style="font-weight: 700;">{{ $row['total_sks'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $report['col_count'] }}" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.krs_distribution.empty') }}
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
