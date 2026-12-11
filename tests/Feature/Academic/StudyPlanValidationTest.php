<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\CoursePrerequisite;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use App\Services\Academic\StudyPlanService;
use App\Services\Academic\StudyPlanValidationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyPlanValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_krs_is_blocked_when_academic_blocking_service_flags_unpaid_ukt_and_unblocked_when_paid(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $student = $this->createStudent($program, $period, '2026IF0001');
        $course = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $class = $this->createCourseClass($program, $period, $course, 'A', DayOfWeek::Monday, '08:00:00', '10:30:00', 30);

        $tuitionFeeType = FeeType::query()->firstOrCreate(
            ['code' => 'UKT_TEST'],
            [
                'name' => 'Tuition Fee (UKT)',
                'blocking_stage' => FeeBlockingStage::StudyPlan,
                'is_active' => true,
            ],
        );

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-KRS-BLOCK-001',
            'academic_period_id' => $period->id,
            'fee_type_id' => $tuitionFeeType->id,
            'blocking_stage' => FeeBlockingStage::StudyPlan,
            'student_id' => $student->id,
            'gross_amount' => 3500000.00,
            'discount_amount' => 0.00,
            'net_amount' => 3500000.00,
            'admin_fee' => 0.00,
            'total_payable' => 3500000.00,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ]);

        $studyPlanService = app(StudyPlanService::class);

        try {
            $studyPlanService->addCourseClass($student, $period, $class);
            $this->fail('Expected AcademicException when student has unpaid UKT blocking study_plan.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString(__('finance.blocking.blocked_reason', [
                'count' => 1,
                'amount' => '3,500,000.00',
            ]), $exception->getMessage());
        }

        // Settle the invoice -> KRS immediately succeeds.
        $invoice->forceFill([
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
        ])->save();

        $item = $studyPlanService->addCourseClass($student, $period, $class);
        $this->assertSame($class->id, $item->course_class_id);
        $this->assertSame(3, $item->credits);
    }

    public function test_krs_enforces_prerequisites_seat_capacity_schedule_conflicts_and_max_sks_by_previous_ips(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $prevPeriod = AcademicPeriod::query()->where('code', '20252')->firstOrFail();
        $currentPeriod = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $studentA = $this->createStudent($program, $prevPeriod, '2025IF0001');
        $studentB = $this->createStudent($program, $prevPeriod, '2025IF0002');
        $approver = User::query()->where('username', 'superadmin')->firstOrFail();

        $if101 = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $if201 = Course::query()->withoutUnitScope()->where('code', 'IF201')->firstOrFail();

        // Ensure prerequisite IF101 (min 2.00) -> IF201 exists.
        CoursePrerequisite::query()->updateOrCreate(
            ['course_id' => $if201->id, 'prerequisite_course_id' => $if101->id],
            ['min_grade_point' => 2.00],
        );

        $studyPlanService = app(StudyPlanService::class);
        $gradeService = app(GradeCalculationService::class);
        $validationService = app(StudyPlanValidationService::class);

        // Give studentA a previous semester (20252) with IF101 graded D (1.00) -> IPS = 1.00 (max 12 SKS) & prerequisite NOT met!
        $prevClass = $this->createCourseClass($program, $prevPeriod, $if101, 'A', DayOfWeek::Monday, '08:00:00', '10:30:00', 40);
        $prevItemA = $studyPlanService->addCourseClass($studentA, $prevPeriod, $prevClass);
        $studyPlanService->submit($prevItemA->studyPlan);
        $studyPlanService->approve($prevItemA->studyPlan, $approver);
        $gradeService->saveItemScores($prevItemA, ['numeric_score' => 45.00], true, $approver); // D = 1.00

        $this->assertSame(12, $validationService->resolveMaxCredits($studentA, $currentPeriod));

        // 1. Prerequisite check: studentA failed IF101 (1.00 < 2.00) -> blocked from IF201.
        $if201Class = $this->createCourseClass($program, $currentPeriod, $if201, 'A', DayOfWeek::Tuesday, '08:00:00', '10:30:00', 1);

        try {
            $studyPlanService->addCourseClass($studentA, $currentPeriod, $if201Class);
            $this->fail('Expected AcademicException for unmet course prerequisite.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString('IF101', $exception->getMessage());
        }

        // Give studentB a passing grade in IF101 (A = 4.00) -> IPS 4.00 (max 24 SKS) & prerequisite MET!
        $prevItemB = $studyPlanService->addCourseClass($studentB, $prevPeriod, $prevClass);
        $studyPlanService->submit($prevItemB->studyPlan);
        $studyPlanService->approve($prevItemB->studyPlan, $approver);
        $gradeService->saveItemScores($prevItemB, ['numeric_score' => 92.00], true, $approver); // A = 4.00

        $this->assertSame(24, $validationService->resolveMaxCredits($studentB, $currentPeriod));

        // 2. Seat capacity check: IF201 class has capacity = 1. StudentB takes the 1 seat.
        $studyPlanService->addCourseClass($studentB, $currentPeriod, $if201Class);
        $this->assertSame(0, $validationService->getAvailableSeats($if201Class));

        // StudentC who also passed IF101 is blocked because class capacity is full.
        $studentC = $this->createStudent($program, $prevPeriod, '2025IF0003');
        $prevItemC = $studyPlanService->addCourseClass($studentC, $prevPeriod, $prevClass);
        $studyPlanService->submit($prevItemC->studyPlan);
        $studyPlanService->approve($prevItemC->studyPlan, $approver);
        $gradeService->saveItemScores($prevItemC, ['numeric_score' => 88.00], true, $approver);

        try {
            $studyPlanService->addCourseClass($studentC, $currentPeriod, $if201Class);
            $this->fail('Expected AcademicException when class seat capacity is full.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString('IF201', $exception->getMessage());
        }

        // 3. Schedule conflict check: create IF202 overlapping Tuesday 09:00-11:00 with studentB's IF201 (08:00-10:30).
        $if202 = Course::query()->withoutUnitScope()->where('code', 'IF202')->firstOrFail();
        $conflictClass = $this->createCourseClass($program, $currentPeriod, $if202, 'A', DayOfWeek::Tuesday, '09:00:00', '11:00:00', 30);

        try {
            $studyPlanService->addCourseClass($studentB, $currentPeriod, $conflictClass);
            $this->fail('Expected AcademicException on overlapping schedule.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString('IF202', $exception->getMessage());
            $this->assertStringContainsString('IF201', $exception->getMessage());
        }

        // Non-overlapping class on Tuesday 10:30-12:30 succeeds.
        $nonConflictClass = $this->createCourseClass($program, $currentPeriod, $if202, 'B', DayOfWeek::Tuesday, '10:30:00', '12:30:00', 30);
        $studyPlanService->addCourseClass($studentB, $currentPeriod, $nonConflictClass);

        // 4. Max SKS limit from previous IPS: studentA has IPS 1.00 => max 12 SKS.
        // Add 4 courses of 3 SKS each (12 SKS total) -> succeeds; 5th course (15 SKS > 12 SKS) -> rejected!
        $days = [DayOfWeek::Monday, DayOfWeek::Tuesday, DayOfWeek::Wednesday, DayOfWeek::Thursday, DayOfWeek::Friday];
        for ($i = 1; $i <= 5; $i++) {
            $course = Course::query()->withoutUnitScope()->create([
                'study_program_id' => $program->id,
                'code' => 'IF30'.$i,
                'name' => 'Elective Course '.$i,
                'theory_credits' => 3,
                'practice_credits' => 0,
                'total_credits' => 3,
                'course_type' => CourseType::Elective,
                'is_active' => true,
            ]);
            $cls = $this->createCourseClass($program, $currentPeriod, $course, 'A', $days[$i - 1], '13:00:00', '15:00:00', 30);

            if ($i <= 4) {
                $studyPlanService->addCourseClass($studentA, $currentPeriod, $cls);
            } else {
                try {
                    $studyPlanService->addCourseClass($studentA, $currentPeriod, $cls);
                    $this->fail('Expected AcademicException when exceeding max SKS from previous IPS.');
                } catch (AcademicException $exception) {
                    $this->assertStringContainsString('15', $exception->getMessage());
                    $this->assertStringContainsString('12', $exception->getMessage());
                }
            }
        }
    }

    public function test_academic_advisor_approval_and_revision_workflow(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->where('homebase_program_id', $program->id)->firstOrFail();
        $advisorUser = $lecturer->user;

        $student = $this->createStudent($program, $period, '2026IF0099', $lecturer->id);
        $if101 = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $if102 = Course::query()->withoutUnitScope()->where('code', 'IF102')->firstOrFail();

        $class1 = $this->createCourseClass($program, $period, $if101, 'A', DayOfWeek::Monday, '08:00:00', '10:30:00', 30);
        $class2 = $this->createCourseClass($program, $period, $if102, 'A', DayOfWeek::Wednesday, '08:00:00', '10:30:00', 30);

        $studyPlanService = app(StudyPlanService::class);

        // Student adds 1 course and submits.
        $item1 = $studyPlanService->addCourseClass($student, $period, $class1);
        $plan = $studyPlanService->submit($item1->studyPlan);
        $this->assertSame(StudyPlanStatus::Submitted, $plan->status);

        // PA rejects with revision note.
        $plan = $studyPlanService->reject($plan, $advisorUser, 'Please also add Discrete Mathematics.');
        $this->assertSame(StudyPlanStatus::Rejected, $plan->status);
        $this->assertSame('Please also add Discrete Mathematics.', $plan->rejection_note);

        // Student adds IF102 and resubmits.
        $studyPlanService->addCourseClass($student, $period, $class2);
        $plan = $studyPlanService->submit($plan->fresh());
        $this->assertSame(StudyPlanStatus::Submitted, $plan->status);
        $this->assertNull($plan->rejection_note);
        $this->assertSame(6, $plan->total_credits);

        // PA approves -> status becomes Approved and AKM is initialized.
        $plan = $studyPlanService->approve($plan, $advisorUser);
        $this->assertSame(StudyPlanStatus::Approved, $plan->status);
        $this->assertSame($advisorUser->id, $plan->approved_by);
        $this->assertNotNull($plan->approved_at);

        $this->assertDatabaseHas('academic_student_activities', [
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'semester_credits' => 6,
        ]);
    }

    private function createStudent(StudyProgram $program, AcademicPeriod $entryPeriod, string $nim, ?int $advisorId = null): Student
    {
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $user = User::factory()->create(['username' => $nim]);
        $user->assignRole(UserRole::Student->value);

        return Student::query()->withoutUnitScope()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $entryPeriod->id,
            'advisor_lecturer_id' => $advisorId,
            'nim' => $nim,
            'full_name' => 'Student '.$nim,
            'status' => StudentStatus::Active,
        ]);
    }

    private function createCourseClass(
        StudyProgram $program,
        AcademicPeriod $period,
        Course $course,
        string $name,
        DayOfWeek $day,
        string $start,
        string $end,
        int $capacity,
    ): CourseClass {
        return CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $course->id,
            'name' => $name,
            'capacity' => $capacity,
            'day_of_week' => $day,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
        ]);
    }
}
