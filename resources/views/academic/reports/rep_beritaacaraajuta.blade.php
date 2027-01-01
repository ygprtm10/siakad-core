@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        .minutes-intro {
            margin: 0 0 8px 0;
            font-size: 10px;
        }

        .minutes-info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .minutes-info-table td {
            border: 1px solid #18181B;
            padding: 4.5px 6px;
            font-size: 9.5px;
            vertical-align: top;
        }

        .minutes-section-label {
            font-size: 10px;
            font-weight: 700;
            margin: 10px 0 6px 0;
        }

        .dotted-line {
            border-bottom: 1px dotted #18181B;
            height: 20px;
            margin-bottom: 4px;
        }

        .minutes-closing {
            margin: 14px 0 12px 0;
            font-size: 10px;
        }

        .minutes-date-right {
            text-align: right;
            font-size: 10px;
            margin-bottom: 10px;
        }

        .minutes-sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .minutes-sign-table th,
        .minutes-sign-table td {
            border: none;
            padding: 6px 4px;
            font-size: 9.5px;
            vertical-align: bottom;
        }

        .minutes-sign-table th {
            font-weight: 700;
            text-align: left;
            padding-bottom: 6px;
        }

        .minutes-sign-table .sign-col {
            width: 36%;
            text-align: center;
        }

        .minutes-sign-row td {
            height: 40px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Berita Acara Sidang Proposal TA (rep-beritaacaraajuta); logic-free Blade template -->
    @forelse ($report['items'] as $item)
        <div class="sheet {{ $item['is_last'] ? '' : 'page-break' }}">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <p class="minutes-intro">
                {{ __('academic_reports.proposal_defense_minutes.intro', ['type' => $item['thesis_type_label']]) }}
            </p>

            <table class="minutes-info-table">
                <tr>
                    <td style="width: 5%; text-align: center;">1</td>
                    <td style="width: 28%; font-weight: 600;">{{ __('academic_reports.proposal_defense_minutes.items.day_date') }}</td>
                    <td>{{ $item['day_date_label'] }}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">2</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.proposal_defense_minutes.items.time') }}</td>
                    <td>{{ $item['time_range'] }}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">3</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.proposal_defense_minutes.items.student') }}</td>
                    <td>{{ $item['student_label'] }}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">4</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.proposal_defense_minutes.items.program_cohort') }}</td>
                    <td>{{ $item['program_cohort_label'] }}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">5</td>
                    <td style="font-weight: 600;">{{ __('academic_reports.proposal_defense_minutes.items.title') }}</td>
                    <td style="font-weight: 600;">{{ $item['title'] }}</td>
                </tr>
            </table>

            <p class="minutes-section-label">
                {{ __('academic_reports.proposal_defense_minutes.notes_heading') }}
            </p>
            @foreach ($item['dotted_lines'] as $lineNumber)
                <div class="dotted-line"></div>
            @endforeach

            <p class="minutes-closing">
                {{ __('academic_reports.proposal_defense_minutes.closing') }}
            </p>

            <div class="minutes-date-right">
                {{ $item['city'] }}, {{ $item['signature_date_label'] }}
            </div>

            <table class="minutes-sign-table">
                <thead>
                    <tr>
                        <th>{{ __('academic_reports.proposal_defense_minutes.columns.name') }}</th>
                        <th class="sign-col">{{ __('academic_reports.proposal_defense_minutes.columns.signature') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($item['signature_rows'] as $sig)
                        <tr class="minutes-sign-row">
                            <td>
                                <div style="font-weight: 600;">{{ $sig['role_title'] }}</div>
                                <div>{{ $sig['lecturer_label'] }}</div>
                            </td>
                            <td class="sign-col">(............................)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <div class="notice-box text-center">
                {{ __('academic_reports.proposal_defense_minutes.empty') }}
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
