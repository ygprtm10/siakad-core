@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 18mm;
        }

        .cert-title {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
            letter-spacing: 0.04em;
            margin: 8px 0 12px 0;
        }

        .cert-paragraph {
            font-size: 10.5px;
            line-height: 1.55;
            margin: 0 0 10px 0;
        }

        .cert-list-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 14px 0;
        }

        .cert-list-table td {
            padding: 3px 4px;
            font-size: 10.5px;
            vertical-align: top;
            line-height: 1.45;
        }

        .cert-num {
            width: 6%;
            text-align: left;
        }

        .cert-label {
            width: 32%;
        }

        .cert-colon {
            width: 3%;
            text-align: center;
        }

        .cert-spacer td {
            height: 10px;
            padding: 0;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Multi-Student Surat Keterangan Aktif (rep-surataktif); logic-free Blade template -->
    @forelse ($report['students'] as $student)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="cert-title">{{ $report['heading'] }}</div>

            <p class="cert-paragraph">{{ __('academic_reports.student_certificate.intro_line') }}</p>

            <table class="cert-list-table">
                <tr>
                    <td class="cert-num">1.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.name') }}</td>
                    <td class="cert-colon">:</td>
                    <td style="font-weight: 700;">{{ $student['name'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">2.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.nim') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['nim'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">3.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.address') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['address'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">4.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.birth_place_date') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['birth_place_date'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">5.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.institution') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['institution_name'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num"></td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.study_program') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['study_program_name'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">6.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.level_semester') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['semester_roman_words'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">7.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.semester_year') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['semester_year_label'] }}</td>
                </tr>
                <tr class="cert-spacer">
                    <td colspan="4"></td>
                </tr>
                <tr>
                    <td class="cert-num">8.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.father_name') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['father_name'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">9.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.father_occupation') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['father_occupation'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">10.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.father_address') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['father_address'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">11.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.mother_name') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['mother_name'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">12.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.mother_occupation') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['mother_occupation'] }}</td>
                </tr>
                <tr>
                    <td class="cert-num">13.</td>
                    <td class="cert-label">{{ __('academic_reports.student_certificate.lines.mother_address') }}</td>
                    <td class="cert-colon">:</td>
                    <td>{{ $student['mother_address'] }}</td>
                </tr>
            </table>

            <p class="cert-paragraph">{{ __('academic_reports.student_certificate.closing_line') }}</p>

            <table class="signature-table" style="margin-top: 20px;">
                <tr>
                    <td style="width: 48%;"></td>
                    <td style="width: 52%;">
                        <div>{{ $report['signatory']['city_date_label'] }}</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ $report['signatory']['title'] }}</div>
                        @if (! empty($report['signatory']['signature_data_uri']))
                            <div style="margin: 6px 0;">
                                <img src="{{ $report['signatory']['signature_data_uri'] }}" alt="Signature" class="signature-img">
                            </div>
                        @else
                            <div style="height: 54px;"></div>
                        @endif
                        @if ($report['signatory']['name'] !== '')
                            <div style="font-weight: 700; text-decoration: underline;">{{ $report['signatory']['name'] }}</div>
                        @else
                            <div style="font-weight: 700;">........................................</div>
                        @endif
                        <div style="margin-top: 2px;">{{ $report['signatory']['nip_label'] }}</div>
                    </td>
                </tr>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @empty
        <div class="sheet">
            @include('academic.reports._kop')
            <div class="cert-title">{{ $report['heading'] }}</div>
            <div class="notice-box text-center">{{ __('academic_reports.student_certificate.empty') }}</div>
            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforelse
@endsection
