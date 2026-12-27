@extends('academic.reports._layout')

<!-- Printable A4 IJAZAH certificate preview report (rep-ijazah); logic-free Blade template -->
@section('content')
    @forelse ($report['sheets'] ?? [] as $sheet)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            <div style="border: 3px double #18181B; padding: 18px 22px;">
                @include('academic.reports._kop', ['report' => $report])

                <!-- Top Document Numbers -->
                <table class="meta-table" style="margin-bottom: 14px;">
                    <tr>
                        <td style="width: 24%; font-weight: 700;">{{ __('yudisium.reports.student_diploma.certificate.diploma_number') }}</td>
                        <td style="width: 26%;">: {{ $sheet['diploma_number'] }}</td>
                        <td style="width: 28%; font-weight: 700;">{{ __('yudisium.reports.student_diploma.certificate.pisn_number') }}</td>
                        <td style="width: 22%;">: {{ $sheet['pisn_number'] }}</td>
                    </tr>
                </table>

                <div class="report-title" style="font-size: 18px; letter-spacing: 0.14em; margin: 14px 0 10px 0;">
                    {{ $report['heading'] }}
                </div>

                <p class="text-center" style="font-size: 11px; margin: 0 0 14px 0;">
                    {{ __('yudisium.reports.student_diploma.certificate.certify_line') }}
                </p>

                <!-- Graduate Identity Block -->
                <table class="meta-table" style="width: 88%; margin: 0 auto 14px auto;">
                    <tr>
                        <td style="width: 34%; font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.name') }}</td>
                        <td style="padding: 4px 6px; font-size: 12px; font-weight: 700;">: {{ $sheet['student_name'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.nim') }}</td>
                        <td style="padding: 4px 6px;">: {{ $sheet['nim'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.birth_place_date') }}</td>
                        <td style="padding: 4px 6px;">: {{ $sheet['birth_place_date'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.study_program') }}</td>
                        <td style="padding: 4px 6px;">: {{ $sheet['study_program'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.education_level') }}</td>
                        <td style="padding: 4px 6px;">: {{ $sheet['education_level'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.graduation_date') }}</td>
                        <td style="padding: 4px 6px;">: {{ $sheet['graduation_date'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.sk_number') }}</td>
                        <td style="padding: 4px 6px;">: {{ $sheet['sk_number'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 4px 6px;">{{ __('yudisium.reports.student_diploma.certificate.predicate') }}</td>
                        <td style="padding: 4px 6px; font-weight: 600;">: {{ $sheet['predicate'] }}</td>
                    </tr>
                </table>

                <p class="text-center" style="font-size: 10.5px; line-height: 1.6; max-width: 90%; margin: 12px auto;">
                    {{ __('yudisium.reports.student_diploma.certificate.confer_line') }}
                </p>

                <div class="text-center" style="font-size: 15px; font-weight: 700; margin: 10px 0 22px 0; text-transform: uppercase;">
                    {{ $sheet['degree_label'] }}
                </div>

                <!-- Dual Signature Block: Dekan (Left) & Rektor (Right) -->
                <table class="signature-table" style="margin-top: 24px;">
                    <tr>
                        <td style="width: 50%; padding: 0 12px;">
                            <div>&nbsp;</div>
                            <div style="font-weight: 600; margin-top: 2px;">{{ $sheet['dean']['title'] ?? __('yudisium.reports.student_diploma.certificate.dean_title') }}</div>
                            <div style="height: 62px;"></div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $sheet['dean']['name'] ?? '-' }}</div>
                            <div style="margin-top: 2px;">{{ $sheet['dean']['id_label'] ?? '' }}</div>
                        </td>
                        <td style="width: 50%; padding: 0 12px;">
                            <div>{{ $sheet['issue_date_label'] }}</div>
                            <div style="font-weight: 600; margin-top: 2px;">{{ $sheet['rector']['title'] }}</div>
                            <div style="height: 62px;"></div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $sheet['rector']['name'] }}</div>
                            <div style="margin-top: 2px;">{{ $sheet['rector']['id_label'] }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop', ['report' => $report])
            <div class="report-title">{{ $report['heading'] }}</div>
            <p class="text-center" style="padding: 18px 0;">{{ __('yudisium.reports.student_diploma.empty') }}</p>
        </div>
    @endforelse
@endsection
