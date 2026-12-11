<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\RegionLevel;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\AdmissionException;
use App\Filament\Resources\Admission\Applicants\Pages\ListApplicants;
use App\Models\Academic\Student;
use App\Models\Academic\StudyProgramSetting;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Finance\Invoice;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\AdmissionPaymentService;
use App\Services\Admission\ApplicantWorkflowService;
use App\Services\Admission\GenerateStudentNumberService;
use App\Services\Admission\StudentEnrollmentService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class StudentEnrollmentAndCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_generate_student_rejects_when_default_curriculum_is_missing_or_username_exists(): void
    {
        $enrollmentService = app(StudentEnrollmentService::class);
        $applicant = $this->createApplicantWithDraftNim('Dewi Anggraini');

        // 1. Remove default study program curriculum setting -> Stage B MUST reject.
        StudyProgramSetting::query()
            ->withoutUnitScope()
            ->where('study_program_id', $applicant->accepted_program_id)
            ->where('academic_period_id', $applicant->wave->academic_period_id)
            ->delete();

        try {
            $enrollmentService->enroll($applicant);
            $this->fail('Expected AdmissionException when default study program curriculum is missing.');
        } catch (AdmissionException $exception) {
            $this->assertStringContainsString(__('admission.errors.default_curriculum_missing'), $exception->getMessage());
        }

        $this->assertSame(ApplicantStatus::Passed, $applicant->fresh()->status);
        $this->assertSame(0, Student::query()->withoutUnitScope()->count());

        // Restore default study program curriculum setting via seeder.
        $this->seed(DatabaseSeeder::class);

        // 2. Create a conflicting user with username == applicant->nim -> Stage B MUST reject.
        User::factory()->create([
            'username' => $applicant->nim,
        ]);

        try {
            $enrollmentService->enroll($applicant->fresh());
            $this->fail('Expected AdmissionException when username/NIM already exists in users.');
        } catch (AdmissionException $exception) {
            $this->assertStringContainsString(
                __('admission.errors.duplicate_username', ['nim' => $applicant->nim]),
                $exception->getMessage(),
            );
        }

        $this->assertSame(ApplicantStatus::Passed, $applicant->fresh()->status);
        $this->assertSame(0, Student::query()->withoutUnitScope()->count());
    }

    public function test_generate_student_succeeds_and_cancel_enrollment_reverts_cleanly(): void
    {
        $enrollmentService = app(StudentEnrollmentService::class);
        $applicant = $this->createApplicantWithDraftNim('Fajar Nugroho', '2004-08-17');

        $expectedSetting = StudyProgramSetting::query()
            ->withoutUnitScope()
            ->where('study_program_id', $applicant->accepted_program_id)
            ->where('academic_period_id', $applicant->wave->academic_period_id)
            ->firstOrFail();

        $student = $enrollmentService->enroll($applicant);

        $this->assertSame($applicant->nim, $student->nim);
        $this->assertSame($expectedSetting->default_new_student_curriculum_id, $student->curriculum_id);
        $this->assertSame($applicant->accepted_program_id, $student->study_program_id);
        $this->assertSame($applicant->feeder_region_id, $student->feeder_region_id);
        $this->assertSame(StudentStatus::Active, $student->status);

        // Student user account created with username = nim, role student, initial password YYYYMMDD.
        $studentUser = User::query()->where('username', $applicant->nim)->firstOrFail();
        $this->assertTrue($studentUser->hasRole(UserRole::Student->value));
        $this->assertTrue(Hash::check('20040817', $studentUser->password));
        $this->assertTrue($studentUser->canAccessPanel(Filament::getPanel('student')));

        // Existing admission invoices are linked to the new student_id.
        $applicantInvoices = Invoice::query()->where('applicant_id', $applicant->id)->get();
        $this->assertGreaterThanOrEqual(2, $applicantInvoices->count());
        $this->assertTrue($applicantInvoices->every(static fn (Invoice $invoice): bool => $invoice->student_id === $student->id));

        // Applicant transitioned to Enrolled.
        $applicant->refresh();
        $this->assertSame(ApplicantStatus::Enrolled, $applicant->status);
        $this->assertSame($student->id, $applicant->student_id);

        // Cancel Enrollment succeeds when clean (no feeder_id, zero academic records).
        $reverted = $enrollmentService->cancelEnrollment($applicant);

        $this->assertSame(ApplicantStatus::Passed, $reverted->status);
        $this->assertNull($reverted->student_id);
        $this->assertNull($reverted->enrolled_at);
        $this->assertSame($student->nim, $reverted->nim);

        $this->assertDatabaseMissing('academic_students', ['id' => $student->id]);
        $this->assertDatabaseMissing('users', ['id' => $studentUser->id]);
        // Applicant portal user remains intact.
        $this->assertDatabaseHas('users', ['id' => $applicant->user_id]);
        // Invoices have student_id cleanly unlinked.
        $this->assertSame(
            0,
            Invoice::query()->where('applicant_id', $applicant->id)->whereNotNull('student_id')->count(),
        );
    }

    public function test_cancel_enrollment_is_blocked_when_feeder_id_or_academic_records_exist(): void
    {
        $enrollmentService = app(StudentEnrollmentService::class);

        // Case 1: Blocked when feeder_id is non-null.
        $syncedApplicant = $this->createApplicantWithDraftNim('Synced Student');
        $syncedStudent = $enrollmentService->enroll($syncedApplicant);
        $syncedStudent->update(['feeder_id' => '11111111-2222-3333-4444-555555555555']);

        try {
            $enrollmentService->cancelEnrollment($syncedApplicant->fresh());
            $this->fail('Expected AdmissionException when student has feeder_id.');
        } catch (AdmissionException $exception) {
            $this->assertStringContainsString(__('admission.errors.cancel_enrollment_feeder_synced'), $exception->getMessage());
        }

        $this->assertDatabaseHas('academic_students', ['id' => $syncedStudent->id]);

        // Case 2: Blocked when academic transactions (KRS / academic_study_plans) exist.
        $krsApplicant = $this->createApplicantWithDraftNim('Active KRS Student');
        $krsStudent = $enrollmentService->enroll($krsApplicant);

        Schema::create('academic_study_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->timestamps();
        });

        try {
            DB::table('academic_study_plans')->insert([
                'student_id' => $krsStudent->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            try {
                $enrollmentService->cancelEnrollment($krsApplicant->fresh());
                $this->fail('Expected AdmissionException when student has academic KRS transactions.');
            } catch (AdmissionException $exception) {
                $this->assertStringContainsString(__('admission.errors.cancel_enrollment_has_academic_records'), $exception->getMessage());
            }

            $this->assertDatabaseHas('academic_students', ['id' => $krsStudent->id]);
        } finally {
            Schema::dropIfExists('academic_study_plans');
        }
    }

    public function test_admin_filament_table_actions_execute_two_stage_enrollment_and_cancel(): void
    {
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $applicant = $this->createReadyApplicantWithoutNim('Filament Action Applicant');

        // Stage A via Filament Table Action: Generate NIM
        Livewire::test(ListApplicants::class)
            ->callTableAction('generate_nim', $applicant)
            ->assertNotified();

        $applicant->refresh();
        $this->assertNotNull($applicant->nim);
        $this->assertSame(ApplicantStatus::Passed, $applicant->status);
        $this->assertNull($applicant->student_id);

        // Stage B via Filament Table Action: Generate Student
        Livewire::test(ListApplicants::class)
            ->callTableAction('generate_student', $applicant)
            ->assertNotified();

        $applicant->refresh();
        $this->assertSame(ApplicantStatus::Enrolled, $applicant->status);
        $this->assertNotNull($applicant->student_id);

        // Cancel Enrollment via Filament Table Action
        Livewire::test(ListApplicants::class)
            ->callTableAction('cancel_enrollment', $applicant)
            ->assertNotified();

        $applicant->refresh();
        $this->assertSame(ApplicantStatus::Passed, $applicant->status);
        $this->assertNull($applicant->student_id);
    }

    private function createReadyApplicantWithoutNim(string $name, string $birthDate = '2004-03-10'): Applicant
    {
        $workflow = app(ApplicantWorkflowService::class);
        $paymentService = app(AdmissionPaymentService::class);

        $admin = User::query()->where('username', 'superadmin')->firstOrFail();
        $wave = AdmissionWave::query()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->firstOrFail();

        $user = User::factory()->create();
        $user->assignRole(UserRole::Applicant->value);

        $applicant = $workflow->createApplicantDraft($user, $wave, $track, [
            'full_name' => $name,
            'national_id_number' => '3171010101040005',
            'birth_date' => $birthDate,
            'mother_name' => 'Mother '.$name,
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
        $applicant = $workflow->decideSelection($applicant, true, $program->id, 91.0);

        foreach (DocumentType::query()->forStage(AdmissionDocumentStage::Reregistration)->where('is_required', true)->get() as $docType) {
            $doc = ApplicantDocument::query()->create([
                'applicant_id' => $applicant->id,
                'document_type_id' => $docType->id,
                'file_path' => 'admission-documents/'.$docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);
            $workflow->verifyDocument($doc, $admin, DocumentVerificationStatus::Verified);
        }

        $reregInvoice = $applicant->invoices()->where('blocking_stage', FeeBlockingStage::Reregistration->value)->firstOrFail();
        $paymentService->waiveInvoice($reregInvoice, $admin, 'Settled for enrollment test');

        return $applicant->refresh();
    }

    private function createApplicantWithDraftNim(string $name, string $birthDate = '2004-03-10'): Applicant
    {
        $applicant = $this->createReadyApplicantWithoutNim($name, $birthDate);

        return app(GenerateStudentNumberService::class)->generate($applicant);
    }
}
