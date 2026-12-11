<?php

namespace Tests\Feature\Finance;

use App\Enums\FeeBlockingStage;
use App\Enums\FeederFinancingCode;
use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\FinanceException;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Finance\AcademicBlockingService;
use App\Services\Finance\InvoiceSplitService;
use App\Services\Finance\MidtransSnapService;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceSplitInstallmentTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_SERVER_KEY = 'SB-Mid-server-SPLIT-TEST-KEY';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $integration = app(IntegrationSettings::class);
        $integration->midtrans_environment = 'sandbox';
        $integration->midtrans_server_key = self::TEST_SERVER_KEY;
        $integration->midtrans_client_key = 'SB-Mid-client-SPLIT-KEY';
        $integration->save();
    }

    public function test_split_invoice_rejects_mismatched_installment_total_and_preserves_parent(): void
    {
        [, , $invoice, $admin] = $this->createStudentWithUnpaidInvoice(4000000.00);
        $splitService = app(InvoiceSplitService::class);

        $this->expectException(FinanceException::class);

        try {
            $splitService->split($invoice, [
                [
                    'amount' => 1500000.00,
                    'due_date' => '2026-09-10',
                    'blocking_stage' => FeeBlockingStage::StudyPlan,
                ],
                [
                    'amount' => 2000000.00,
                    'due_date' => '2026-11-10',
                    'blocking_stage' => FeeBlockingStage::FinalExam,
                ],
            ], $admin);
        } finally {
            $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);
            $this->assertSame(0, $invoice->installments()->count());
        }
    }

    public function test_split_invoice_creates_termin_installments_with_independent_blocking_and_sum_integrity(): void
    {
        [$student, $period, $invoice, $admin] = $this->createStudentWithUnpaidInvoice(4000000.00);
        $splitService = app(InvoiceSplitService::class);
        $snapService = app(MidtransSnapService::class);
        $blocking = app(AcademicBlockingService::class);

        $installments = $splitService->split($invoice, [
            [
                'amount' => 2500000.00,
                'due_date' => '2026-09-10',
                'blocking_stage' => FeeBlockingStage::StudyPlan,
            ],
            [
                'amount' => 1500000.00,
                'due_date' => '2026-11-15',
                'blocking_stage' => FeeBlockingStage::FinalExam,
            ],
        ], $admin);

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Split, $invoice->status);
        $this->assertCount(2, $installments);

        $sumNet = round((float) $installments->sum('net_amount'), 2);
        $this->assertSame((float) $invoice->net_amount, $sumNet);

        /** @var Invoice $termin1 */
        $termin1 = $installments[0];
        /** @var Invoice $termin2 */
        $termin2 = $installments[1];

        $this->assertSame($invoice->id, $termin1->parent_invoice_id);
        $this->assertSame(1, $termin1->installment_number);
        $this->assertSame(FeeBlockingStage::StudyPlan, $termin1->blocking_stage);
        $this->assertSame('2026-09-10', $termin1->due_date->toDateString());

        $this->assertSame($invoice->id, $termin2->parent_invoice_id);
        $this->assertSame(2, $termin2->installment_number);
        $this->assertSame(FeeBlockingStage::FinalExam, $termin2->blocking_stage);
        $this->assertSame('2026-11-15', $termin2->due_date->toDateString());

        // Initially both KRS (Termin 1) and Exam Card (Termin 2) are blocked.
        $this->assertFalse($blocking->isEligibleForKrs($student, $period));
        $this->assertFalse($blocking->isEligibleForExamCard($student, $period));

        // Child installments cannot be split again.
        try {
            $splitService->split($termin1, [
                ['amount' => 1250000.00, 'due_date' => '2026-09-05', 'blocking_stage' => FeeBlockingStage::StudyPlan],
                ['amount' => 1250000.00, 'due_date' => '2026-09-10', 'blocking_stage' => FeeBlockingStage::StudyPlan],
            ], $admin);
            $this->fail('Expected FinanceException when splitting a child installment.');
        } catch (FinanceException) {
            $this->assertTrue(true);
        }

        // Paying Termin 1 via Midtrans unlocks KRS while Termin 2 still blocks Exam Card / Final Exam.
        $paymentT1 = $snapService->createSnapTransaction($termin1, static fn (): string => 'snap-termin-1');
        $this->settleViaWebhook($paymentT1->midtrans_order_id, (string) $paymentT1->amount_paid);

        $this->assertSame(InvoiceStatus::Paid, $termin1->fresh()->status);
        $this->assertTrue($blocking->isEligibleForKrs($student, $period));
        $this->assertFalse($blocking->isEligibleForExamCard($student, $period));
        $this->assertFalse($blocking->isEligible($student, FeeBlockingStage::FinalExam, $period));

        // Paying Termin 2 unlocks Exam Card / Final Exam.
        $paymentT2 = $snapService->createSnapTransaction($termin2, static fn (): string => 'snap-termin-2');
        $this->settleViaWebhook($paymentT2->midtrans_order_id, (string) $paymentT2->amount_paid);

        $this->assertSame(InvoiceStatus::Paid, $termin2->fresh()->status);
        $this->assertTrue($blocking->isEligibleForExamCard($student, $period));
        $this->assertTrue($blocking->isEligible($student, FeeBlockingStage::FinalExam, $period));
    }

    private function settleViaWebhook(string $orderId, string $grossAmount): void
    {
        $statusCode = '200';
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.self::TEST_SERVER_KEY);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-'.$orderId,
            'payment_type' => 'bank_transfer',
        ])->assertOk();
    }

    /**
     * @return array{0: Student, 1: AcademicPeriod, 2: Invoice, 3: User}
     */
    private function createStudentWithUnpaidInvoice(float $amount): array
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();

        $admin = User::factory()->create();
        $admin->assignRole(UserRole::FinanceAdmin->value);

        $nim = '2026IF'.random_int(2000, 8999);
        $user = User::factory()->create([
            'name' => 'Split Student '.$nim,
            'username' => $nim,
        ]);
        $user->assignRole(UserRole::Student->value);

        $student = Student::query()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => 'Split Student '.$nim,
            'email' => strtolower($nim).'@student.siakad.test',
            'feeder_financing_code' => FeederFinancingCode::SelfFunded->value,
            'status' => StudentStatus::Active,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-SPLIT-'.$nim,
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

        return [$student, $period, $invoice, $admin];
    }
}
