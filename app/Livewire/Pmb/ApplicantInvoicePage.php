<?php

namespace App\Livewire\Pmb;

use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\AdmissionException;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Services\Admission\AdmissionPaymentService;
use App\Services\Admission\PmbStorefrontService;
use App\Services\Finance\MidtransSnapService;
use App\Settings\FinanceSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public Applicant Invoice & Credentials Page (/pmb/invoice/{registration_number})
 * displaying the generated ID Pendaftar, PIN (ddmmyyyy) instructions, email notice,
 * form fee breakdown, direct-channel Midtrans Snap payment selector, and link to /spmbfront/login.
 */
class ApplicantInvoicePage extends Component
{
    public string $registrationNumber;

    public ?string $activeChannel = null;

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
     * Initialize a direct-to-channel Midtrans Snap transaction for the selected payment channel
     * and dispatch the open-midtrans-snap browser event to launch window.snap.pay immediately.
     */
    public function payWithChannel(string $channel): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->activeChannel = $channel;

        $invoice = $this->formInvoice;

        if ($invoice === null || $invoice->status !== InvoiceStatus::Unpaid) {
            return;
        }

        try {
            $payment = app(AdmissionPaymentService::class)->createMidtransSnapTransaction(
                invoice: $invoice,
                paymentChannel: $channel,
            );

            $this->snapOrderId = (string) $payment->midtrans_order_id;
            $this->snapToken = (string) $payment->midtrans_snap_token;
            $this->feedbackMessage = __('pmb.invoice.channel_snap_ready', [
                'channel' => __('pmb.invoice.channels.'.$channel.'.name'),
            ]);

            unset($this->applicant, $this->formInvoice, $this->invoiceSummary);

            $this->dispatch(
                'open-midtrans-snap',
                token: $this->snapToken,
                orderId: $this->snapOrderId,
                channel: $channel,
            );
        } catch (AdmissionException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    /**
     * Backward-compatible default Snap payment trigger delegating to QRIS direct channel.
     */
    public function payWithMidtrans(): void
    {
        $this->payWithChannel('qris');
    }

    /**
     * Allow local development environments without Midtrans Server Key to simulate form fee settlement.
     */
    public function simulateLocalPayment(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $invoice = $this->formInvoice;

        if ($invoice === null || $invoice->status !== InvoiceStatus::Unpaid) {
            return;
        }

        DB::transaction(static function () use ($invoice): void {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status !== InvoiceStatus::Unpaid) {
                return;
            }

            Payment::query()->create([
                'invoice_id' => $lockedInvoice->getKey(),
                'payment_method' => PaymentMethod::MidtransSnap,
                'midtrans_order_id' => sprintf('%s-LOCAL-%s', $lockedInvoice->invoice_number, Str::upper(Str::random(6))),
                'midtrans_payment_type' => 'local_sandbox',
                'amount_paid' => $lockedInvoice->total_payable,
                'admin_fee_paid' => $lockedInvoice->admin_fee,
                'status' => PaymentStatus::Verified,
                'verified_at' => now(),
                'notes' => 'Simulated local sandbox settlement',
            ]);

            $lockedInvoice->forceFill([
                'status' => InvoiceStatus::Paid,
                'paid_at' => now(),
            ])->save();
        });

        $this->errorMessage = null;
        $this->feedbackMessage = __('pmb.invoice.local_simulation_success');

        unset($this->applicant, $this->formInvoice, $this->invoiceSummary);
    }

    /**
     * Resolve localized direct-channel Midtrans Snap payment options.
     *
     * @return list<array{code: string, name: string, hint: string, badge: string, icon: string}>
     */
    #[Computed]
    public function paymentChannels(): array
    {
        return app(MidtransSnapService::class)->getAvailablePaymentChannels();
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
        $midtransService = app(MidtransSnapService::class);

        $latestSnap = $invoice?->payments
            ->where('payment_method', PaymentMethod::MidtransSnap)
            ->sortByDesc('id')
            ->first();

        $isPaid = $invoice !== null && $invoice->status === InvoiceStatus::Paid;
        $isWaived = $invoice === null || $invoice->status === InvoiceStatus::Waived;
        $isUnpaid = $invoice !== null && $invoice->status === InvoiceStatus::Unpaid;
        $isSettled = $isPaid || $isWaived;
        $isMidtransConfigured = $midtransService->isConfigured();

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
            'is_midtrans_configured' => $isMidtransConfigured,
            'can_pay_midtrans' => $isUnpaid && (float) $invoice->net_amount > 0.0,
            'can_simulate_local' => $isUnpaid && ! $isMidtransConfigured && app()->environment('local'),
            'midtrans_client_key' => $midtransService->getClientKey(),
            'midtrans_snap_js_url' => $midtransService->getSnapJsUrl(),
            'waived_reason' => $invoice?->waived_reason,
            'snap_order_id' => $this->snapOrderId ?? $latestSnap?->midtrans_order_id,
            'snap_token' => $this->snapToken ?? $latestSnap?->midtrans_snap_token,
            'manual_bank_accounts' => $financeSettings->enable_manual_transfer ? $financeSettings->manual_bank_accounts : [],
            'registration_proof_info' => filled($applicant->track?->registration_proof_info)
                ? $applicant->track->registration_proof_info
                : null,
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
