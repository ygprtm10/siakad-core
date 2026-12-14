<?php

namespace Tests\Feature\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\ProgramRecommendationStatus;
use App\Enums\RequirementVerificationStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Spmb\Pages\CancelledNimPage;
use App\Filament\Spmb\Pages\GenerateStudentPage;
use App\Filament\Spmb\Pages\ProgramRecommendationPage;
use App\Filament\Spmb\Pages\ReregistrationPage;
use App\Mail\GraduationDecisionMail;
use App\Models\Academic\Student;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\AdmissionCancelledNim;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests covering all 4 SPMB Kelulusan operational submenus:
 * 1. Rekomendasi Prodi (ProgramRecommendationPage — list_kelulusan)
 * 2. Registrasi Ulang (ReregistrationPage — set_registrasi)
 * 3. Generate Mahasiswa (GenerateStudentPage — set_mahasiswa)
 * 4. Pembatalan NIM (CancelledNimPage — ms_batalnim)
 */
class SpmbGraduationOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Graduation Operator',
            'email' => 'spmb.grad.op@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_all_four_kelulusan_submenus_render_in_spmb_with_null_topbar_icons(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // All 4 Kelulusan submenus belong to Kelulusan group and omit topbar icons for single-row navigation.
        $this->assertSame('Kelulusan', ProgramRecommendationPage::getNavigationGroup());
        $this->assertSame('Kelulusan', ReregistrationPage::getNavigationGroup());
        $this->assertSame('Kelulusan', GenerateStudentPage::getNavigationGroup());
        $this->assertSame('Kelulusan', CancelledNimPage::getNavigationGroup());

        $this->assertNull(ProgramRecommendationPage::getNavigationIcon());
        $this->assertNull(ReregistrationPage::getNavigationIcon());
        $this->assertNull(GenerateStudentPage::getNavigationIcon());
        $this->assertNull(CancelledNimPage::getNavigationIcon());

        // Verify Kelulusan dropdown lists all 4 SEVIMA submenus in exact order.
        $navigationGroups = collect(Filament::getNavigation());
        $graduationGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Kelulusan',
        );
        $this->assertNotNull($graduationGroup);

        $itemLabels = collect($graduationGroup->getItems())
            ->map(static fn ($item): string => (string) $item->getLabel())
            ->values()
            ->all();

        $this->assertSame([
            'Rekomendasi Prodi',
            'Registrasi Ulang',
            'Generate Mahasiswa',
            'Pembatalan NIM',
        ], $itemLabels);

        // Verify all 4 HTTP endpoints return 200 with seeded data visible.
        $this->get(ProgramRecommendationPage::getUrl())
            ->assertOk()
            ->assertSee('Rekomendasi Prodi')
            ->assertSee('PMB-2026-SEL-0001')
            ->assertSee('Aulia Rahma');

        $this->get(ReregistrationPage::getUrl())
            ->assertOk()
            ->assertSee('Registrasi Ulang')
            ->assertSee('Sahkan Daftar Ulang');

        $this->get(GenerateStudentPage::getUrl())
            ->assertOk()
            ->assertSee('Generate Mahasiswa')
            ->assertSee('Batal NIM')
            ->assertSee('Batal Mahasiswa');

        $this->get(CancelledNimPage::getUrl())
            ->assertOk()
            ->assertSee('Pembatalan NIM');
    }

    public function test_program_recommendation_quota_generate_cancel_auto_validate_and_graduation_email(): void
    {
        Mail::fake();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $aulia->forceFill([
            'accepted_program_id' => null,
            'status' => ApplicantStatus::Verified,
            'selection_score' => 87.25,
        ])->save();

        // Reset Aulia's choices to unvalidated pending so we can test full recommendation lifecycle.
        AdmissionApplicantChoice::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->update([
                'recommendation_status' => ProgramRecommendationStatus::Pending->value,
                'is_reserve' => false,
                'is_validated' => false,
                'is_email_sent' => false,
            ]);

        $pil1 = AdmissionApplicantChoice::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('choice_number', 1)
            ->firstOrFail();

        $pil2 = AdmissionApplicantChoice::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('choice_number', 2)
            ->firstOrFail();

        // 1. Open Kuota modal cleanly and verify its rendered modal content & service summary.
        $livewire = Livewire::test(ProgramRecommendationPage::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$pil1, $pil2])
            ->assertActionExists('quota')
            ->assertActionExists('setAccepted')
            ->assertActionExists('setRejected')
            ->assertActionExists('generateRecommendation')
            ->assertActionExists('cancelRecommendation')
            ->assertActionExists('validateRecommendation')
            ->assertActionExists('autoRecommendation')
            ->assertActionExists('sendGraduationEmails');

        $livewire->mountAction('quota')
            ->assertActionMounted('quota');

        $mountedQuotaAction = $livewire->instance()->getMountedAction();
        $this->assertNotNull($mountedQuotaAction);
        $this->assertSame('Ringkasan Kuota Program Studi', (string) $mountedQuotaAction->getModalHeading());
        $quotaHtml = (string) $mountedQuotaAction->getModalContent()?->render();
        $this->assertStringContainsString('Sisa Kuota', $quotaHtml);

        $livewire->unmountAction();

        // 2. Manual row edit modal (mark reserve on PIL 2).
        $livewire->callTableAction('editChoice', $pil2, data: [
            'final_score' => 87.25,
            'recommendation_status' => ProgramRecommendationStatus::Reserve->value,
            'is_reserve' => true,
            'is_validated' => false,
        ])->assertHasNoTableActionErrors();

        $pil2->refresh();
        $this->assertSame(ProgramRecommendationStatus::Reserve, $pil2->recommendation_status);
        $this->assertTrue($pil2->is_reserve);
        $this->assertFalse($pil2->is_validated);

        // 3. Generate Rekomendasi evaluates PIL 1 -> PIL 2 (PIL 1 accepted, PIL 2 rejected, both unvalidated).
        $livewire->callAction('generateRecommendation')->assertNotified();

        $pil1->refresh();
        $pil2->refresh();
        $this->assertSame(ProgramRecommendationStatus::Accepted, $pil1->recommendation_status);
        $this->assertFalse($pil1->is_validated);
        $this->assertSame(ProgramRecommendationStatus::Rejected, $pil2->recommendation_status);
        $this->assertFalse($pil2->is_validated);

        // 4. Batal Rekomendasi resets unvalidated recommendations back to pending.
        $livewire->callAction('cancelRecommendation')->assertNotified();

        $this->assertSame(ProgramRecommendationStatus::Pending, $pil1->fresh()->recommendation_status);
        $this->assertSame(ProgramRecommendationStatus::Pending, $pil2->fresh()->recommendation_status);

        // 5. Rekomendasi Otomatis runs Generate + Validasi in one confirmed step and syncs accepted_program_id.
        $livewire->callAction('autoRecommendation')->assertNotified();

        $pil1->refresh();
        $pil2->refresh();
        $aulia->refresh();

        $this->assertSame(ProgramRecommendationStatus::Accepted, $pil1->recommendation_status);
        $this->assertTrue($pil1->is_validated);
        $this->assertSame(ProgramRecommendationStatus::Rejected, $pil2->recommendation_status);
        $this->assertTrue($pil2->is_validated);
        $this->assertSame($pil1->ref_study_program_id, $aulia->accepted_program_id);
        $this->assertSame(ApplicantStatus::Passed, $aulia->status);

        // 6. Kirim Email Kelulusan dispatches GraduationDecisionMail using track accepted_info and marks is_email_sent = true.
        $livewire->callAction('sendGraduationEmails')->assertNotified();

        Mail::assertSent(GraduationDecisionMail::class, function (GraduationDecisionMail $mail) use ($aulia): bool {
            return $mail->hasTo($aulia->email)
                && $mail->isAccepted
                && $mail->registrationNumber === $aulia->registration_number;
        });

        $this->assertTrue($pil1->fresh()->is_email_sent);
        $this->assertTrue($pil2->fresh()->is_email_sent);
    }

    public function test_reregistration_page_verifies_dfu_requirement_and_confirms_reregistration(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $aulia->forceFill([
            'is_reregistered' => false,
            'reregistered_at' => null,
        ])->save();

        $dfuType = RefRequirementType::query()->where('code', 'DFU')->firstOrFail();

        $livewire = Livewire::test(ReregistrationPage::class)
            ->set('selectedApplicantId', $aulia->getKey())
            ->assertOk()
            ->assertSee('Aulia Rahma');

        $dfuRequirement = AdmissionApplicantRequirement::query()
            ->where('admission_applicant_id', $aulia->getKey())
            ->where('ref_requirement_type_id', $dfuType->getKey())
            ->firstOrFail();

        $livewire->assertCanSeeTableRecords([$dfuRequirement]);

        // Toggle DFU requirement to compliant (Sesuai = true).
        $livewire->callTableAction('toggleCompliant', $dfuRequirement)
            ->assertNotified();

        $this->assertSame(RequirementVerificationStatus::Accepted, $dfuRequirement->fresh()->verification_status);

        // Click Sahkan Daftar Ulang -> marks is_reregistered = true and stamps reregistered_at.
        $livewire->callAction('confirmReregistration')
            ->assertNotified();

        $aulia->refresh();
        $this->assertTrue($aulia->is_reregistered);
        $this->assertNotNull($aulia->reregistered_at);
    }

    public function test_full_generate_nim_generate_student_cancel_student_cancel_nim_and_deleted_cancelled_nim_lifecycle(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $aulia = Applicant::query()->where('registration_number', 'PMB-2026-SEL-0001')->firstOrFail();
        $mnProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'MN')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();

        // Configure predictable SEVIMA NIM prefix & digits on AdmissionTrackStudyProgram.
        AdmissionTrackStudyProgram::query()->updateOrCreate(
            [
                'admission_track_id' => $regularTrack->getKey(),
                'ref_study_program_id' => $mnProgram->getKey(),
            ],
            [
                'quota' => 60,
                'passing_grade' => 60.00,
                'nim_prefix' => 'T0126',
                'nim_sequence_digits' => 3,
                'nim_last_sequence' => 0,
            ],
        );

        // Prepare Aulia as passed and re-registered with no NIM yet.
        $aulia->forceFill([
            'admission_track_id' => $regularTrack->getKey(),
            'accepted_program_id' => $mnProgram->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => true,
            'reregistered_at' => now(),
            'nim' => null,
            'nim_generated_at' => null,
            'student_id' => null,
            'is_student_generated' => false,
            'student_generated_at' => null,
        ])->save();

        // 1. Generate NIM -> assigns T0126001.
        $genPage = Livewire::test(GenerateStudentPage::class)
            ->assertOk()
            ->filterTable('accepted_program_id', (string) $mnProgram->getKey())
            ->assertCanSeeTableRecords([$aulia]);

        $genPage->callTableAction('generateNimRow', $aulia)->assertNotified();

        $aulia->refresh();
        $this->assertSame('T0126001', $aulia->nim);
        $this->assertFalse($aulia->is_student_generated);
        $this->assertNull($aulia->student_id);

        // 2. Generate Mahasiswa -> creates Student & User with student role, sets is_student_generated = true.
        $genPage->callTableAction('generateStudentRow', $aulia)->assertNotified();

        $aulia->refresh();
        $this->assertTrue($aulia->is_student_generated);
        $this->assertNotNull($aulia->student_generated_at);
        $this->assertNotNull($aulia->student_id);
        $this->assertSame(ApplicantStatus::Enrolled, $aulia->status);

        $student = Student::query()->withoutUnitScope()->findOrFail($aulia->student_id);
        $this->assertSame('T0126001', $student->nim);
        $this->assertSame(StudentStatus::Active, $student->status);

        $studentUser = User::query()->where('username', 'T0126001')->firstOrFail();
        $this->assertTrue($studentUser->hasRole(UserRole::Student->value));

        // 3. Batal Mahasiswa -> reverts is_student_generated = false and removes clean Student + User.
        $genPage->callTableAction('cancelStudentRow', $aulia)->assertNotified();

        $aulia->refresh();
        $this->assertFalse($aulia->is_student_generated);
        $this->assertNull($aulia->student_generated_at);
        $this->assertNull($aulia->student_id);
        $this->assertSame('T0126001', $aulia->nim);
        $this->assertDatabaseMissing('academic_students', ['id' => $student->getKey()]);
        $this->assertDatabaseMissing('users', ['id' => $studentUser->getKey()]);

        // 4. Batal NIM -> clears nim on applicant and logs T0126001 into admission_cancelled_nims.
        $genPage->callTableAction('cancelNimRow', $aulia)->assertNotified();

        $aulia->refresh();
        $this->assertNull($aulia->nim);
        $this->assertDatabaseHas('admission_cancelled_nims', [
            'admission_track_id' => $regularTrack->getKey(),
            'ref_study_program_id' => $mnProgram->getKey(),
            'nim' => 'T0126001',
            'cancelled_by' => $this->admissionAdmin->getKey(),
        ]);

        // 5. Calling Generate NIM again while T0126001 is in admission_cancelled_nims REUSES T0126001!
        $genPage->callTableAction('generateNimRow', $aulia)->assertNotified();

        $aulia->refresh();
        $this->assertSame('T0126001', $aulia->nim);
        $this->assertDatabaseMissing('admission_cancelled_nims', ['nim' => 'T0126001']);

        // 6. Cancel NIM again -> logs T0126001 into admission_cancelled_nims, then DELETE it in Pembatalan NIM.
        $genPage->callTableAction('cancelNimRow', $aulia)->assertNotified();

        $cancelledRecord = AdmissionCancelledNim::query()->where('nim', 'T0126001')->firstOrFail();

        Livewire::test(CancelledNimPage::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$cancelledRecord])
            ->callTableAction(DeleteAction::class, $cancelledRecord)
            ->assertNotified();

        $this->assertDatabaseMissing('admission_cancelled_nims', ['nim' => 'T0126001']);

        // 7. Next Generate NIM permanently skips deleted T0126001 and increments forward to T0126002!
        $genPage->callTableAction('generateNimRow', $aulia->fresh())->assertNotified();

        $this->assertSame('T0126002', $aulia->fresh()->nim);
    }

    public function test_uat_demo_seeder_seeds_graduation_choices_idempotently(): void
    {
        $this->seed(UatDemoSeeder::class);

        $choiceCount = AdmissionApplicantChoice::query()->count();
        $this->assertGreaterThan(0, $choiceCount);

        $this->seed(UatDemoSeeder::class);

        $this->assertSame($choiceCount, AdmissionApplicantChoice::query()->count());
    }
}
