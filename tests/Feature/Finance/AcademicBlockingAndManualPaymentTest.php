<?php

namespace Tests\Feature\Finance;

use App\Enums\FeeBlockingStage;
use App\Enums\FeederFinancingCode;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Finance\FeeSchedules\Pages\ListFeeSchedules;
use App\Filament\Resources\Finance\FeeTypes\Pages\ListFeeTypes;
use App\Filament\Resources\Finance\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Finance\Payments\Pages\ListPayments;
use App\Filament\Resources\Finance\Scholarships\Pages\ListScholarships;
use App\Filament\Resources\Finance\StudentScholarships\Pages\ListStudentScholarships;
use App\Filament\Student\Pages\StudentBillingPage;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Finance\AcademicBlockingService;
use App\Services\Finance\ManualPaymentVerificationService;
use App\Settings\FinanceSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AcademicBlockingAndManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_academic_blocking_respects_settings_toggles_and_manual_transfer_approval_with_activity_log(): void
    {
        [$student, $period, $krsInvoice, $examInvoice] = $this->createStudentWithKrsAndExamInvoices();

        $financeAdmin = User::factory()->create();
        $financeAdmin->assignRole(UserRole::FinanceAdmin->value);

        $blocking = app(AcademicBlockingService::class);
        $manualService = app(ManualPaymentVerificationService::class);
        $financeSettings = app(FinanceSettings::class);

        // Both blocking switches enabled -> student is blocked on KRS and Exam Card.
        $financeSettings->block_study_plan_on_unpaid_invoice = true;
        $financeSettings->block_exam_on_unpaid_invoice = true;
        $financeSettings->enable_manual_transfer = true;
        $financeSettings->save();

        $this->assertFalse($blocking->isEligibleForKrs($student, $period));
        $this->assertFalse($blocking->isEligibleForExamCard($student, $period));

        // Disabling KRS blocking toggle allows KRS while Exam Card remains blocked.
        $financeSettings->block_study_plan_on_unpaid_invoice = false;
        $financeSettings->save();

        $this->assertTrue($blocking->isEligibleForKrs($student, $period));
        $this->assertFalse($blocking->isEligibleForExamCard($student, $period));

        // Re-enable KRS blocking toggle.
        $financeSettings->block_study_plan_on_unpaid_invoice = true;
        $financeSettings->save();
        $this->assertFalse($blocking->isEligibleForKrs($student, $period));

        // Student submits manual transfer proof; Finance Admin rejects first attempt.
        $firstPayment = $manualService->submitProof(
            $krsInvoice,
            'payment-proofs/blurry-receipt.jpg',
            'First bank transfer',
            $student->user,
        );

        $rejected = $manualService->reject($firstPayment, $financeAdmin, 'Receipt amount unreadable');
        $this->assertSame(PaymentStatus::Rejected, $rejected->status);
        $this->assertSame(InvoiceStatus::Unpaid, $krsInvoice->fresh()->status);
        $this->assertFalse($blocking->isEligibleForKrs($student, $period));

        $this->assertTrue(
            Activity::query()
                ->where('log_name', 'finance')
                ->where('event', 'manual_payment_rejected')
                ->where('causer_id', $financeAdmin->id)
                ->where('subject_id', $firstPayment->id)
                ->exists(),
        );

        // Student submits valid proof; Finance Admin approves -> unlocks KRS and logs audit trail.
        $secondPayment = $manualService->submitProof(
            $krsInvoice,
            'payment-proofs/valid-receipt.pdf',
            'Clear bank transfer proof',
            $student->user,
        );

        $approved = $manualService->approve($secondPayment, $financeAdmin, 'Matched bank statement');
        $this->assertSame(PaymentStatus::Verified, $approved->status);
        $this->assertSame(PaymentMethod::ManualTransfer, $approved->payment_method);
        $this->assertSame($financeAdmin->id, $approved->verified_by);
        $this->assertSame(InvoiceStatus::Paid, $krsInvoice->fresh()->status);
        $this->assertTrue($blocking->isEligibleForKrs($student, $period));
        $this->assertFalse($blocking->isEligibleForExamCard($student, $period));

        $this->assertTrue(
            Activity::query()
                ->where('log_name', 'finance')
                ->where('event', 'manual_payment_approved')
                ->where('causer_id', $financeAdmin->id)
                ->where('subject_id', $secondPayment->id)
                ->exists(),
        );

        // Waiving the exam invoice unlocks Exam Card clearance.
        $manualService->waiveInvoice($examInvoice, $financeAdmin, 'Approved emergency exam fee waiver');
        $this->assertSame(InvoiceStatus::Waived, $examInvoice->fresh()->status);
        $this->assertTrue($blocking->isEligibleForExamCard($student, $period));
    }

    public function test_admin_finance_resources_and_student_billing_portal_render_cleanly(): void
    {
        [$student, , $krsInvoice] = $this->createStudentWithKrsAndExamInvoices();

        $financeAdmin = User::factory()->create();
        $financeAdmin->assignRole(UserRole::FinanceAdmin->value);

        $this->actingAs($financeAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListFeeTypes::class)->assertSuccessful();
        Livewire::test(ListFeeSchedules::class)->assertSuccessful();
        Livewire::test(ListScholarships::class)->assertSuccessful();
        Livewire::test(ListStudentScholarships::class)->assertSuccessful();
        Livewire::test(ListInvoices::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$krsInvoice])
            ->callTableAction('split_installments', $krsInvoice, data: [
                'installments' => [
                    [
                        'amount' => 2000000.00,
                        'due_date' => '2026-09-15',
                        'blocking_stage' => FeeBlockingStage::StudyPlan->value,
                    ],
                    [
                        'amount' => 2000000.00,
                        'due_date' => '2026-11-15',
                        'blocking_stage' => FeeBlockingStage::FinalExam->value,
                    ],
                ],
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(InvoiceStatus::Split, $krsInvoice->fresh()->status);
        $this->assertSame(2, $krsInvoice->installments()->count());

        Livewire::test(ListPayments::class)->assertSuccessful();

        // Student portal renders billing history and Pay Now action for the authenticated student.
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));

        $this->get('/student')->assertOk();

        $firstInstallment = $krsInvoice->installments()->orderBy('installment_number')->firstOrFail();

        Livewire::test(StudentBillingPage::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$krsInvoice, $firstInstallment])
            ->assertTableActionVisible('pay_now', $firstInstallment)
            ->assertTableActionHidden('pay_now', $krsInvoice);
    }

    /**
     * @return array{0: Student, 1: AcademicPeriod, 2: Invoice, 3: Invoice}
     */
    private function createStudentWithKrsAndExamInvoices(): array
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();
        $examFeeType = FeeType::query()->where('code', 'FINAL_EXAM')->firstOrFail();

        $nim = '2026IF'.random_int(3000, 9999);
        $user = User::factory()->create([
            'name' => 'Clearance Student '.$nim,
            'username' => $nim,
        ]);
        $user->assignRole(UserRole::Student->value);

        $student = Student::query()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => 'Clearance Student '.$nim,
            'email' => strtolower($nim).'@student.siakad.test',
            'feeder_financing_code' => FeederFinancingCode::SelfFunded->value,
            'status' => StudentStatus::Active,
        ]);

        $krsInvoice = Invoice::query()->create([
            'invoice_number' => 'INV-KRS-'.$nim,
            'academic_period_id' => $period->id,
            'fee_type_id' => $uktFeeType->id,
            'blocking_stage' => FeeBlockingStage::StudyPlan,
            'student_id' => $student->id,
            'gross_amount' => 4000000.00,
            'discount_amount' => 0.00,
            'net_amount' => 4000000.00,
            'admin_fee' => 0.00,
            'total_payable' => 4000000.00,
            'due_date' => '2026-09-30',
            'status' => InvoiceStatus::Unpaid,
        ]);

        $examInvoice = Invoice::query()->create([
            'invoice_number' => 'INV-EXAM-'.$nim,
            'academic_period_id' => $period->id,
            'fee_type_id' => $examFeeType->id,
            'blocking_stage' => FeeBlockingStage::FinalExam,
            'student_id' => $student->id,
            'gross_amount' => 500000.00,
            'discount_amount' => 0.00,
            'net_amount' => 500000.00,
            'admin_fee' => 0.00,
            'total_payable' => 500000.00,
            'due_date' => '2026-12-01',
            'status' => InvoiceStatus::Unpaid,
        ]);

        return [$student, $period, $krsInvoice, $examInvoice];
    }
}
