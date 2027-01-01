@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        .sk-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .sk-meta-table td {
            padding: 3px 4px;
            font-size: 9.5px;
            vertical-align: top;
        }

        .sk-table thead th {
            background: #F4F4F5;
            color: #18181B;
            font-size: 9px;
        }

        .sk-table td {
            font-size: 9px;
            vertical-align: top;
        }

        .sk-date-right {
            margin-top: 18px;
            text-align: right;
            font-size: 10px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait SK Penguji Tugas Akhir (rep-skpengujita, 6-col table, per-student page break); logic-free Blade template -->
    @forelse ($report['items'] as $item)
        <div class="sheet {{ $item['is_last'] ? '' : 'page-break' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="sk-meta-table">
                <tr>
                    <td style="width: 10%; font-weight: 700;">{{ __('academic_reports.thesis_examiner_sk.meta.name') }}</td>
                    <td style="width: 44%;">: {{ $item['name'] }}</td>
                    <td style="width: 10%; font-weight: 700;">{{ __('academic_reports.thesis_examiner_sk.meta.nim') }}</td>
                    <td style="width: 36%;">: {{ $item['nim'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">{{ __('academic_reports.thesis_examiner_sk.meta.title') }}</td>
                    <td>: {{ $item['title'] }}</td>
                    <td style="font-weight: 700;">{{ __('academic_reports.thesis_examiner_sk.meta.unit') }}</td>
                    <td>: {{ $item['unit_name'] }}</td>
                </tr>
            </table>

            <table class="report-table sk-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.thesis_examiner_sk.columns.no') }}</th>
                        <th style="width: 18%;">{{ __('academic_reports.thesis_examiner_sk.columns.nip') }}</th>
                        <th style="width: 28%;">{{ __('academic_reports.thesis_examiner_sk.columns.lecturer_name') }}</th>
                        <th style="width: 12%;">{{ __('academic_reports.thesis_examiner_sk.columns.examiner_order') }}</th>
                        <th style="width: 16%;">{{ __('academic_reports.thesis_examiner_sk.columns.exam_date') }}</th>
                        <th style="width: 20%;">{{ __('academic_reports.thesis_examiner_sk.columns.notes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($item['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['nip'] }}</td>
                            <td class="text-left">{{ $row['lecturer_name'] }}</td>
                            <td class="text-center">{{ $row['examiner_order'] }}</td>
                            <td class="text-center">{{ $row['exam_date_label'] }}</td>
                            <td class="text-left">{{ $row['notes'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">{{ __('academic_reports.thesis_examiner_sk.empty_rows') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="sk-date-right">
                {{ $report['city'] }}, {{ $report['print_date_label'] }}
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <div class="notice-box text-center">
                {{ __('academic_reports.thesis_examiner_sk.empty') }}
            </div>

            <div class="sk-date-right">
                {{ $report['city'] }}, {{ $report['print_date_label'] }}
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
