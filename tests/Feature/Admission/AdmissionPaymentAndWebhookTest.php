<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\AdmissionPaymentService;
use App\Services\Admission\ApplicantWorkflowService;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionPaymentAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $integration = app(IntegrationSettings::class);
        $integration->midtrans_environment = 'sandbox';
        $integration->midtrans_server_key = 'SB-Mid-server-TEST-SECRET-KEY';
        $integration->midtrans_client_key = 'SB-Mid-client-TEST-KEY';
        $integration->save();
    }

    public function test_midtrans_snap_respects_pass_on_fee_toggle_and_webhook_verifies_signature_idempotently(): void
    {
        $applicant = $this->createPassedApplicantWithVerifiedReregDocs('REGULAR');
        $invoice = $applicant->invoices()
            ->where('blocking_stage', FeeBlockingStage::Reregistration->value)
            ->firstOrFail();

        $financeSettings = app(FinanceSettings::class);
        $financeSettings->pass_on_fee = false;
        $financeSettings->admin_fee_type = 'fixed';
        $financeSettings->admin_fee_value = 5000.00;
        $financeSettings->save();

        $paymentService = app(AdmissionPaymentService::class);
        $capturedPayload = null;
        $paymentNoFee = $paymentService->createMidtransSnapTransaction(
            $invoice,
            static function (array $payload) use (&$capturedPayload): string {
                $capturedPayload = $payload;

                return 'snap-token-no-fee';
            },
        );

        $this->assertSame('0.00', (string) $paymentNoFee->admin_fee_paid);
        $this->assertSame('1500000.00', (string) $paymentNoFee->amount_paid);
        $this->assertSame(1500000, $capturedPayload['transaction_details']['gross_amount']);

        // Enable pass-on fee (fixed IDR 5,000) and generate a new Snap token.
        $financeSettings->pass_on_fee = true;
        $financeSettings->save();

        $paymentWithFee = $paymentService->createMidtransSnapTransaction(
            $invoice->fresh(),
            static function (array $payload) use (&$capturedPayload): string {
                $capturedPayload = $payload;

                return 'snap-token-with-fee';
            },
        );

        $this->assertSame('5000.00', (string) $paymentWithFee->admin_fee_paid);
        $this->assertSame('1505000.00', (string) $paymentWithFee->amount_paid);
        $this->assertSame(1505000, $capturedPayload['transaction_details']['gross_amount']);

        // Invalid signature must be rejected with HTTP 403.
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $paymentWithFee->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => '1505000.00',
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);

        // Valid SHA512 signature settles invoice and marks applicant is_reregistered = true.
        $grossAmount = '1505000.00';
        $statusCode = '200';
        $validSignature = hash(
            'sha512',
            $paymentWithFee->midtrans_order_id.$statusCode.$grossAmount.'SB-Mid-server-TEST-SECRET-KEY',
        );

        $webhookPayload = [
            'order_id' => $paymentWithFee->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-99001',
            'payment_type' => 'bank_transfer',
        ];

        $this->postJson('/api/webhooks/midtrans', $webhookPayload)
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'payment_status' => PaymentStatus::Verified->value,
                'invoice_status' => InvoiceStatus::Paid->value,
            ]);

        $invoice->refresh();
        $firstPaidAt = $invoice->paid_at;
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($firstPaidAt);
        $this->assertTrue($applicant->fresh()->is_reregistered);

        // Duplicate webhook must be idempotent and leave paid_at untouched.
        $this->travel(5)->minutes();

        $this->postJson('/api/webhooks/midtrans', $webhookPayload)
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'payment_status' => PaymentStatus::Verified->value,
                'invoice_status' => InvoiceStatus::Paid->value,
            ]);

        $this->assertTrue($firstPaidAt->equalTo($invoice->fresh()->paid_at));
    }

    public function test_kip_k_track_auto_waives_fees_and_admin_manual_waiver_works_for_scholarship(): void
    {
        $kipkApplicant = $this->createPassedApplicantWithVerifiedReregDocs('KIPK');
        $kipkInvoice = $kipkApplicant->invoices()
            ->where('blocking_stage', FeeBlockingStage::Reregistration->value)
            ->firstOrFail();

        $this->assertSame(InvoiceStatus::Waived, $kipkInvoice->status);
        $this->assertSame('0.00', (string) $kipkInvoice->net_amount);
        $this->assertTrue($kipkApplicant->fresh()->is_reregistered);

        // Scholarship track gets 50% discount by default; admin can manually waive remaining balance.
        $scholarshipApplicant = $this->createPassedApplicantWithVerifiedReregDocs('SCHOLARSHIP');
        $scholarshipInvoice = $scholarshipApplicant->invoices()
            ->where('blocking_stage', FeeBlockingStage::Reregistration->value)
            ->firstOrFail();

        $this->assertSame(InvoiceStatus::Unpaid, $scholarshipInvoice->status);
        $this->assertSame('750000.00', (string) $scholarshipInvoice->discount_amount);
        $this->assertSame('750000.00', (string) $scholarshipInvoice->net_amount);
        $this->assertFalse($scholarshipApplicant->fresh()->is_reregistered);

        $financeAdmin = User::factory()->create();
        $financeAdmin->assignRole(UserRole::FinanceAdmin->value);

        $waived = app(AdmissionPaymentService::class)->waiveInvoice(
            $scholarshipInvoice,
            $financeAdmin,
            'Approved full institutional scholarship waiver',
        );

        $this->assertSame(InvoiceStatus::Waived, $waived->status);
        $this->assertSame($financeAdmin->id, $waived->waived_by);
        $this->assertDatabaseHas('finance_payments', [
            'invoice_id' => $waived->id,
            'payment_method' => PaymentMethod::Waiver->value,
            'status' => PaymentStatus::Verified->value,
        ]);
        $this->assertTrue($scholarshipApplicant->fresh()->is_reregistered);
    }

    private function createPassedApplicantWithVerifiedReregDocs(string $trackCode): Applicant
    {
        $workflow = app(ApplicantWorkflowService::class);
        $wave = AdmissionWave::query()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', $trackCode)->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->firstOrFail();

        $admin = User::factory()->create();
        $admin->assignRole(UserRole::AdmissionAdmin->value);

        $user = User::factory()->create();
        $user->assignRole(UserRole::Applicant->value);

        $applicant = $workflow->createApplicantDraft($user, $wave, $track, [
            'full_name' => 'Applicant '.$trackCode,
            'national_id_number' => '3171010101040001',
            'birth_date' => '2004-01-01',
            'mother_name' => 'Ibu '.$trackCode,
            'district_region_id' => $district->id,
            'first_choice_program_id' => $program->id,
        ]);

        foreach (DocumentType::query()->forStage(AdmissionDocumentStage::Registration)->where('is_required', true)->get() as $docType) {
            $doc = ApplicantDocument::query()->create([
                'applicant_id' => $applicant->id,
                'document_type_id' => $docType->id,
                'file_path' => 'admission-documents/'.$docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);
            $workflow->verifyDocument($doc, $admin, DocumentVerificationStatus::Verified);
        }

        $applicant = $workflow->submitApplication($applicant);
        $applicant = $workflow->verifyApplication($applicant, $admin);
        $applicant = $workflow->decideSelection($applicant, true, $program->id, 90.0);

        foreach (DocumentType::query()->forStage(AdmissionDocumentStage::Reregistration)->where('is_required', true)->get() as $docType) {
            $doc = ApplicantDocument::query()->create([
                'applicant_id' => $applicant->id,
                'document_type_id' => $docType->id,
                'file_path' => 'admission-documents/'.$docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);
            $workflow->verifyDocument($doc, $admin, DocumentVerificationStatus::Verified);
        }

        return $applicant->refresh();
    }
}
