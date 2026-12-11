<?php

namespace Tests\Feature\Finance;

use App\Enums\FeeBlockingStage;
use App\Enums\FeederFinancingCode;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Finance\AcademicBlockingService;
use App\Services\Finance\MidtransSnapService;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransFinancePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_SERVER_KEY = 'SB-Mid-server-STAGE3-TEST-KEY';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $integration = app(IntegrationSettings::class);
        $integration->midtrans_environment = 'sandbox';
        $integration->midtrans_server_key = self::TEST_SERVER_KEY;
        $integration->midtrans_client_key = 'SB-Mid-client-STAGE3-KEY';
        $integration->save();
    }

    public function test_pass_on_fee_calculation_supports_off_fixed_and_percentage_modes(): void
    {
        [$student, $period, $invoice] = $this->createStudentWithUnpaidUktInvoice(4000000.00);
        $financeSettings = app(FinanceSettings::class);
        $snapService = app(MidtransSnapService::class);

        // Mode 1: pass_on_fee = OFF -> zero admin fee.
        $financeSettings->pass_on_fee = false;
        $financeSettings->admin_fee_type = 'fixed';
        $financeSettings->admin_fee_value = 5000.00;
        $financeSettings->save();

        $capturedPayload = null;
        $paymentOff = $snapService->createSnapTransaction(
            $invoice,
            static function (array $payload) use (&$capturedPayload): string {
                $capturedPayload = $payload;

                return 'snap-token-off';
            },
        );

        $this->assertSame('0.00', (string) $paymentOff->admin_fee_paid);
        $this->assertSame('4000000.00', (string) $paymentOff->amount_paid);
        $this->assertSame(4000000, $capturedPayload['transaction_details']['gross_amount']);
        $this->assertCount(1, $capturedPayload['item_details']);

        // Mode 2: pass_on_fee = ON (fixed IDR 5,000).
        $financeSettings->pass_on_fee = true;
        $financeSettings->admin_fee_type = 'fixed';
        $financeSettings->admin_fee_value = 5000.00;
        $financeSettings->save();

        $paymentFixed = $snapService->createSnapTransaction(
            $invoice->fresh(),
            static function (array $payload) use (&$capturedPayload): string {
                $capturedPayload = $payload;

                return 'snap-token-fixed';
            },
        );

        $this->assertSame('5000.00', (string) $paymentFixed->admin_fee_paid);
        $this->assertSame('4005000.00', (string) $paymentFixed->amount_paid);
        $this->assertSame(4005000, $capturedPayload['transaction_details']['gross_amount']);
        $this->assertCount(2, $capturedPayload['item_details']);

        // Mode 3: pass_on_fee = ON (percentage 2.5% -> IDR 100,000).
        $financeSettings->pass_on_fee = true;
        $financeSettings->admin_fee_type = 'percentage';
        $financeSettings->admin_fee_value = 2.5;
        $financeSettings->save();

        $paymentPercent = $snapService->createSnapTransaction(
            $invoice->fresh(),
            static function (array $payload) use (&$capturedPayload): string {
                $capturedPayload = $payload;

                return 'snap-token-percent';
            },
        );

        $this->assertSame('100000.00', (string) $paymentPercent->admin_fee_paid);
        $this->assertSame('4100000.00', (string) $paymentPercent->amount_paid);
        $this->assertSame(4100000, $capturedPayload['transaction_details']['gross_amount']);
        $this->assertNotNull($student);
        $this->assertNotNull($period);
    }

    public function test_midtrans_webhook_rejects_invalid_signature_settles_idempotently_and_unlocks_blocking(): void
    {
        [$student, $period, $invoice] = $this->createStudentWithUnpaidUktInvoice(3000000.00);
        $blocking = app(AcademicBlockingService::class);
        $snapService = app(MidtransSnapService::class);

        $this->assertFalse($blocking->isEligibleForKrs($student, $period));

        $financeSettings = app(FinanceSettings::class);
        $financeSettings->pass_on_fee = true;
        $financeSettings->admin_fee_type = 'fixed';
        $financeSettings->admin_fee_value = 4000.00;
        $financeSettings->save();

        $payment = $snapService->createSnapTransaction(
            $invoice,
            static fn (): string => 'snap-token-settlement',
        );

        // Invalid signature must be rejected with HTTP 403 and keep student blocked.
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => '3004000.00',
            'signature_key' => 'tampered-signature-key',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);
        $this->assertFalse($blocking->isEligibleForKrs($student, $period));

        // Valid SHA512 signature settles payment and unlocks KRS blocking.
        $grossAmount = '3004000.00';
        $statusCode = '200';
        $signature = hash('sha512', $payment->midtrans_order_id.$statusCode.$grossAmount.self::TEST_SERVER_KEY);

        $payload = [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-ukt-tx-001',
            'payment_type' => 'bank_transfer',
        ];

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'payment_status' => PaymentStatus::Verified->value,
                'invoice_status' => InvoiceStatus::Paid->value,
            ]);

        $invoice->refresh();
        $paidAt = $invoice->paid_at;
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($paidAt);
        $this->assertTrue($blocking->isEligibleForKrs($student, $period));

        // Replaying the same webhook must be idempotent and leave paid_at unchanged.
        $this->travel(10)->minutes();

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'payment_status' => PaymentStatus::Verified->value,
                'invoice_status' => InvoiceStatus::Paid->value,
            ]);

        $this->assertTrue($paidAt->equalTo($invoice->fresh()->paid_at));
    }

    public function test_midtrans_webhook_updates_invoice_status_to_expired_and_preserves_blocking(): void
    {
        [$student, $period, $invoice] = $this->createStudentWithUnpaidUktInvoice(2500000.00);
        $blocking = app(AcademicBlockingService::class);
        $snapService = app(MidtransSnapService::class);

        $payment = $snapService->createSnapTransaction(
            $invoice,
            static fn (): string => 'snap-token-expire',
        );

        $grossAmount = '2500000.00';
        $statusCode = '202';
        $signature = hash('sha512', $payment->midtrans_order_id.$statusCode.$grossAmount.self::TEST_SERVER_KEY);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'expire',
            'transaction_id' => 'midtrans-ukt-tx-exp',
        ])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'payment_status' => PaymentStatus::Expired->value,
                'invoice_status' => InvoiceStatus::Expired->value,
            ]);

        $this->assertSame(PaymentStatus::Expired, $payment->fresh()->status);
        $this->assertSame(InvoiceStatus::Expired, $invoice->fresh()->status);
        $this->assertFalse($blocking->isEligibleForKrs($student, $period));
    }

    /**
     * @return array{0: Student, 1: AcademicPeriod, 2: Invoice}
     */
    private function createStudentWithUnpaidUktInvoice(float $amount): array
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();

        $nim = '2026IF'.random_int(1000, 9999);
        $user = User::factory()->create([
            'name' => 'Student '.$nim,
            'username' => $nim,
        ]);
        $user->assignRole(UserRole::Student->value);

        $student = Student::query()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => 'Student '.$nim,
            'email' => strtolower($nim).'@student.siakad.test',
            'feeder_financing_code' => FeederFinancingCode::SelfFunded->value,
            'status' => StudentStatus::Active,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-TEST-'.$nim,
            'academic_period_id' => $period->id,
            'fee_type_id' => $uktFeeType->id,
            'blocking_stage' => FeeBlockingStage::StudyPlan,
            'student_id' => $student->id,
            'gross_amount' => $amount,
            'discount_amount' => 0.00,
            'net_amount' => $amount,
            'admin_fee' => 0.00,
            'total_payable' => $amount,
            'due_date' => '2026-09-30',
            'status' => InvoiceStatus::Unpaid,
        ]);

        return [$student, $period, $invoice];
    }
}
