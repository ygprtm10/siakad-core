<?php

namespace Tests\Feature\Finance;

use App\Enums\FeederFinancingCode;
use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Finance\FeeSchedule;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Finance\Scholarship;
use App\Models\Finance\StudentScholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Finance\AcademicBlockingService;
use App\Services\Finance\MassInvoiceGeneratorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MassInvoiceGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_bulk_generation_computes_regular_partial_percentage_fixed_and_kipk_waived_invoices_idempotently(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();

        $meritScholarship = Scholarship::query()->where('code', 'MERIT_50')->firstOrFail();
        $fixedScholarship = Scholarship::query()->where('code', 'FOUNDATION_1M')->firstOrFail();
        $kipkScholarship = Scholarship::query()->where('code', 'KIPK_100')->firstOrFail();

        $regularStudent = $this->createActiveStudent($program, $curriculum, $period, '2026IF0001', 'Regular Student');
        $partialPercentStudent = $this->createActiveStudent($program, $curriculum, $period, '2026IF0002', 'Merit Student');
        $partialFixedStudent = $this->createActiveStudent($program, $curriculum, $period, '2026IF0003', 'Foundation Student');
        $kipkStudent = $this->createActiveStudent($program, $curriculum, $period, '2026IF0004', 'KIP-K Student');

        StudentScholarship::query()->create([
            'scholarship_id' => $meritScholarship->id,
            'student_id' => $partialPercentStudent->id,
            'start_period_id' => $period->id,
            'is_active' => true,
        ]);

        StudentScholarship::query()->create([
            'scholarship_id' => $fixedScholarship->id,
            'student_id' => $partialFixedStudent->id,
            'start_period_id' => $period->id,
            'is_active' => true,
        ]);

        StudentScholarship::query()->create([
            'scholarship_id' => $kipkScholarship->id,
            'student_id' => $kipkStudent->id,
            'start_period_id' => $period->id,
            'is_active' => true,
        ]);

        $generator = app(MassInvoiceGeneratorService::class);
        $result = $generator->generateForPeriod($period, $uktFeeType, '2026-09-30', $program->id);

        $this->assertSame(4, $result['created']);
        $this->assertSame(1, $result['waived']);
        $this->assertSame(0, $result['skipped_existing']);
        $this->assertSame(0, $result['skipped_no_tariff']);

        // Regular student: 4,000,000 net, unpaid, id_pembiayaan = 1 (Mandiri).
        $regularInvoice = Invoice::query()->where('student_id', $regularStudent->id)->firstOrFail();
        $this->assertSame('4000000.00', (string) $regularInvoice->gross_amount);
        $this->assertSame('0.00', (string) $regularInvoice->discount_amount);
        $this->assertSame('4000000.00', (string) $regularInvoice->net_amount);
        $this->assertSame(InvoiceStatus::Unpaid, $regularInvoice->status);
        $this->assertSame(FeederFinancingCode::SelfFunded->value, $regularStudent->fresh()->feeder_financing_code);

        // Partial 50% scholarship: 2,000,000 discount, 2,000,000 net, unpaid, id_pembiayaan = 2.
        $meritInvoice = Invoice::query()->where('student_id', $partialPercentStudent->id)->firstOrFail();
        $this->assertSame('4000000.00', (string) $meritInvoice->gross_amount);
        $this->assertSame('2000000.00', (string) $meritInvoice->discount_amount);
        $this->assertSame('2000000.00', (string) $meritInvoice->net_amount);
        $this->assertSame(InvoiceStatus::Unpaid, $meritInvoice->status);
        $this->assertSame(FeederFinancingCode::PartialScholarship->value, $partialPercentStudent->fresh()->feeder_financing_code);

        // Partial fixed scholarship: 1,000,000 discount, 3,000,000 net, unpaid, id_pembiayaan = 2.
        $fixedInvoice = Invoice::query()->where('student_id', $partialFixedStudent->id)->firstOrFail();
        $this->assertSame('4000000.00', (string) $fixedInvoice->gross_amount);
        $this->assertSame('1000000.00', (string) $fixedInvoice->discount_amount);
        $this->assertSame('3000000.00', (string) $fixedInvoice->net_amount);
        $this->assertSame(InvoiceStatus::Unpaid, $fixedInvoice->status);
        $this->assertSame(FeederFinancingCode::PartialScholarship->value, $partialFixedStudent->fresh()->feeder_financing_code);

        // 100% KIP-K scholarship: net = 0, auto-waived, id_pembiayaan = 3, bypasses KRS blocking.
        $kipkInvoice = Invoice::query()->where('student_id', $kipkStudent->id)->firstOrFail();
        $this->assertSame('4000000.00', (string) $kipkInvoice->gross_amount);
        $this->assertSame('4000000.00', (string) $kipkInvoice->discount_amount);
        $this->assertSame('0.00', (string) $kipkInvoice->net_amount);
        $this->assertSame('0.00', (string) $kipkInvoice->total_payable);
        $this->assertSame(InvoiceStatus::Waived, $kipkInvoice->status);
        $this->assertNotNull($kipkInvoice->paid_at);
        $this->assertSame(FeederFinancingCode::FullScholarship->value, $kipkStudent->fresh()->feeder_financing_code);

        $blocking = app(AcademicBlockingService::class);
        $this->assertTrue($blocking->isEligibleForKrs($kipkStudent, $period));
        $this->assertFalse($blocking->isEligibleForKrs($regularStudent, $period));

        // Re-running generation for the same period & fee type must be strictly idempotent.
        $secondRun = $generator->generateForPeriod($period, $uktFeeType, '2026-09-30', $program->id);
        $this->assertSame(0, $secondRun['created']);
        $this->assertSame(4, $secondRun['skipped_existing']);
        $this->assertSame(4, Invoice::query()->where('fee_type_id', $uktFeeType->id)->count());
    }

    public function test_period_specific_tariff_takes_precedence_and_missing_tariff_is_skipped_cleanly(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();
        $graduationFeeType = FeeType::query()->where('code', 'GRADUATION')->firstOrFail();

        $student = $this->createActiveStudent($program, $curriculum, $period, '2026IF0010', 'Tariff Precedence Student');

        // Add a period-specific override tariff of IDR 5,250,000 over the 4,000,000 cohort default.
        FeeSchedule::query()->create([
            'fee_type_id' => $uktFeeType->id,
            'study_program_id' => $program->id,
            'academic_period_id' => $period->id,
            'cohort_year' => $student->getCohortYear(),
            'amount' => 5250000.00,
            'is_active' => true,
        ]);

        $generator = app(MassInvoiceGeneratorService::class);
        $result = $generator->generateForPeriod($period, $uktFeeType, '2026-09-30', $program->id);

        $this->assertSame(1, $result['created']);
        $invoice = $result['invoices']->first();
        $this->assertSame('5250000.00', (string) $invoice->gross_amount);

        // Graduation fee has no seeded tariff schedule, so student must be counted in skipped_no_tariff.
        $noTariffResult = $generator->generateForPeriod($period, $graduationFeeType, '2026-10-30', $program->id);
        $this->assertSame(0, $noTariffResult['created']);
        $this->assertSame(1, $noTariffResult['skipped_no_tariff']);
    }

    private function createActiveStudent(
        StudyProgram $program,
        Curriculum $curriculum,
        AcademicPeriod $period,
        string $nim,
        string $name,
    ): Student {
        $user = User::factory()->create([
            'name' => $name,
            'username' => $nim,
        ]);
        $user->assignRole(UserRole::Student->value);

        return Student::query()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => $name,
            'email' => strtolower($nim).'@student.siakad.test',
            'feeder_financing_code' => FeederFinancingCode::SelfFunded->value,
            'status' => StudentStatus::Active,
        ]);
    }
}
