<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Exceptions\AdmissionException;
use App\Models\Academic\Student;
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
use App\Services\Admission\GenerateStudentNumberService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateStudentNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_generate_nim_rejects_when_documents_payment_or_wave_prefix_are_incomplete(): void
    {
        $nimService = app(GenerateStudentNumberService::class);
        $workflow = app(ApplicantWorkflowService::class);
        $paymentService = app(AdmissionPaymentService::class);

        $admin = User::factory()->create();
        $admin->assignRole(UserRole::AdmissionAdmin->value);

        $applicant = $this->createPassedRegularApplicant($admin);

        // 1. Rejected when re-registration documents are missing/unverified.
        try {
            $nimService->generate($applicant);
            $this->fail('Expected AdmissionException when re-registration documents are incomplete.');
        } catch (AdmissionException $exception) {
            $this->assertStringContainsString(__('admission.errors.reregistration_documents_incomplete'), $exception->getMessage());
        }

        // Upload & verify all re-registration documents, but keep re-registration invoice unpaid.
        foreach (DocumentType::query()->forStage(AdmissionDocumentStage::Reregistration)->where('is_required', true)->get() as $docType) {
            $doc = ApplicantDocument::query()->create([
                'applicant_id' => $applicant->id,
                'document_type_id' => $docType->id,
                'file_path' => 'admission-documents/'.$docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);
            $workflow->verifyDocument($doc, $admin, DocumentVerificationStatus::Verified);
        }

        // 2. Rejected when re-registration payment is still unpaid.
        try {
            $nimService->generate($applicant);
            $this->fail('Expected AdmissionException when re-registration payment is unpaid.');
        } catch (AdmissionException $exception) {
            $this->assertStringContainsString(__('admission.errors.reregistration_payment_incomplete'), $exception->getMessage());
        }

        // Settle re-registration fee via waiver.
        $reregInvoice = $applicant->invoices()->where('blocking_stage', FeeBlockingStage::Reregistration->value)->firstOrFail();
        $paymentService->waiveInvoice($reregInvoice, $admin, 'Approved waiver');

        $initialStudentCount = Student::query()->withoutUnitScope()->count();

        // 3. Rejected when wave NIM prefix is not configured.
        $wave = $applicant->wave;
        $wave->update(['nim_prefix' => null]);

        try {
            $nimService->generate($applicant->fresh());
            $this->fail('Expected AdmissionException when wave nim_prefix is missing.');
        } catch (AdmissionException $exception) {
            $this->assertStringContainsString(__('admission.errors.wave_nim_prefix_missing'), $exception->getMessage());
        }

        $this->assertNull($applicant->fresh()->nim);
        $this->assertSame($initialStudentCount, Student::query()->withoutUnitScope()->count());
    }

    public function test_generate_nim_produces_sequential_unique_nims_and_remains_draft_in_admission(): void
    {
        $initialStudentCount = Student::query()->withoutUnitScope()->count();
        $nimService = app(GenerateStudentNumberService::class);
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::AdmissionAdmin->value);

        $firstApplicant = $this->createReadyForNimApplicant($admin, 'Ahmad Pertama');
        $secondApplicant = $this->createReadyForNimApplicant($admin, 'Budi Kedua');

        $firstUpdated = $nimService->generate($firstApplicant);
        $secondUpdated = $nimService->generate($secondApplicant);

        $this->assertSame('2026IF0001', $firstUpdated->nim);
        $this->assertSame('2026IF0002', $secondUpdated->nim);
        $this->assertNotSame($firstUpdated->nim, $secondUpdated->nim);

        // Stage A MUST remain draft in Admission (status stays Passed, student_id null, no new academic_students row).
        $this->assertSame(ApplicantStatus::Passed, $firstUpdated->status);
        $this->assertNull($firstUpdated->student_id);
        $this->assertSame($initialStudentCount, Student::query()->withoutUnitScope()->count());

        // Draft NIM can be cancelled before Stage B enrollment.
        $cancelled = $nimService->cancelGeneratedNim($secondUpdated);
        $this->assertNull($cancelled->nim);
        $this->assertNull($cancelled->nim_generated_at);
    }

    private function createPassedRegularApplicant(User $admin, string $name = 'Test Applicant'): Applicant
    {
        $workflow = app(ApplicantWorkflowService::class);
        $wave = AdmissionWave::query()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->firstOrFail();

        $applicantUser = User::factory()->create();
        $applicantUser->assignRole(UserRole::Applicant->value);

        $applicant = $workflow->createApplicantDraft($applicantUser, $wave, $track, [
            'full_name' => $name,
            'national_id_number' => '3171010101040009',
            'birth_date' => '2004-06-20',
            'mother_name' => 'Mother Name',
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

        return $workflow->decideSelection($applicant, true, $program->id, 85.0);
    }

    private function createReadyForNimApplicant(User $admin, string $name): Applicant
    {
        $workflow = app(ApplicantWorkflowService::class);
        $paymentService = app(AdmissionPaymentService::class);
        $applicant = $this->createPassedRegularApplicant($admin, $name);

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
        $paymentService->waiveInvoice($reregInvoice, $admin, 'Ready for NIM');

        return $applicant->refresh();
    }
}
