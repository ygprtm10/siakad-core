<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <!-- Printable A4 Landscape Multi-Student Formal Diploma (rep-ijazah); DomPDF-safe built-in serif fonts; logic-free Blade template -->
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: {{ ($isPdf ?? false) ? '0' : '16px' }};
            background: {{ ($isPdf ?? false) ? '#FFFFFF' : '#F4F4F5' }};
            color: #111111;
            font-family: 'DejaVu Serif', 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 280mm;
            margin: 0 auto 12px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            padding: 10px 14px;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .back-btn {
            display: inline-block;
            background: #FFFFFF;
            color: #18181B;
            border: 1px solid #18181B;
            border-radius: 5px;
            padding: 6px 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .print-btn {
            background: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .diploma-page {
            max-width: 280mm;
            margin: 0 auto 16px auto;
            background: #FFFFFF;
            padding: {{ ($isPdf ?? false) ? '4mm 6mm' : '14mm 16mm' }};
            border: {{ ($isPdf ?? false) ? 'none' : '1px solid #D4D4D8' }};
        }

        .diploma-frame {
            border: 3px double #18181B;
            padding: 10mm 14mm;
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        .diploma-number {
            text-align: right;
            font-size: 10.5pt;
            margin-bottom: 6mm;
        }

        .diploma-institution {
            text-align: center;
            font-size: 14pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin: 0 0 2mm 0;
        }

        .diploma-heading {
            text-align: center;
            font-size: 26pt;
            font-style: italic;
            font-weight: 700;
            letter-spacing: 0.28em;
            margin: 2mm 0 6mm 0;
        }

        .decl-line {
            text-align: center;
            margin: 2.5mm 0;
            font-size: 11.5pt;
        }

        .underline-field {
            display: inline-block;
            border-bottom: 1px solid #000000;
            padding: 0 8px 1px 8px;
            font-weight: 700;
            min-width: 48mm;
        }

        .accreditation-bold {
            font-weight: 700;
            text-transform: uppercase;
        }

        .degree-box {
            text-align: center;
            font-size: 15pt;
            font-weight: 700;
            letter-spacing: 0.04em;
            margin: 4mm 0 3mm 0;
        }

        .issue-date {
            text-align: right;
            font-size: 11pt;
            margin: 7mm 10mm 4mm 0;
        }

        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2mm;
        }

        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 11.5pt;
        }

        .sign-space {
            height: 20mm;
        }

        .sign-name {
            font-weight: 700;
            text-decoration: underline;
        }

        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }

            .toolbar {
                display: none !important;
            }

            .diploma-page {
                border: none;
                padding: 0;
                max-width: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    @if (! ($isPdf ?? false))
        <div class="toolbar">
            <strong>{{ $report['title'] }}</strong>
            <div>
                @if (! empty($report['back_url']))
                    <a href="{{ $report['back_url'] }}" class="back-btn">{{ __('academic_reports.common.actions.back') }}</a>
                @endif
                <button type="button" class="print-btn" onclick="window.print()">{{ __('academic_reports.common.actions.print') }}</button>
            </div>
        </div>
    @endif

    @forelse ($report['students'] as $student)
        <div class="diploma-page {{ ! $loop->last ? 'page-break' : '' }}">
            <div class="diploma-frame">
                <div class="diploma-number">
                    {{ __('academic_reports.diploma.number_prefix') }}
                    <span style="font-weight: 700;">{{ $student['diploma_number'] }}</span>
                </div>

                <div class="diploma-institution">{{ $student['institution_name'] }}</div>
                <div class="diploma-heading">{{ $report['heading'] }}</div>

                <div class="decl-line">{{ __('academic_reports.diploma.certify_given_to') }}</div>

                <div class="decl-line">
                    <span class="underline-field" style="font-size: 13.5pt; min-width: 90mm;">{{ $student['name'] }}</span>
                </div>

                <div class="decl-line">
                    {{ __('academic_reports.diploma.nim_label') }}:
                    <span class="underline-field" style="min-width: 45mm;">{{ $student['nim'] }}</span>
                </div>

                <div class="decl-line">
                    {{ __('academic_reports.diploma.birth_on') }}
                    <span class="underline-field">{{ $student['birth_date_label'] }}</span>
                    {{ __('academic_reports.diploma.birth_in') }}
                    <span class="underline-field">{{ $student['birth_place'] }}</span>
                </div>

                <div class="decl-line">
                    {{ __('academic_reports.diploma.completed_line') }}
                    <span class="underline-field">{{ $student['study_program_name'] }}</span>
                    {{ __('academic_reports.diploma.faculty_prefix') }}
                    <span class="underline-field">{{ $student['faculty_name'] }}</span>
                </div>

                <div class="decl-line">
                    <span class="accreditation-bold">{{ $student['accreditation_status'] }}</span>
                    @if ($student['accreditation_sk'] !== '')
                        — {{ __('academic_reports.diploma.accreditation_sk_prefix') }} {{ $student['accreditation_sk'] }}
                    @endif
                    @if ($student['accreditation_date_label'] !== '')
                        {{ __('academic_reports.diploma.accreditation_date_prefix') }} {{ $student['accreditation_date_label'] }}
                    @endif
                </div>

                <div class="decl-line">{{ __('academic_reports.diploma.confer_line') }}</div>

                <div class="degree-box">
                    {{ $student['degree_title_upper'] }}
                    @if ($student['degree_abbr'] !== '')
                        ({{ $student['degree_abbr'] }})
                    @endif
                </div>

                <div class="decl-line">{{ __('academic_reports.diploma.rights_line') }}</div>

                <div class="issue-date">
                    {{ $student['issue_city'] }}, {{ $student['issue_date_label'] }}
                </div>

                <table class="sign-table">
                    <tr>
                        <td>
                            <div>{{ __('academic_reports.diploma.dean_label') }}</div>
                            <div class="sign-space"></div>
                            <div class="sign-name">{{ $student['dean_name'] }}</div>
                        </td>
                        <td>
                            <div>{{ __('academic_reports.diploma.rector_label') }}</div>
                            <div class="sign-space"></div>
                            <div class="sign-name">{{ $student['rector_name'] }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    @empty
        <div class="diploma-page">
            <div class="diploma-frame">
                <div class="diploma-heading">{{ $report['heading'] }}</div>
                <p style="text-align: center; padding: 16mm 0;">{{ __('academic_reports.diploma.empty') }}</p>
            </div>
        </div>
    @endforelse
</body>
</html>
