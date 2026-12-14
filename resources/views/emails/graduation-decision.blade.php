<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('spmb.graduation.email.heading') }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f8fafc; font-family: Arial, Helvetica, sans-serif; color: #0f172a;">
    <!-- Bilingual SPMB Graduation Decision Email Template -->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 620px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <tr>
            <td style="background-color: {{ $isAccepted ? '#16a34a' : '#475569' }}; padding: 24px 28px; color: #ffffff;">
                <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.9;">
                    {{ $institutionName }}
                </div>
                <h1 style="margin: 6px 0 0; font-size: 20px; line-height: 1.35;">
                    {{ __('spmb.graduation.email.heading') }} — {{ $decisionLabel }}
                </h1>
            </td>
        </tr>

        <tr>
            <td style="padding: 28px;">
                <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6;">
                    {{ __('spmb.graduation.email.greeting', ['name' => $applicantName]) }}
                </p>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin: 0 0 20px; border-collapse: collapse; font-size: 14px;">
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; width: 42%;">{{ __('spmb.graduation.email.registration_number') }}</td>
                        <td style="padding: 6px 0; font-weight: 700;">{{ $registrationNumber }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b;">{{ __('spmb.graduation.email.track') }}</td>
                        <td style="padding: 6px 0;">{{ $trackName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b;">{{ __('spmb.graduation.email.study_program') }}</td>
                        <td style="padding: 6px 0; font-weight: 700;">{{ $studyProgramName }}</td>
                    </tr>
                    @if ($finalScoreDisplay !== null)
                        <tr>
                            <td style="padding: 6px 0; color: #64748b;">{{ __('spmb.graduation.email.final_score') }}</td>
                            <td style="padding: 6px 0; font-weight: 700;">{{ $finalScoreDisplay }}</td>
                        </tr>
                    @endif
                </table>

                <div style="margin: 0 0 22px; padding: 18px 20px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 14px; line-height: 1.7; color: #1e293b;">
                    {!! $decisionBodyHtml !!}
                </div>

                <p style="margin: 0; font-size: 12px; color: #64748b; line-height: 1.5;">
                    {{ __('spmb.graduation.email.footer_note', ['institution' => $institutionName]) }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
