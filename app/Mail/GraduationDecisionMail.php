<?php

namespace App\Mail;

use App\Enums\ProgramRecommendationStatus;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Settings\CampusSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Bilingual SPMB graduation decision email dispatched from Rekomendasi Prodi
 * using accepted_info / rejected_info configured on the applicant's AdmissionTrack.
 */
class GraduationDecisionMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $institutionName;

    public string $applicantName;

    public string $registrationNumber;

    public string $studyProgramName;

    public string $trackName;

    public string $decisionLabel;

    public bool $isAccepted;

    public string $decisionBodyHtml;

    public ?string $finalScoreDisplay;

    public function __construct(
        public readonly AdmissionApplicantChoice $choice,
    ) {
        $choice->loadMissing(['applicant.track', 'studyProgram']);

        $campusSettings = app(CampusSettings::class);
        $this->institutionName = filled($campusSettings->institution_name)
            ? (string) $campusSettings->institution_name
            : (string) config('app.name', 'SIAKAD Core');

        $applicant = $choice->applicant;
        $track = $applicant?->track;

        $this->applicantName = (string) ($applicant?->full_name ?? '');
        $this->registrationNumber = (string) ($applicant?->registration_number ?? '');
        $this->studyProgramName = $choice->formatted_program_name;
        $this->trackName = (string) ($track?->name ?? '-');
        $this->isAccepted = $choice->recommendation_status === ProgramRecommendationStatus::Accepted;
        $this->decisionLabel = $choice->recommendation_status->getLabel();
        $this->finalScoreDisplay = $choice->final_score !== null
            ? number_format((float) $choice->final_score, 2, ',', '.')
            : null;

        $configuredHtml = $this->isAccepted
            ? $track?->accepted_info
            : $track?->rejected_info;

        $this->decisionBodyHtml = filled($configuredHtml)
            ? (string) $configuredHtml
            : ($this->isAccepted
                ? '<p>'.e(__('spmb.graduation.email.default_accepted_body', ['program' => $this->studyProgramName])).'</p>'
                : '<p>'.e(__('spmb.graduation.email.default_rejected_body')).'</p>');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subjectKey = $this->isAccepted
            ? 'spmb.graduation.email.subject_accepted'
            : 'spmb.graduation.email.subject_rejected';

        return new Envelope(
            subject: __($subjectKey, [
                'institution' => $this->institutionName,
                'program' => $this->studyProgramName,
            ]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.graduation-decision',
        );
    }
}
