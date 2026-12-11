<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Exceptions\AdmissionException;
use App\Filament\Admission\Pages\AdmissionDocumentsPage;
use App\Filament\Admission\Pages\AdmissionPaymentsPage;
use App\Filament\Admission\Pages\ApplicationFormPage;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Reference\Region;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\AdmissionPaymentService;
use App\Services\Admission\ApplicantWorkflowService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicantWorkflowAndRegionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_cascading_region_assignment_stores_feeder_region_id_and_rejects_invalid_levels(): void
    {
        $workflow = app(ApplicantWorkflowService::class);
        $wave = AdmissionWave::query()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $applicantUser = User::factory()->create();
        $applicantUser->assignRole(UserRole::Applicant->value);

        $applicant = $workflow->createApplicantDraft($applicantUser, $wave, $track, [
            'full_name' => 'Budi Santoso',
        ]);

        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->id)->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->where('parent_id', $regency->id)->firstOrFail();

        $updated = $workflow->assignRegion($applicant, $district->id);

        $this->assertSame($province->id, $updated->province_region_id);
        $this->assertSame($regency->id, $updated->regency_region_id);
        $this->assertSame($district->id, $updated->district_region_id);
        $this->assertSame($district->feeder_region_id, $updated->feeder_region_id);

        $this->expectException(AdmissionException::class);
        $workflow->assignRegion($updated, $regency->id);
    }

    public function test_applicant_state_machine_enforces_valid_transitions_and_reregistration_conditions(): void
    {
        $workflow = app(ApplicantWorkflowService::class);
        $paymentService = app(AdmissionPaymentService::class);

        $wave = AdmissionWave::query()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->firstOrFail();
        $religion = Religion::query()->firstOrFail();

        $admin = User::factory()->create();
        $admin->assignRole(UserRole::AdmissionAdmin->value);

        $applicantUser = User::factory()->create();
        $applicantUser->assignRole(UserRole::Applicant->value);

        $applicant = $workflow->createApplicantDraft($applicantUser, $wave, $track, [
            'full_name' => 'Siti Aminah',
            'national_id_number' => '3171015505040001',
            'gender' => Gender::Female,
            'birth_place' => 'Jakarta',
            'birth_date' => '2004-05-15',
            'religion_id' => $religion->id,
            'mother_name' => 'Ratna Dewi',
            'phone' => '081234567890',
            'email' => $applicantUser->email,
            'district_region_id' => $district->id,
            'village' => 'Gambir',
            'rt' => '001',
            'rw' => '002',
            'street_address' => 'Jl. Merdeka No. 1',
            'first_choice_program_id' => $program->id,
        ]);

        $this->assertSame(ApplicantStatus::Draft, $applicant->status);
        $this->assertSame($district->feeder_region_id, $applicant->feeder_region_id);

        // Cannot submit before uploading required registration documents.
        try {
            $workflow->submitApplication($applicant);
            $this->fail('Expected AdmissionException when registration documents are missing.');
        } catch (AdmissionException) {
            $this->assertSame(ApplicantStatus::Draft, $applicant->fresh()->status);
        }

        // Cannot skip directly from draft to verified.
        try {
            $workflow->verifyApplication($applicant, $admin);
            $this->fail('Expected AdmissionException for invalid draft -> verified transition.');
        } catch (AdmissionException) {
            $this->assertSame(ApplicantStatus::Draft, $applicant->fresh()->status);
        }

        // Upload required registration documents and submit (draft -> submitted).
        $regDocTypes = DocumentType::query()->forStage(AdmissionDocumentStage::Registration)->where('is_required', true)->get();
        $uploadedRegDocs = [];
        foreach ($regDocTypes as $docType) {
            $uploadedRegDocs[] = ApplicantDocument::query()->create([
                'applicant_id' => $applicant->id,
                'document_type_id' => $docType->id,
                'file_path' => 'admission-documents/'.$docType->code.'.pdf',
                'original_file_name' => $docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);
        }

        $applicant = $workflow->submitApplication($applicant);
        $this->assertSame(ApplicantStatus::Submitted, $applicant->status);
        $this->assertNotNull($applicant->submitted_at);

        // Admin cannot verify applicant while registration documents are still pending.
        try {
            $workflow->verifyApplication($applicant, $admin);
            $this->fail('Expected AdmissionException while registration documents remain unverified.');
        } catch (AdmissionException) {
            $this->assertSame(ApplicantStatus::Submitted, $applicant->fresh()->status);
        }

        foreach ($uploadedRegDocs as $doc) {
            $workflow->verifyDocument($doc, $admin, DocumentVerificationStatus::Verified);
        }

        // submitted -> verified
        $applicant = $workflow->verifyApplication($applicant, $admin);
        $this->assertSame(ApplicantStatus::Verified, $applicant->status);
        $this->assertSame($admin->id, $applicant->verified_by);

        // verified -> passed (automatically creates unpaid reregistration invoice)
        $applicant = $workflow->decideSelection($applicant, true, $program->id, 88.50, 'Passed interview');
        $this->assertSame(ApplicantStatus::Passed, $applicant->status);
        $this->assertSame($program->id, $applicant->accepted_program_id);
        $this->assertFalse($applicant->is_reregistered);

        $reregInvoice = $applicant->invoices()->where('blocking_stage', FeeBlockingStage::Reregistration->value)->first();
        $this->assertNotNull($reregInvoice);
        $this->assertSame(InvoiceStatus::Unpaid, $reregInvoice->status);

        // Verify all required re-registration documents ONLY (payment still unpaid -> is_reregistered stays false).
        $reregDocTypes = DocumentType::query()->forStage(AdmissionDocumentStage::Reregistration)->where('is_required', true)->get();
        foreach ($reregDocTypes as $docType) {
            $doc = ApplicantDocument::query()->create([
                'applicant_id' => $applicant->id,
                'document_type_id' => $docType->id,
                'file_path' => 'admission-documents/'.$docType->code.'.pdf',
                'original_file_name' => $docType->code.'.pdf',
                'verification_status' => DocumentVerificationStatus::Pending,
            ]);

            $workflow->verifyDocument($doc, $admin, DocumentVerificationStatus::Verified);
        }

        $this->assertFalse($applicant->fresh()->is_reregistered);

        // Settle re-registration fee via manual transfer verification -> is_reregistered becomes true!
        $payment = $paymentService->submitManualPaymentProof($reregInvoice, 'payment-proofs/rereg.png', 'Transferred via BCA');
        $paymentService->verifyManualPayment($payment, $admin, true, 'Confirmed');

        $applicant->refresh();
        $this->assertTrue($applicant->is_reregistered);
        $this->assertNotNull($applicant->reregistered_at);
    }

    public function test_applicant_portal_pages_and_cascading_region_form_render_cleanly(): void
    {
        $applicantUser = User::factory()->create();
        $applicantUser->assignRole(UserRole::Applicant->value);

        $this->actingAs($applicantUser);
        Filament::setCurrentPanel(Filament::getPanel('admission'));

        $this->get('/admission')->assertOk();
        $this->get('/admission/register')->assertRedirect();

        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->id)->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->where('parent_id', $regency->id)->firstOrFail();
        $wave = AdmissionWave::query()->active()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $religion = Religion::query()->firstOrFail();

        Livewire::test(ApplicationFormPage::class)
            ->fillForm([
                'admission_wave_id' => $wave->id,
                'admission_track_id' => $track->id,
                'first_choice_program_id' => $program->id,
                'full_name' => 'Rina Kartika',
                'national_id_number' => '3273014101050002',
                'gender' => Gender::Female->value,
                'birth_place' => 'Bandung',
                'birth_date' => '2005-01-01',
                'religion_id' => $religion->id,
                'mother_name' => 'Yanti Suryani',
                'phone' => '081300001111',
                'email' => $applicantUser->email,
                'province_region_id' => $province->id,
                'regency_region_id' => $regency->id,
                'district_region_id' => $district->id,
                'village' => 'Sukasari',
                'rt' => '003',
                'rw' => '005',
                'street_address' => 'Jl. Setiabudhi No. 10',
            ])
            ->call('saveDraft')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('admission_applicants', [
            'user_id' => $applicantUser->id,
            'full_name' => 'Rina Kartika',
            'province_region_id' => $province->id,
            'regency_region_id' => $regency->id,
            'district_region_id' => $district->id,
            'feeder_region_id' => $district->feeder_region_id,
            'status' => ApplicantStatus::Draft->value,
        ]);

        Livewire::test(AdmissionDocumentsPage::class)->assertOk();
        Livewire::test(AdmissionPaymentsPage::class)->assertOk();
    }
}
