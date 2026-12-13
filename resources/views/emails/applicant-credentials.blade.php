<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('pmb.email.subject', ['registration_number' => $registrationNumber, 'institution' => $institutionName]) }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f8fafc; font-family: Arial, Helvetica, sans-serif; color: #0f172a;">
    <!-- Applicant Credentials & Admission Form Invoice Confirmation Email -->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 620px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <tr>
            <td style="background-color: #4f46e5; padding: 24px 28px; color: #ffffff;">
                <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                    {{ $institutionName }}
                </div>
                <h1 style="margin: 6px 0 0; font-size: 22px; line-height: 1.3;">
                    {{ __('pmb.email.heading') }}
                </h1>
            </td>
        </tr>

        <tr>
            <td style="padding: 28px;">
                <p style="margin: 0 0 14px; font-size: 15px; line-height: 1.6;">
                    {{ __('pmb.email.greeting', ['name' => $applicantName]) }}
                </p>
                <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6; color: #475569;">
                    {{ __('pmb.email.intro') }}
                </p>

                <!-- Applicant Login Credentials Card -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #eef2ff; border: 1px solid #c7d2fe; border-radius: 12px; margin-bottom: 20px;">
                    <tr>
                        <td style="padding: 18px 20px;">
                            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #4338ca; margin-bottom: 10px;">
                                {{ __('pmb.email.credentials_heading') }}
                            </div>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="4" style="font-size: 14px;">
                                <tr>
                                    <td style="color: #475569; width: 45%;">{{ __('pmb.email.id_pendaftar_label') }}</td>
                                    <td style="font-weight: 700; color: #0f172a; font-size: 16px;">{{ $registrationNumber }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #475569;">{{ __('pmb.email.pin_label') }}</td>
                                    <td style="font-weight: 700; color: #0f172a; font-size: 16px;">{{ $initialPin }}</td>
                                </tr>
                            </table>
                            <p style="margin: 10px 0 0; font-size: 12px; color: #4338ca;">
                                {{ __('pmb.email.pin_hint') }}
                            </p>
                        </td>
                    </tr>
                </table>

                <!-- Application & Invoice Breakdown -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 22px;">
                    <tr>
                        <td style="padding: 18px 20px;">
                            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #334155; margin-bottom: 10px;">
                                {{ __('pmb.email.invoice_heading') }}
                            </div>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="4" style="font-size: 13px;">
                                <tr>
                                    <td style="color: #64748b; width: 45%;">{{ __('pmb.journey.program_label') }}</td>
                                    <td style="font-weight: 600; color: #0f172a;">{{ $programName }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b;">{{ __('pmb.journey.wave_track_label') }}</td>
                                    <td style="font-weight: 600; color: #0f172a;">{{ $waveName }} — {{ $trackName }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b;">{{ __('admission.payments.fields.invoice_number') }}</td>
                                    <td style="font-weight: 600; color: #0f172a;">{{ $invoiceNumber }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b;">{{ __('admission.payments.fields.total_payable') }}</td>
                                    <td style="font-weight: 700; color: #0f172a;">{{ $totalPayableLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b;">{{ __('admission.payments.fields.status') }}</td>
                                    <td style="font-weight: 700; color: {{ $isInvoiceSettled ? '#059669' : '#d97706' }};">{{ $invoiceStatusLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b;">{{ __('finance.invoices.fields.due_date') }}</td>
                                    <td style="font-weight: 600; color: #0f172a;">{{ $dueDateLabel }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                @if ($registrationProofInfo)
                    <div style="margin: 0 0 20px; padding: 14px 16px; background-color: #f8fafc; border-left: 4px solid #4f46e5; border-radius: 8px; font-size: 13px; line-height: 1.6; color: #334155;">
                        {!! $registrationProofInfo !!}
                    </div>
                @elseif ($isInvoiceSettled)
                    <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6; color: #047857;">
                        {{ __('pmb.email.settled_note') }}
                    </p>
                @else
                    <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6; color: #b45309;">
                        {{ __('pmb.email.unpaid_note') }}
                    </p>
                @endif

                <!-- Direct Action Buttons -->
                <table role="presentation" cellspacing="0" cellpadding="0" style="margin-bottom: 20px;">
                    <tr>
                        <td style="padding-right: 10px; padding-bottom: 8px;">
                            <a href="{{ $invoiceUrl }}" style="display: inline-block; background-color: #4f46e5; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 20px; border-radius: 10px;">
                                {{ __('pmb.email.view_invoice_button') }}
                            </a>
                        </td>
                        <td style="padding-bottom: 8px;">
                            <a href="{{ $loginUrl }}" style="display: inline-block; background-color: #0f172a; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 20px; border-radius: 10px;">
                                {{ __('pmb.email.login_portal_button') }}
                            </a>
                        </td>
                    </tr>
                </table>

                <p style="margin: 0; font-size: 12px; color: #64748b; line-height: 1.5;">
                    {{ __('pmb.email.footer_note') }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>

