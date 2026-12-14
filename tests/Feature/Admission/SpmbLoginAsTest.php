<?php

namespace Tests\Feature\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\ProgramRecommendationStatus;
use App\Enums\UserRole;
use App\Filament\Spmb\Pages\LoginAsPage;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\ApplicantImpersonationService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SEVIMA Login As (set_loginas) on /spmb
 * and safe exit impersonation banner on /spmbfront.
 */
class SpmbLoginAsTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Login As Operator',
            'email' => 'spmb.loginas@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_set_loginas_page_renders_with_single_top_level_navigation_and_empty_preview_state(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');

        $panel = Filament::getPanel('spmb');
        Filament::setCurrentPanel($panel);

        $this->assertSame('Login As', LoginAsPage::getNavigationLabel());
        $this->assertNull(LoginAsPage::getNavigationGroup());
        $this->assertNull(LoginAsPage::getNavigationIcon());
        $this->assertSame('set-loginas', LoginAsPage::getSlug());

        $loginAsItems = collect(Filament::getNavigation())
            ->flatMap(static fn ($group) => $group->getItems())
            ->filter(static fn ($item): bool => (string) $item->getLabel() === 'Login As');

        $this->assertCount(1, $loginAsItems);

        $this->get('/spmb/set-loginas')
            ->assertOk()
            ->assertSee('Nama / ID Pendaftar')
            ->assertSee('Masukkan Kode / Nama Pendaftar')
            ->assertSee('Cari')
            ->assertSee('Reset')
            ->assertSee('ID Pendaftar')
            ->assertSee('Nama')
            ->assertSee('Prodi Pilihan')
            ->assertSee('Informasi')
            ->assertSee('- - -')
            ->assertDontSee('Login Sebagai Pendaftar');
    }

    public function test_searching_and_selecting_applicant_populates_preview_card_and_reset_clears_it(): void
    {
        $wave = AdmissionWave::query()->with('academicPeriod')->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()
            ->with(['refAdmissionTrack', 'refAdmissionWave', 'refLearningSystem'])
            ->where('code', 'REGULAR')
            ->firstOrFail();
        $programs = StudyProgram::query()->withoutUnitScope()->orderBy('id')->take(3)->get();
        $this->assertGreaterThanOrEqual(2, $programs->count());

        $programOne = $programs[0];
        $programTwo = $programs[1];
        $programThree = $programs[2] ?? $programs[0];

        $applicantWithChoices = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'PMB-LOGINAS-001',
            'full_name' => 'Alya Nirmala',
            'email' => 'alya.nirmala@example.test',
            'phone' => '081299001122',
            'first_choice_program_id' => $programOne->getKey(),
            'second_choice_program_id' => $programTwo->getKey(),
            'status' => ApplicantStatus::Submitted,
        ]);

        AdmissionApplicantChoice::query()->create([
            'admission_applicant_id' => $applicantWithChoices->getKey(),
            'choice_number' => 1,
            'ref_study_program_id' => $programOne->getKey(),
            'recommendation_status' => ProgramRecommendationStatus::Pending,
        ]);
        AdmissionApplicantChoice::query()->create([
            'admission_applicant_id' => $applicantWithChoices->getKey(),
            'choice_number' => 2,
            'ref_study_program_id' => $programTwo->getKey(),
            'recommendation_status' => ProgramRecommendationStatus::Pending,
        ]);
        AdmissionApplicantChoice::query()->create([
            'admission_applicant_id' => $applicantWithChoices->getKey(),
            'choice_number' => 3,
            'ref_study_program_id' => $programThree->getKey(),
            'recommendation_status' => ProgramRecommendationStatus::Pending,
        ]);

        $fallbackApplicant = Applicant::query()->create([
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'PMB-LOGINAS-002',
            'full_name' => 'Bagas Mahendra',
            'email' => 'bagas.mahendra@example.test',
            'first_choice_program_id' => $programOne->getKey(),
            'second_choice_program_id' => $programTwo->getKey(),
            'status' => ApplicantStatus::Draft,
        ]);

        $service = app(ApplicantImpersonationService::class);

        // Search works across registration_number, full_name, and email with exact SEVIMA label format.
        $this->assertSame(
            [$applicantWithChoices->getKey() => 'PMB-LOGINAS-001 - Alya Nirmala'],
            $service->searchApplicants('PMB-LOGINAS-001'),
        );
        $this->assertSame(
            [$applicantWithChoices->getKey() => 'PMB-LOGINAS-001 - Alya Nirmala'],
            $service->searchApplicants('Alya Nirmala'),
        );
        $this->assertSame(
            [$applicantWithChoices->getKey() => 'PMB-LOGINAS-001 - Alya Nirmala'],
            $service->searchApplicants('alya.nirmala@example.test'),
        );

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $expectedPeriod = $wave->academicPeriod?->name ?? '-';
        $expectedTrack = $track->refAdmissionTrack?->name ?? $track->name;
        $expectedWave = $track->refAdmissionWave?->name ?? $wave->name;
        $expectedSystem = $track->refLearningSystem?->name ?? (string) $track->learning_system;
        $expectedInfo = sprintf('%s - %s - %s - %s', $expectedPeriod, $expectedTrack, $expectedWave, $expectedSystem);

        $livewire = Livewire::test(LoginAsPage::class)
            ->assertOk()
            ->assertSee('- - -')
            ->fillForm(['applicantId' => $applicantWithChoices->getKey()])
            ->call('searchApplicant')
            ->assertSet('selectedApplicantId', $applicantWithChoices->getKey())
            ->assertSee('PMB-LOGINAS-001')
            ->assertSee('Alya Nirmala')
            ->assertSee('Pilihan 1:')
            ->assertSee($programOne->name)
            ->assertSee('Pilihan 2:')
            ->assertSee($programTwo->name)
            ->assertSee('Pilihan 3:')
            ->assertSee($programThree->name)
            ->assertSee($expectedInfo)
            ->assertSee('Login Sebagai Pendaftar');

        // Fallback program columns also populate Pilihan 1 & Pilihan 2 when AdmissionApplicantChoice is empty.
        $livewire
            ->fillForm(['applicantId' => $fallbackApplicant->getKey()])
            ->call('searchApplicant')
            ->assertSee('PMB-LOGINAS-002')
            ->assertSee('Bagas Mahendra')
            ->assertSee('Pilihan 1:')
            ->assertSee('Pilihan 2:');

        // Reset restores empty preview state and default "- - -" information string.
        $livewire
            ->call('resetSelection')
            ->assertSet('selectedApplicantId', null)
            ->assertSee('- - -')
            ->assertDontSee('Login Sebagai Pendaftar');
    }

    public function test_login_as_applicant_authenticates_into_spmbfront_and_exit_restores_admin_session(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->firstOrFail();
        $feeType = FeeType::query()->firstOrFail();

        $applicantUser = User::factory()->create([
            'name' => 'Citra Lestari',
            'username' => 'PMB-LOGINAS-010',
            'email' => 'citra.lestari@example.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $applicantUser->assignRole(UserRole::Applicant->value);

        $applicant = Applicant::query()->create([
            'user_id' => $applicantUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'PMB-LOGINAS-010',
            'full_name' => 'Citra Lestari',
            'email' => 'citra.lestari@example.test',
            'first_choice_program_id' => $program->getKey(),
            'status' => ApplicantStatus::Draft,
        ]);

        // Even with an unpaid admission form invoice, Login As enters /spmbfront without PIN or payment gate.
        Invoice::query()->create([
            'invoice_number' => 'INV-LOGINAS-010',
            'academic_period_id' => $wave->academic_period_id,
            'fee_type_id' => $feeType->getKey(),
            'blocking_stage' => FeeBlockingStage::AdmissionForm,
            'applicant_id' => $applicant->getKey(),
            'gross_amount' => 250000,
            'discount_amount' => 0,
            'net_amount' => 250000,
            'admin_fee' => 0,
            'total_payable' => 250000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ]);

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        Livewire::test(LoginAsPage::class)
            ->fillForm(['applicantId' => $applicant->getKey()])
            ->call('loginAsApplicant')
            ->assertRedirect(url('/spmbfront'));

        $this->assertSame($applicantUser->getKey(), Auth::id());
        $this->assertSame($this->admissionAdmin->getKey(), session(ApplicantImpersonationService::SESSION_KEY));

        $this->assertTrue(
            Activity::query()
                ->where('log_name', 'admission')
                ->where('event', 'spmb_login_as_enter')
                ->where('causer_id', $this->admissionAdmin->getKey())
                ->where('subject_id', $applicant->getKey())
                ->exists(),
        );

        // /spmbfront renders the applicant portal with the safe return banner visible.
        $this->get('/spmbfront')
            ->assertOk()
            ->assertSee('Citra Lestari')
            ->assertSee('PMB-LOGINAS-010')
            ->assertSee('Mode Login As')
            ->assertSee('Kembali ke Panel SPMB');

        // Leaving impersonation restores the admin session and redirects back to /spmb/set-loginas.
        $this->post(route('spmbfront.impersonation.leave'))
            ->assertRedirect(url('/spmb/set-loginas'));

        $this->assertSame($this->admissionAdmin->getKey(), Auth::id());
        $this->assertFalse(session()->has(ApplicantImpersonationService::SESSION_KEY));

        $this->assertTrue(
            Activity::query()
                ->where('log_name', 'admission')
                ->where('event', 'spmb_login_as_leave')
                ->where('causer_id', $this->admissionAdmin->getKey())
                ->where('subject_id', $applicant->getKey())
                ->exists(),
        );

        // Restored admin can access /spmb/set-loginas immediately.
        $this->get('/spmb/set-loginas')
            ->assertOk()
            ->assertSee('Nama / ID Pendaftar');
    }

    public function test_login_as_provisions_applicant_user_when_missing_and_regular_applicant_sees_no_return_banner(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->firstOrFail();

        $applicantWithoutUser = Applicant::query()->create([
            'user_id' => null,
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'PMB-LOGINAS-NOUSER',
            'full_name' => 'Dimas Saputra',
            'email' => 'dimas.saputra@example.test',
            'first_choice_program_id' => $program->getKey(),
            'status' => ApplicantStatus::Submitted,
        ]);

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        Livewire::test(LoginAsPage::class)
            ->fillForm(['applicantId' => $applicantWithoutUser->getKey()])
            ->call('loginAsApplicant')
            ->assertRedirect(url('/spmbfront'));

        $applicantWithoutUser->refresh();
        $this->assertNotNull($applicantWithoutUser->user_id);
        $this->assertSame($applicantWithoutUser->user_id, Auth::id());
        $this->assertTrue($applicantWithoutUser->user->hasRole(UserRole::Applicant->value));

        // Direct applicant session without spmb_impersonator_id must not render the return banner.
        session()->forget([
            ApplicantImpersonationService::SESSION_KEY,
            ApplicantImpersonationService::APPLICANT_SESSION_KEY,
        ]);

        $this->actingAs($applicantWithoutUser->user)
            ->get('/spmbfront')
            ->assertOk()
            ->assertDontSee('Kembali ke Panel SPMB');
    }
}
