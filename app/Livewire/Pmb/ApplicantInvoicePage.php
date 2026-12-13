<?php

namespace App\Livewire\Pmb;

use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\AdmissionException;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Services\Admission\AdmissionPaymentService;
use App\Services\Admission\PmbStorefrontService;
use App\Settings\FinanceSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public Applicant Invoice & Credentials Page (/pmb/invoice/{registration_number})
 * displaying the generated ID Pendaftar, PIN (ddmmyyyy) instructions, email notice,
 * form fee breakdown, Midtrans Snap "Pay Now" action, and link to /spmbfront/login.
 */
class ApplicantInvoicePage extends Component
{
    public string $registrationNumber;

    public ?string $snapOrderId = null;

    public ?string $snapToken = null;

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(string $registrationNumber): void
    {
        $this->registrationNumber = trim($registrationNumber);

        // Ensure the registration number corresponds to an existing applicant record.
        Applicant::query()
            ->where('registration_number', $this->registrationNumber)
            ->firstOrFail();
    }

    /**
     * Initialize a Midtrans Snap payment transaction for the applicant's unpaid form fee invoice.
     */
    public function payWithMidtrans(): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $invoice = $this->formInvoice;

        if ($invoice === null || $invoice->status !== InvoiceStatus::Unpaid) {
            return;
        }

        try {
            $payment = app(AdmissionPaymentService::class)->createMidtransSnapTransaction($invoice);

            $this->snapOrderId = (string) $payment->midtrans_order_id;
            $this->snapToken = (string) $payment->midtrans_snap_token;
            $this->feedbackMessage = __('admission.notifications.snap_token_created');

            unset($this->applicant, $this->formInvoice, $this->invoiceSummary);
        } catch (AdmissionException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    /**
     * Load the Applicant record with wave, track, program, and invoices eager-loaded.
     */
    #[Computed]
    public function applicant(): Applicant
    {
        return Applicant::query()
            ->with([
                'wave.academicPeriod',
                'track.defaultScholarship',
                'firstChoiceProgram',
                'invoices.payments',
            ])
            ->where('registration_number', $this->registrationNumber)
            ->firstOrFail();
    }

    /**
     * Resolve the applicant's Admission Form fee invoice.
     */
    #[Computed]
    public function formInvoice(): ?Invoice
    {
        return $this->applicant->invoices
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm)
            ->sortByDesc('id')
            ->first();
    }

    /**
     * Compute formatted view-model data for the invoice and credentials card (zero logic in Blade).
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function invoiceSummary(): array
    {
        $applicant = $this->applicant;
        $invoice = $this->formInvoice;
        $storefront = app(PmbStorefrontService::class);
        $financeSettings = app(FinanceSettings::class);

        $latestSnap = $invoice?->payments
            ->where('payment_method', PaymentMethod::MidtransSnap)
            ->sortByDesc('id')
            ->first();

        $isPaid = $invoice !== null && $invoice->status === InvoiceStatus::Paid;
        $isWaived = $invoice === null || $invoice->status === InvoiceStatus::Waived;
        $isUnpaid = $invoice !== null && $invoice->status === InvoiceStatus::Unpaid;
        $isSettled = $isPaid || $isWaived;

        return [
            'registration_number' => $applicant->registration_number,
            'full_name' => $applicant->full_name,
            'email' => $applicant->email,
            'initial_pin' => $applicant->birth_date?->format('dmY') ?? 'ddmmyyyy',
            'birth_date_label' => $applicant->birth_date?->translatedFormat('d F Y') ?? '-',
            'program_name' => $applicant->firstChoiceProgram?->name ?? '-',
            'wave_name' => $applicant->wave?->name ?? '-',
            'track_name' => $applicant->track?->name ?? '-',
            'has_invoice' => $invoice !== null,
            'invoice_number' => $invoice?->invoice_number ?? '-',
            'gross_label' => $storefront->formatCurrency((float) ($invoice?->gross_amount ?? 0.0)),
            'discount_label' => $storefront->formatCurrency((float) ($invoice?->discount_amount ?? 0.0)),
            'admin_fee_label' => $storefront->formatCurrency((float) ($invoice?->admin_fee ?? 0.0)),
            'total_payable_label' => $storefront->formatCurrency((float) ($invoice?->total_payable ?? 0.0)),
            'due_date_label' => $invoice?->due_date?->translatedFormat('d M Y') ?? '-',
            'status_label' => $invoice !== null ? $invoice->status->getLabel() : __('pmb.home.free_fee'),
            'is_paid' => $isPaid,
            'is_waived' => $isWaived,
            'is_unpaid' => $isUnpaid,
            'is_settled' => $isSettled,
            'can_pay_midtrans' => $isUnpaid && (float) $invoice->net_amount > 0.0,
            'waived_reason' => $invoice?->waived_reason,
            'snap_order_id' => $this->snapOrderId ?? $latestSnap?->midtrans_order_id,
            'snap_token' => $this->snapToken ?? $latestSnap?->midtrans_snap_token,
            'manual_bank_accounts' => $financeSettings->enable_manual_transfer ? $financeSettings->manual_bank_accounts : [],
            'login_url' => url('/spmbfront/login'),
        ];
    }

    public function render(): View
    {
        return view('livewire.pmb.applicant-invoice-page')
            ->layout('layouts.pmb', [
                'title' => __('pmb.invoice.title'),
            ]);
    }
}

