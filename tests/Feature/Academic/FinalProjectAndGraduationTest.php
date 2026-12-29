<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\FeeBlockingStage;
use App\Enums\FinalProjectStatus;
use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Filament\Academic\Resources\FinalTheses\Pages\ListFinalTheses;
use App\Filament\Academic\Resources\YudisiumEligibilities\Pages\ListYudisiumEligibilities;
use App\Filament\Student\Pages\StudentFinalProjectPage;
use App\Filament\Student\Pages\StudentGraduationPage;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Graduation;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\FinalProjectService;
use App\Services\Academic\GraduationEligibilityService;
use App\Services\Academic\GraduationFinalizationService;
use App\Settings\AcademicSettings;
use App\Settings\FinanceSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinalProjectAndGraduationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_compact_thesis_lifecycle_submission_plotting_supervision_log_and_defense_grade(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        $student = $this->createStudent($program, $period, '2026TA0001', 'Thesis Student');
        $supervisor1 = Lecturer::query()->withoutUnitScope()->firstOrFail();
        $supervisor2 = Lecturer::query()->withoutUnitScope()->create([
            'homebase_program_id' => $program->id,
            'nidn' => '0411112222',
            'full_name' => 'Dr. Second Supervisor',
            'is_active' => true,
        ]);
        $examinerUser = User::factory()->create();
        $examinerUser->assignRole(UserRole::Lecturer->value);
        $examiner1 = Lecturer::query()->withoutUnitScope()->create([
            'homebase_program_id' => $program->id,
            'user_id' => $examinerUser->id,
            'nidn' => '0411113333',
            'full_name' => 'Dr. First Examiner',
            'is_active' => true,
        ]);

        $service = app(FinalProjectService::class);

        // 1. Student submits thesis title proposal.
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        Livewire::test(StudentFinalProjectPage::class)
            ->assertSee(__('academic.student_portal.final_project.not_submitted'))
            ->callAction('submit_proposal', data: [
                'title' => 'Design and Implementation of Automated Academic Compliance Engine',
                'abstract' => 'Abstract summarizing modular monolith architecture.',
            ])->assertHasNoActionErrors()->assertSee('Design and Implementation');
        $project = FinalProject::where('student_id', $student->id)->sole();

        $this->assertSame(FinalProjectStatus::Proposed, $project->status);
        $this->assertNull($project->first_supervisor_id);

        // 2. Admin approves proposal and plots supervisors & examiners.
        $project = $service->approveAndPlot(
            $project,
            $superAdmin,
            $supervisor1->id,
            $supervisor2->id,
            $examiner1->id,
            null,
        );

        $this->assertSame(FinalProjectStatus::Approved, $project->status);
        $this->assertSame($supervisor1->id, $project->first_supervisor_id);
        $this->assertSame($supervisor2->id, $project->second_supervisor_id);
        $this->assertSame($examiner1->id, $project->first_examiner_id);
        $this->assertNotNull($project->approved_at);

        // 3. Unassigned lecturer (examiner) cannot record supervision logs.
        try {
            $service->recordSupervisionLog($project, $examiner1, '2026-10-15', 'Should fail');
            $this->fail('Expected AcademicException when non-supervisor logs supervision.');
        } catch (AcademicException) {
            $this->assertTrue(true);
        }

        // 4. Assigned supervisor logs supervision date & summary, transitioning thesis to InProgress.
        $log = $service->recordSupervisionLog(
            $project,
            $supervisor1,
            '2026-10-15',
            'Reviewed methodology and system database schema.',
            true,
        );

        $this->assertTrue($log->is_verified);
        $this->assertSame('2026-10-15', $log->guidance_date->toDateString());
        $this->assertSame(FinalProjectStatus::InProgress, $project->refresh()->status);

        $this->actingAs($supervisor1->user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
        Livewire::test(ThesisSupervisionPage::class)
            ->assertSee('class="campus lecturer-workspace"', false)->assertSee($project->title);
        Livewire::test(\App\Livewire\Academic\LecturerThesisWorkspace::class)
            ->set('periodId', $project->academic_period_id)
            ->assertSee(__('lecturer_home.thesis_summary'))
            ->call('open', $project->id, 'history')->assertSee($log->notes)
            ->call('open', $project->id, 'log')->set('notes', 'Reviewed final revisions.')
            ->call('save')->assertHasNoErrors();
        $this->assertTrue($project->logs()->where('lecturer_id', $supervisor1->id)
            ->where('notes', 'Reviewed final revisions.')->where('is_verified', true)->exists());
        Livewire::test(\App\Livewire\Academic\LecturerThesisWorkspace::class)
            ->set('periodId', 999999)->assertNotFound();

        $this->actingAs($examinerUser);
        Livewire::test(\App\Livewire\Academic\LecturerThesisWorkspace::class)
            ->call('open', $project->id, 'log')->assertForbidden();
        Livewire::test(\App\Livewire\Academic\LecturerThesisWorkspace::class)
            ->call('open', $project->id, 'grade')->set('score', 101)->call('save')->assertHasErrors('score')
            ->set('score', 88.50)->set('date', '2026-11-20')->call('save')->assertHasNoErrors();
        $project->refresh();
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));

        $this->assertSame(FinalProjectStatus::Passed, $project->status);
        $this->assertTrue($project->is_passing);
        $this->assertSame('A', $project->grade_letter);
        $this->assertEquals(4.00, (float) $project->grade_point);
        $this->assertTrue($project->hasPassingDefense());
        Livewire::test(StudentFinalProjectPage::class)
            ->assertSee('Dr. Second Supervisor')->assertSee('Dr. First Examiner')
            ->assertSee($log->notes)->assertSee('Reviewed final revisions.')->assertSee(__('student_home.verified'))
            ->assertSee('88.50 (A)');
    }

    public function test_judicium_approval_is_rejected_until_sks_defense_finance_and_library_clearances_pass(): void
    {
        $academicSettings = app(AcademicSettings::class);
        $academicSettings->min_graduation_credits = 6;
        $academicSettings->min_graduation_gpa = 2.50;
        $academicSettings->save();

        $financeSettings = app(FinanceSettings::class);
        $financeSettings->block_graduation_on_unpaid_invoice = true;
        $financeSettings->save();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $supervisor = Lecturer::query()->withoutUnitScope()->firstOrFail();

        $student = $this->createStudent($program, $period, '2026YD0001', 'Judicium Candidate');

        $eligibilityService = app(GraduationEligibilityService::class);
        $finalizationService = app(GraduationFinalizationService::class);
        $thesisService = app(FinalProjectService::class);

        // Create an unpaid graduation-stage invoice so AcademicBlockingService blocks graduation.
        $graduationFeeType = FeeType::query()->firstOrCreate(
            ['code' => 'YUDISIUM'],
            [
                'name' => 'Graduation Fee',
                'blocking_stage' => FeeBlockingStage::Graduation,
                'is_active' => true,
            ],
        );

        $graduationInvoice = Invoice::query()->create([
            'invoice_number' => 'INV-GRAD-2026-0001',
            'academic_period_id' => $period->id,
            'fee_type_id' => $graduationFeeType->id,
            'blocking_stage' => FeeBlockingStage::Graduation,
            'student_id' => $student->id,
            'gross_amount' => 1500000.00,
            'discount_amount' => 0.00,
            'net_amount' => 1500000.00,
            'admin_fee' => 0.00,
            'total_payable' => 1500000.00,
            'due_date' => now()->addDays(14)->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ]);

        // Student applies for Judicium.
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        Livewire::test(StudentGraduationPage::class)
            ->assertSee(__('student_home.missing_requirements'))->assertSee('0 / 5')
            ->callAction('apply_judicium')->assertNotified()
            ->assertSee(GraduationStatus::Pending->getLabel())->assertActionHidden('apply_judicium');
        $graduation = Graduation::where('student_id', $student->id)->sole();
        $this->assertSame(GraduationStatus::Pending, $graduation->status);

        // Case 1: Missing SKS (0 < 6), GPA, thesis, finance, library -> rejected.
        $eval1 = $eligibilityService->evaluate($student, $graduation, $period);
        $this->assertFalse($eval1['eligible']);
        $this->assertFalse($eval1['credits_met']);
        $this->assertFalse($eval1['thesis_passed']);
        $this->assertFalse($eval1['finance_cleared']);
        $this->assertFalse($eval1['library_cleared']);

        try {
            $finalizationService->approveAndFinalize($graduation, $superAdmin, [
                'decree_number' => 'SK-YUD/2026/001',
                'decree_date' => '2026-12-01',
                'graduation_date' => '2026-12-05',
                'national_diploma_number' => 'PISN-2026-000001',
            ]);
            $this->fail('Expected Judicium approval to fail when requirements are incomplete.');
        } catch (AcademicException) {
            $this->assertSame(StudentStatus::Active, $student->refresh()->status);
        }

        // Fulfill SKS (6 credits >= 6) and GPA (4.00 >= 2.50).
        $this->grantCompletedCredits($student, $program, $period, 6, 90.00, 'A', 4.00, true);

        // Case 2: SKS & GPA met, but thesis defense not passed -> still rejected.
        $eval2 = $eligibilityService->evaluate($student, $graduation, $period);
        $this->assertTrue($eval2['credits_met']);
        $this->assertTrue($eval2['gpa_met']);
        $this->assertFalse($eval2['thesis_passed']);

        $project = $thesisService->submitProposal($student, $period, 'Final Project Title');
        $project = $thesisService->approveAndPlot($project, $superAdmin, $supervisor->id);
        $project = $thesisService->recordDefenseGrade($project, 40.00, '2026-11-10'); // Failing grade
        $this->assertSame(FinalProjectStatus::Failed, $project->status);

        try {
            $finalizationService->approveAndFinalize($graduation, $superAdmin, [
                'decree_number' => 'SK-YUD/2026/001',
                'decree_date' => '2026-12-01',
                'graduation_date' => '2026-12-05',
                'national_diploma_number' => 'PISN-2026-000001',
            ]);
            $this->fail('Expected Judicium approval to fail when thesis defense grade failed.');
        } catch (AcademicException) {
            $this->assertSame(GraduationStatus::Pending, $graduation->refresh()->status);
        }

        // Retake defense with passing grade.
        $thesisService->recordDefenseGrade($project, 86.00, '2026-11-25');

        // Case 3: SKS + GPA + Thesis met, but Finance & Library still incomplete -> rejected.
        $eval3 = $eligibilityService->evaluate($student, $graduation, $period);
        $this->assertTrue($eval3['thesis_passed']);
        $this->assertFalse($eval3['finance_cleared']);
        $this->assertFalse($eval3['library_cleared']);

        try {
            $finalizationService->approveAndFinalize($graduation, $superAdmin, [
                'decree_number' => 'SK-YUD/2026/001',
                'decree_date' => '2026-12-01',
                'graduation_date' => '2026-12-05',
                'national_diploma_number' => 'PISN-2026-000001',
            ]);
            $this->fail('Expected Judicium approval to fail when finance invoice is unpaid.');
        } catch (AcademicException) {
            $this->assertSame(StudentStatus::Active, $student->refresh()->status);
        }

        // Pay graduation invoice -> Finance cleared, but Library still false -> rejected.
        $graduationInvoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();

        $eval4 = $eligibilityService->evaluate($student, $graduation, $period);
        $this->assertTrue($eval4['finance_cleared']);
        $this->assertFalse($eval4['library_cleared']);

        try {
            $finalizationService->approveAndFinalize($graduation, $superAdmin, [
                'decree_number' => 'SK-YUD/2026/001',
                'decree_date' => '2026-12-01',
                'graduation_date' => '2026-12-05',
                'national_diploma_number' => 'PISN-2026-000001',
            ]);
            $this->fail('Expected Judicium approval to fail when library_cleared is false.');
        } catch (AcademicException) {
            $this->assertSame(StudentStatus::Active, $student->refresh()->status);
        }

        // Mark library_cleared = true -> All clearances pass -> Approval succeeds and transitions student to Graduated!
        $graduation = $finalizationService->updateClearance($graduation, true, 'All books returned.');
        $approved = $finalizationService->approveAndFinalize($graduation, $superAdmin, [
            'decree_number' => 'SK-YUD/2026/001',
            'decree_date' => '2026-12-01',
            'graduation_date' => '2026-12-05',
            'national_diploma_number' => 'PISN-2026-000001',
        ]);

        $this->assertSame(GraduationStatus::Approved, $approved->status);
        $this->assertSame(GraduationExitType::Graduated, $approved->exit_type);
        $this->assertSame('SK-YUD/2026/001', $approved->decree_number);
        $this->assertSame('PISN-2026-000001', $approved->national_diploma_number);
        $this->assertTrue($approved->library_cleared);
        $this->assertTrue($approved->finance_cleared);
        $this->assertSame(6, $approved->total_credits);
        $this->assertEquals(4.00, (float) $approved->final_gpa);
        $this->assertSame(StudentStatus::Graduated, $student->refresh()->status);
        Livewire::test(StudentGraduationPage::class)->assertOk()
            ->assertSee('SK-YUD/2026/001')->assertSee('PISN-2026-000001')
            ->assertSee('5 / 5')->assertActionHidden('apply_judicium');
    }

    public function test_drop_out_and_withdrawal_finalization_transitions_student_status(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $finalizationService = app(GraduationFinalizationService::class);

        $doStudent = $this->createStudent($program, $period, '2026DO0001', 'Drop Out Student');
        $doRecord = Graduation::query()->create([
            'student_id' => $doStudent->id,
            'academic_period_id' => $period->id,
            'exit_type' => GraduationExitType::DroppedOut,
            'status' => GraduationStatus::Pending,
        ]);

        $finalizationService->approveAndFinalize($doRecord, $superAdmin, [
            'exit_type' => GraduationExitType::DroppedOut,
            'decree_number' => 'SK-DO/2026/010',
            'decree_date' => '2026-12-01',
            'graduation_date' => '2026-12-01',
            'notes' => 'Exceeded maximum study duration.',
        ]);

        $this->assertSame(StudentStatus::DroppedOut, $doStudent->refresh()->status);

        $wdStudent = $this->createStudent($program, $period, '2026WD0001', 'Withdrawn Student');
        $wdRecord = Graduation::query()->create([
            'student_id' => $wdStudent->id,
            'academic_period_id' => $period->id,
            'exit_type' => GraduationExitType::Withdrawn,
            'status' => GraduationStatus::Pending,
        ]);

        $finalizationService->approveAndFinalize($wdRecord, $superAdmin, [
            'exit_type' => GraduationExitType::Withdrawn,
            'decree_number' => 'SK-WD/2026/011',
            'decree_date' => '2026-12-02',
            'graduation_date' => '2026-12-02',
            'notes' => 'Student personal withdrawal request.',
        ]);

        $this->assertSame(StudentStatus::Withdrawn, $wdStudent->refresh()->status);
    }

    public function test_stage_6_admin_lecturer_and_student_pages_render_and_respect_unit_scope(): void
    {
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $ifStudent = $this->createStudent($ifProgram, $period, '2026UI0001', 'IF Stage 6 Student');
        $siStudent = $this->createStudent($siProgram, $period, '2026UI0002', 'SI Stage 6 Student');

        $ifProject = FinalProject::query()->create([
            'student_id' => $ifStudent->id,
            'academic_period_id' => $period->id,
            'title' => 'IF Thesis Project',
            'status' => FinalProjectStatus::Proposed,
        ]);

        $siProject = FinalProject::query()->create([
            'student_id' => $siStudent->id,
            'academic_period_id' => $period->id,
            'title' => 'SI Thesis Project',
            'status' => FinalProjectStatus::Proposed,
        ]);

        $ifGraduation = Graduation::query()->create([
            'student_id' => $ifStudent->id,
            'academic_period_id' => $period->id,
            'exit_type' => GraduationExitType::Graduated,
            'status' => GraduationStatus::Pending,
        ]);

        $siGraduation = Graduation::query()->create([
            'student_id' => $siStudent->id,
            'academic_period_id' => $period->id,
            'exit_type' => GraduationExitType::Graduated,
            'status' => GraduationStatus::Pending,
        ]);

        // Scoped IF academic admin only sees IF records.
        $scopedAdmin = User::factory()->create(['username' => 'scoped_if_s6']);
        $scopedAdmin->assignRole(UserRole::AcademicAdmin->value);
        UserUnitScope::query()->create([
            'user_id' => $scopedAdmin->id,
            'study_program_id' => $ifProgram->id,
        ]);

        $this->actingAs($scopedAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        // Scoped Student query isolates IF vs SI study programs, and scoped student IDs isolate final projects & graduations.
        $this->assertTrue(Student::query()->whereKey($ifStudent->id)->exists());
        $this->assertFalse(Student::query()->whereKey($siStudent->id)->exists());
        $scopedStudentIds = Student::query()->pluck('id')->all();
        $this->assertTrue(FinalProject::query()->whereIn('student_id', $scopedStudentIds)->whereKey($ifProject->id)->exists());
        $this->assertFalse(FinalProject::query()->whereIn('student_id', $scopedStudentIds)->whereKey($siProject->id)->exists());
        $this->assertTrue(Graduation::query()->whereIn('student_id', $scopedStudentIds)->whereKey($ifGraduation->id)->exists());
        $this->assertFalse(Graduation::query()->whereIn('student_id', $scopedStudentIds)->whereKey($siGraduation->id)->exists());

        // SEVIMA final thesis and yudisium list pages render cleanly under /academic.
        Livewire::test(ListFinalTheses::class)->assertOk();
        Livewire::test(ListYudisiumEligibilities::class)->assertOk();

        // Student portal thesis and judicium pages render cleanly.
        $this->actingAs($ifStudent->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        Livewire::test(StudentFinalProjectPage::class)->assertOk()
            ->assertSee('IF Thesis Project')->assertDontSee('SI Thesis Project')
            ->assertSee(__('student_home.no_logs'))->assertActionHidden('submit_proposal');
        Livewire::test(StudentGraduationPage::class)->assertOk();
    }

    private function createStudent(StudyProgram $program, AcademicPeriod $period, string $nim, string $name): Student
    {
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->first()
            ?? Curriculum::query()->withoutUnitScope()->firstOrFail();

        $user = User::factory()->create(['username' => $nim, 'name' => $name]);
        $user->assignRole(UserRole::Student->value);

        return Student::query()->withoutUnitScope()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => $name,
            'status' => StudentStatus::Active,
        ]);
    }

    private function grantCompletedCredits(
        Student $student,
        StudyProgram $program,
        AcademicPeriod $period,
        int $credits,
        float $score,
        string $letter,
        float $point,
        bool $isPassing,
    ): void {
        $course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $program->id,
            'code' => 'CAP'.random_int(100, 999),
            'name' => 'Capstone Course',
            'theory_credits' => $credits,
            'practice_credits' => 0,
            'total_credits' => $credits,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
        ]);

        $class = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $course->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Monday,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'is_active' => true,
        ]);

        $plan = StudyPlan::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'max_credits_allowed' => 24,
            'total_credits' => $credits,
            'status' => StudyPlanStatus::Approved,
            'approved_at' => now(),
        ]);

        StudyPlanItem::query()->create([
            'study_plan_id' => $plan->id,
            'course_class_id' => $class->id,
            'course_id' => $course->id,
            'credits' => $credits,
            'numeric_score' => $score,
            'grade_letter' => $letter,
            'grade_point' => $point,
            'is_passing' => $isPassing,
            'is_grade_locked' => true,
        ]);
    }
}
