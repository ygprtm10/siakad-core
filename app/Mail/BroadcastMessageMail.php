<?php

namespace App\Mail;

use App\Models\Admission\AdmissionBroadcast;
use App\Models\Admission\AdmissionBroadcastRecipient;
use App\Settings\CampusSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Bilingual SPMB broadcast email delivering an announcement to an applicant or prospective lead.
 */
class BroadcastMessageMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $institutionName;

    public string $recipientName;

    public string $recipientCode;

    public string $broadcastTitle;

    public string $broadcastBody;

    public function __construct(
        public readonly AdmissionBroadcast $broadcast,
        public readonly AdmissionBroadcastRecipient $recipient,
    ) {
        $campusSettings = app(CampusSettings::class);
        $this->institutionName = filled($campusSettings->institution_name)
            ? (string) $campusSettings->institution_name
            : (string) config('app.name', 'SIAKAD Core');

        $this->recipientName = $recipient->recipient_name;
        $this->recipientCode = $recipient->display_code;
        $this->broadcastTitle = $broadcast->title;
        $this->broadcastBody = $broadcast->body;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('spmb.broadcasts.email.subject', [
                'title' => $this->broadcastTitle,
                'institution' => $this->institutionName,
            ]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.admission-broadcast',
        );
    }
}
