<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Outbound SMTP verification email triggered from /admin/ms-setting (Email tab).
 */
class SystemSettingTestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $customSubject,
        public readonly string $institutionName,
        public readonly string $smtpHost,
        public readonly string $smtpPort,
        public readonly string $smtpSecurity,
        public readonly string $sentAtLabel,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.system-setting-test',
        );
    }
}
