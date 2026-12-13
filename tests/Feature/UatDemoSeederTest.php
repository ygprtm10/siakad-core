<?php

namespace Tests\Feature;

use App\Enums\ApplicantStatus;
use App\Enums\InvoiceStatus;
use App\Enums\StudyPlanStatus;
use App\Models\Academic\CourseClass;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\CourseEvaluationGateService;
use App\Services\Academic\GraduationEligibilityService;
use App\Services\Admission\GenerateStudentNumberService;
use App\Services\Admission\StudentEnrollmentService;
use App\Services\Finance\AcademicBlockingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UatDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_does_not_seed_uat_demo_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::query()->count());
        $this->assertDatabaseMissing('users', ['email' => 'academic.ti@siakad.test']);
        $this->assertDatabaseMissing('users', ['email' => 'student.unpaid@siakad.test']);
        $this->assertDatabaseMissing('users', ['email' => 'applicant.draft@siakad.test']);
    }

    public function test_uat_demo_seeder_is_idempotent_and_verifies_all_accounts(): void
    {
        $this->seed(UatDemoSeeder::class);

        $countsAfterFirstRun = [
            'users' => User::query()->count(),
            'students' => Student::query()->withoutUnitScope()->count(),
            'applicants' => Applicant::query()->count(),
            'invoices' => Invoice::query()->count(),
            'classes' => CourseClass::query()->withoutUnitScope()->count(),
            'study_plans' => StudyPlan::query()->count(),
        ];

        $this->seed(UatDemoSeeder::class);

        $this->assertSame($countsAfterFirstRun, [
            'users' => User::query()->count(),
            'students' => Student::query()->withoutUnitScope()->count(),
            'applicants' => Applicant::query()->count(),
            'invoices' => Invoice::query()->count(),
            'classes' => CourseClass::query()->withoutUnitScope()->count(),
            'study_plans' => StudyPlan::query()->count(),
        ]);

        $expectedEmails = [
            'superadmin@siakad.test',
            'academic.ti@siakad.test',
            'admission@siakad.test',
            'finance@siakad.test',
            'budi.santoso@siakad.test',
            'siti.rahmawati@siakad.test',
            'student.unpaid@siakad.test',
            'student.paid@siakad.test',
            'student.kipk@siakad.test',
            'student.final@siakad.test',
            'applicant.draft@siakad.test',
            'applicant.ready@siakad.test',
        ];

        foreach ($expectedEmails as $email) {
            /** @var User|null $user */
            $user = User::query()->where('email', $email)->first();

            $this->assertNotNull($user, "Expected demo user [{$email}] to exist.");
            $this->assertNotNull($user->email_verified_at, "Expected [{$email}] to have email_verified_at set.");
            $this->assertTrue($user->is_active, "Expected [{$email}] to be active.");
            $this->assertTrue(Hash::check('password', $user->password), "Expected [{$email}] to use password 'password'.");
        }
    }

    public function test_all_four_panels_expose_login_registration_and_accessible_pages(): void
    {
        $this->seed(UatDemoSeeder::class);

        // Centralized SSO login on /gate/login, legacy login redirects, and spmbfront applicant login.
        $this->get('/gate/login')->assertOk();
        $this->get('/spmbfront/login')->assertOk();
        $this->get('/login')->assertRedirect('/gate/login');
        $this->get('/admin/login')->assertRedirect('/gate/login');
        $this->get('/academic/login')->assertRedirect('/gate/login');
        $this->get('/finance/login')->assertRedirect('/gate/login');
        $this->get('/lecturer/login')->assertRedirect('/gate/login');
        $this->get('/lecturer')->assertRedirect('/academic');
        $this->get('/student/login')->assertRedirect('/gate/login');
        $this->get('/admission/login')->assertRedirect('/gate/login');
        $this->get('/admission/register')->assertRedirect('/pmb/register');

        // Dedicated back-office panels per role
        $academicAdmin = User::query()->where('email', 'academic.ti@siakad.test')->firstOrFail();
        $admissionAdmin = User::query()->where('email', 'admission@siakad.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@siakad.test')->firstOrFail();

        $this->actingAs($academicAdmin)->get('/academic')->assertOk();
        $this->actingAs($academicAdmin)->get('/academic/academic/course-classes')->assertOk();

        $this->flushSession();
        $this->actingAs($admissionAdmin)->get('/spmb')->assertOk();
        $this->actingAs($admissionAdmin)->get('/spmb/admission/applicants')->assertOk();
        $this->actingAs($admissionAdmin)->get('/admission')->assertRedirect('/spmb');

        $this->flushSession();
        $this->actingAs($financeAdmin)->get('/finance')->assertOk();
        $this->actingAs($financeAdmin)->get('/finance/finance/invoices')->assertOk();

        // Unit-scope isolation: academic.ti sees ONLY Study Program A (IF), not SI.
        $this->flushSession();
        $this->actingAs($academicAdmin);
        $visiblePrograms = StudyProgram::query()->pluck('code')->all();
        $this->assertSame(['IF'], $visiblePrograms);
        $this->assertFalse(
            CourseClass::query()->whereHas('studyProgram', static fn ($q) => $q->withoutUnitScope()->where('code', 'SI'))->exists(),
        );

        // /academic lecturer custom pages
        $budi = User::query()->where('email', 'budi.santoso@siakad.test')->firstOrFail();
        $siti = User::query()->where('email', 'siti.rahmawati@siakad.test')->firstOrFail();

        $this->flushSession();
        $this->actingAs($budi)->get('/academic')->assertOk();
        $this->actingAs($budi)->get('/academic/academic-advisory-page')->assertOk();
        $this->actingAs($budi)->get('/academic/bulk-attendance-bap-page')->assertOk();
        $this->actingAs($budi)->get('/academic/class-grid-grading-page')->assertOk();
        $this->actingAs($budi)->get('/academic/thesis-supervision-page')->assertOk();

        $this->flushSession();
        $this->actingAs($siti)->get('/academic/class-grid-grading-page')->assertOk();

        // /student pages
        $paidUser = User::query()->where('email', 'student.paid@siakad.test')->firstOrFail();
        $this->flushSession();
        $this->actingAs($paidUser)->get('/student')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-billing-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-study-plan-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-schedule-attendance-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-course-evaluation-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-grade-report-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-transcript-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-final-project-page')->assertOk();
        $this->actingAs($paidUser)->get('/student/student-graduation-page')->assertOk();

        // /spmbfront applicant portal
        $draftApplicantUser = User::query()->where('email', 'applicant.draft@siakad.test')->firstOrFail();
        $this->flushSession();
        $this->actingAs($draftApplicantUser)->get('/spmbfront')->assertOk();
    }

    public function test_all_student_and_applicant_uat_edge_cases_work_as_specified(): void
    {
        $this->seed(UatDemoSeeder::class);

        $activePeriod = AcademicPeriod::query()->active()->firstOrFail();
        $blockingService = app(AcademicBlockingService::class);
        $edomService = app(CourseEvaluationGateService::class);
        $graduationEligibility = app(GraduationEligibilityService::class);

        // 1. student.unpaid => blocked from KRS due to unpaid UKT invoice.
        $unpaidStudent = Student::query()->withoutUnitScope()->where('email', 'student.unpaid@siakad.test')->firstOrFail();
        $this->assertFalse($blockingService->isEligibleForKrs($unpaidStudent, $activePeriod));

        // 2. student.paid => eligible for KRS, KHS initially locked by EDOM, unlocks after EDOM submission + PDF returns 200.
        $paidUser = User::query()->where('email', 'student.paid@siakad.test')->firstOrFail();
        $paidStudent = $paidUser->student()->firstOrFail();
        $this->assertTrue($blockingService->isEligibleForKrs($paidStudent, $activePeriod));

        $initialEdomStatus = $edomService->getEvaluationStatus($paidStudent, $activePeriod);
        $this->assertFalse($initialEdomStatus['is_khs_unlocked']);
        $this->assertGreaterThan(0, count($initialEdomStatus['pending_class_ids']));

        $this->actingAs($paidUser)
            ->get(route('documents.khs.pdf', ['student' => $paidStudent->getKey(), 'period' => $activePeriod->getKey()]))
            ->assertForbidden();

        $answers = EvaluationQuestion::query()->activeOrdered()->pluck('id')->mapWithKeys(static fn (int $id): array => [$id => 5])->all();
        foreach ($initialEdomStatus['pending_classes'] as $pendingClass) {
            $edomService->submitEvaluation($paidStudent, $pendingClass, $answers, 'Great class!');
        }

        $this->assertTrue($edomService->canAccessGradeReport($paidStudent, $activePeriod));
        $this->actingAs($paidUser)
            ->get(route('documents.khs.pdf', ['student' => $paidStudent->getKey(), 'period' => $activePeriod->getKey()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 3. student.kipk => id_pembiayaan = 3, waived UKT invoice, eligible for KRS.
        $kipkStudent = Student::query()->withoutUnitScope()->where('email', 'student.kipk@siakad.test')->firstOrFail();
        $this->assertSame('3', $kipkStudent->feeder_financing_code);
        $this->assertTrue(
            Invoice::query()
                ->where('student_id', $kipkStudent->getKey())
                ->where('status', InvoiceStatus::Waived->value)
                ->exists(),
        );
        $this->assertTrue($blockingService->isEligibleForKrs($kipkStudent, $activePeriod));

        // 4. student.final => >= 144 SKS, passing GPA, passing thesis, finance cleared, and all 4 PDFs work.
        $finalUser = User::query()->where('email', 'student.final@siakad.test')->firstOrFail();
        $finalStudent = $finalUser->student()->firstOrFail();
        $checklist = $graduationEligibility->evaluate($finalStudent, null, $activePeriod);

        $this->assertTrue($checklist['credits_met']);
        $this->assertGreaterThanOrEqual(144, $checklist['earned_credits']);
        $this->assertTrue($checklist['gpa_met']);
        $this->assertTrue($checklist['thesis_passed']);
        $this->assertTrue($checklist['finance_cleared']);

        $finalActivePlan = StudyPlan::query()
            ->where('student_id', $finalStudent->getKey())
            ->where('academic_period_id', $activePeriod->getKey())
            ->where('status', StudyPlanStatus::Approved->value)
            ->firstOrFail();

        $this->actingAs($finalUser);
        $this->get(route('documents.krs.pdf', ['studyPlan' => $finalActivePlan->getKey()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('documents.khs.pdf', ['student' => $finalStudent->getKey(), 'period' => $activePeriod->getKey()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('documents.transcript.pdf', ['student' => $finalStudent->getKey()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('documents.exam-card.pdf', ['student' => $finalStudent->getKey(), 'period' => $activePeriod->getKey()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 5. applicant.draft => Draft status with null cascading region IDs.
        $draftApplicant = Applicant::query()->where('email', 'applicant.draft@siakad.test')->firstOrFail();
        $this->assertSame(ApplicantStatus::Draft, $draftApplicant->status);
        $this->assertNull($draftApplicant->province_region_id);
        $this->assertNull($draftApplicant->district_region_id);

        // 6. applicant.ready => Passed, verified docs, paid reregistration, ready for Generate NIM & Generate Student.
        $readyApplicant = Applicant::query()->where('email', 'applicant.ready@siakad.test')->firstOrFail();
        $this->assertSame(ApplicantStatus::Passed, $readyApplicant->status);
        $this->assertTrue($readyApplicant->is_reregistered);
        $this->assertNull($readyApplicant->nim);
        $this->assertNull($readyApplicant->student_id);

        $withNim = app(GenerateStudentNumberService::class)->generate($readyApplicant);
        $this->assertNotNull($withNim->nim);
        $this->assertSame(ApplicantStatus::Passed, $withNim->status);

        $enrolledStudent = app(StudentEnrollmentService::class)->enroll($withNim);
        $this->assertSame($withNim->nim, $enrolledStudent->nim);
        $this->assertSame(ApplicantStatus::Enrolled, $readyApplicant->fresh()->status);
    }
}

