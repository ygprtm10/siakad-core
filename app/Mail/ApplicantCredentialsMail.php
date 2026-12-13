<?php

namespace App\Mail;

use App\Enums\InvoiceStatus;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Settings\CampusSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Bilingual applicant registration confirmation email delivering the generated
 * Registration Number (ID Pendaftar), initial PIN (ddmmyyyy), invoice summary,
 * and direct links to /pmb/invoice/{registration_number} and /spmbfront/login.
 */
class ApplicantCredentialsMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $institutionName;

    public string $applicantName;

    public string $registrationNumber;

    public string $initialPin;

    public string $programName;

    public string $waveName;

    public string $trackName;

    public string $invoiceNumber;

    public string $invoiceStatusLabel;

    public bool $isInvoiceSettled;

    public string $grossAmountLabel;

    public string $discountAmountLabel;

    public string $adminFeeLabel;

    public string $totalPayableLabel;

    public string $dueDateLabel;

    public string $invoiceUrl;

    public string $loginUrl;

    public ?string $registrationProofInfo = null;

    public function __construct(
        public readonly Applicant $applicant,
        public readonly Invoice $invoice,
        string $initialPin,
    ) {
        $applicant->loadMissing(['firstChoiceProgram', 'wave', 'track', 'user']);

        $campusSettings = app(CampusSettings::class);
        $this->institutionName = filled($campusSettings->institution_name)
            ? (string) $campusSettings->institution_name
            : (string) config('app.name', 'SIAKAD Core');

        $this->applicantName = $applicant->full_name;
        $this->registrationNumber = $applicant->registration_number;
        $this->initialPin = $initialPin;
        $this->programName = $applicant->firstChoiceProgram?->name ?? '-';
        $this->waveName = $applicant->wave?->name ?? '-';
        $this->trackName = $applicant->track?->name ?? '-';

        $this->invoiceNumber = $invoice->invoice_number;
        $this->invoiceStatusLabel = $invoice->status->getLabel();
        $this->isInvoiceSettled = in_array($invoice->status, [InvoiceStatus::Paid, InvoiceStatus::Waived], true);
        $this->grossAmountLabel = $this->formatRupiah((float) $invoice->gross_amount);
        $this->discountAmountLabel = $this->formatRupiah((float) $invoice->discount_amount);
        $this->adminFeeLabel = $this->formatRupiah((float) $invoice->admin_fee);
        $this->totalPayableLabel = $this->formatRupiah((float) $invoice->total_payable);
        $this->dueDateLabel = $invoice->due_date !== null
            ? $invoice->due_date->translatedFormat('d M Y')
            : '-';

        $this->invoiceUrl = route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]);
        $this->loginUrl = url('/spmbfront/login');
        $this->registrationProofInfo = filled($applicant->track?->registration_proof_info)
            ? (string) $applicant->track->registration_proof_info
            : null;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('pmb.email.subject', [
                'registration_number' => $this->registrationNumber,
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
            view: 'emails.applicant-credentials',
        );
    }

    /**
     * Format monetary amount in IDR or localized Free label.
     */
    private function formatRupiah(float $amount): string
    {
        if ($amount <= 0.0) {
            return __('pmb.home.free_fee');
        }

        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}

