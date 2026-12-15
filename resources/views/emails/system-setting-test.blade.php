<!-- SMTP configuration test email template -->
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $customSubject }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px;">
        <h2 style="margin-top: 0; color: #111827;">{{ $institutionName }}</h2>
        <p>{{ __('gate.system_settings.test_email.body_intro') }}</p>
        <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
            <tr>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb; font-weight: bold;">{{ __('gate.system_settings.test_email.smtp_host') }}</td>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $smtpHost }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb; font-weight: bold;">{{ __('gate.system_settings.test_email.smtp_port') }}</td>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $smtpPort }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb; font-weight: bold;">{{ __('gate.system_settings.test_email.smtp_security') }}</td>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $smtpSecurity }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb; font-weight: bold;">{{ __('gate.system_settings.test_email.sent_at') }}</td>
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $sentAtLabel }}</td>
            </tr>
        </table>
        <p style="font-size: 12px; color: #6b7280; margin-bottom: 0;">{{ __('gate.system_settings.test_email.footer') }}</p>
    </div>
</body>
</html>
