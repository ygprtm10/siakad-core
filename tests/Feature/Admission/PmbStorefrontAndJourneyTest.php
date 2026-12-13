<?php

namespace Tests\Feature\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Filament\Spmbfront\Pages\ApplicantJourneyPage;
use App\Livewire\Pmb\PmbHome;
use App\Livewire\Pmb\ProgramCatalog;
use App\Livewire\Pmb\RegistrationWizard;
use App\Livewire\Pmb\TracksDirectory;
use App\Mail\ApplicantCredentialsMail;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests covering Stage 7B:
 * Public PMB Storefront, 3-Step Registration Wizard, Applicant Journey Custom Page,
 * and zero @php directives enforcement across all Blade templates.
 */
class PmbStorefrontAndJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_root_redirects_to_pmb_and_all_public_pmb_pages_return_200_for_guests(): void
    {
        $this->get('/')->assertRedirect('/pmb');

        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $this->assertNotNull($informatics->slug);

        // PMB Home (/pmb)
        $homeResponse = $this->get('/pmb');
        $homeResponse->assertOk();
        $homeResponse->assertSee(url('/gate/login'));
        $homeResponse->assertSee('Informatics');
        $homeResponse->assertSee('wa.me/');

        // Study Program Catalog (/pmb/programs)
        $catalogResponse = $this->get('/pmb/programs');
        $catalogResponse->assertOk();
        $catalogResponse->assertSee('Informatics');
        $catalogResponse->assertSee('Master of Informatics');

        // Study Program Detail (/pmb/programs/{slug})
        $detailResponse = $this->get('/pmb/programs/'.$informatics->slug);
        $detailResponse->assertOk();
        $detailResponse->assertSee('Informatics');
        $detailResponse->assertSee('S.Kom.');
        $detailResponse->assertSee('144');
        $detailResponse->assertSee('/pmb/register?program='.$informatics->slug);

        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();

        // Admission Tracks Directory (/pmb/tracks)
        $tracksResponse = $this->get('/pmb/tracks');
        $tracksResponse->assertOk();
        $tracksResponse->assertSee('Regular Track');
        $tracksResponse->assertSee('KIP-Kuliah Track');

        // Track Detail (/pmb/tracks/{track})
        $trackDetailResponse = $this->get('/pmb/tracks/'.$regularTrack->getKey());
        $trackDetailResponse->assertOk();
        $trackDetailResponse->assertSee('Regular Track');

        // Promo & Tuition (/pmb/promo), FAQ (/pmb/faq), and News (/pmb/news)
        $this->get('/pmb/promo')->assertOk()->assertSee('KIP-Kuliah Track');
        $this->get('/pmb/faq')->assertOk()->assertSee('ID Pendaftar');
        $this->get('/pmb/news')->assertOk()->assertSee('Wave 1');

        // 3-Step Registration Wizard (/pmb/register)
        $registerResponse = $this->get('/pmb/register');
        $registerResponse->assertOk();
        $registerResponse->assertSee('Informatics');
        $registerResponse->assertSee('fi-sc-wizard');
    }

    public function test_public_pmb_locale_toggle_and_livewire_filters_work_cleanly(): void
    {
        $this->get('/pmb/locale/en')->assertRedirect();
        $this->get('/pmb')->assertOk()->assertSee('Register Now');

        $this->get('/pmb/locale/id')->assertRedirect();
        $this->get('/pmb')->assertOk()->assertSee('Daftar Sekarang');

        Livewire::test(PmbHome::class)
            ->call('selectDegreeTab', 'S2')
            ->assertSee('Master of Informatics')
            ->assertDontSee('Information Systems');

        Livewire::test(ProgramCatalog::class)
            ->set('search', 'Accounting')
            ->assertSee('Accounting')
            ->assertDontSee('Master of Informatics');

        $tracksComponent = Livewire::test(TracksDirectory::class)
            ->call('selectDegree', 'S2')
            ->assertSee('Postgraduate Regular Track')
            ->assertDontSee('Wave 1 — Undergraduate 2026/2027');

        $offerings = $tracksComponent->get('offerings');
        $this->assertCount(1, $offerings);
        $this->assertSame('POSTGRAD_REGULAR', $offerings[0]['track_code']);
    }

    public function test_three_step_registration_wizard_creates_user_applicant_and_unpaid_invoice_for_regular_track(): void
    {
        Mail::fake();

        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();

        $component = Livewire::withQueryParams(['program' => $program->slug])
            ->test(RegistrationWizard::class)
            ->assertFormSet([
                'selected_program_id' => $program->getKey(),
            ])
            ->fillForm([
                'selected_period_id' => $period->getKey(),
                'selected_program_id' => $program->getKey(),
                'selected_offering_key' => sprintf('%d:%d', $wave->getKey(), $regularTrack->getKey()),
                'full_name' => 'Aulia Rahman',
                'national_id_number' => '3171011205070099',
                'email' => 'aulia.rahman@example.test',
                'phone' => '081234567899',
                'date_of_birth' => '2007-05-12',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        /** @var User|null $user */
        $user = User::query()->where('email', 'aulia.rahman@example.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(UserRole::Applicant->value));
        $this->assertTrue(Hash::check('12052007', $user->password));
        $this->assertGuest();

        /** @var Applicant|null $applicant */
        $applicant = Applicant::query()->where('user_id', $user->getKey())->first();
        $this->assertNotNull($applicant);
        $this->assertSame($applicant->registration_number, $user->username);
        $this->assertSame(ApplicantStatus::Draft, $applicant->status);
        $this->assertSame('Aulia Rahman', $applicant->full_name);
        $this->assertSame('3171011205070099', $applicant->national_id_number);
        $this->assertSame($program->getKey(), $applicant->first_choice_program_id);
        $this->assertSame($wave->getKey(), $applicant->admission_wave_id);
        $this->assertSame($regularTrack->getKey(), $applicant->admission_track_id);

        $component->assertRedirect(route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]));

        Mail::assertSent(ApplicantCredentialsMail::class, static function (ApplicantCredentialsMail $mail) use ($applicant): bool {
            return $mail->hasTo('aulia.rahman@example.test')
                && $mail->registrationNumber === $applicant->registration_number
                && $mail->initialPin === '12052007';
        });

        /** @var Invoice|null $invoice */
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->first();
        $this->assertNotNull($invoice);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame('250000.00', (string) $invoice->net_amount);
    }

    public function test_three_step_registration_wizard_auto_waives_form_invoice_for_free_kipk_track(): void
    {
        Mail::fake();

        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();

        $component = Livewire::test(RegistrationWizard::class)
            ->fillForm([
                'selected_period_id' => $period->getKey(),
                'selected_program_id' => $program->getKey(),
                'selected_offering_key' => sprintf('%d:%d', $wave->getKey(), $kipkTrack->getKey()),
                'full_name' => 'Bagas Pratama',
                'national_id_number' => '3273011508080088',
                'email' => 'bagas.kipk@example.test',
                'phone' => '081398765432',
                'date_of_birth' => '2008-08-15',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        /** @var User $user */
        $user = User::query()->where('email', 'bagas.kipk@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('15082008', $user->password));

        /** @var Applicant $applicant */
        $applicant = Applicant::query()->where('user_id', $user->getKey())->firstOrFail();
        $component->assertRedirect(route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]));

        Mail::assertSent(ApplicantCredentialsMail::class, static fn (ApplicantCredentialsMail $mail): bool => $mail->hasTo('bagas.kipk@example.test'));

        /** @var Invoice|null $invoice */
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->first();
        $this->assertNotNull($invoice);
        $this->assertSame(InvoiceStatus::Waived, $invoice->status);
        $this->assertSame('0.00', (string) $invoice->total_payable);
        $this->assertNotNull($invoice->paid_at);
    }

    public function test_authenticated_applicant_can_view_journey_page_and_update_biodata_and_cascading_region(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $religion = Religion::query()->firstOrFail();

        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->where('parent_id', $regency->getKey())->firstOrFail();

        $applicantUser = User::factory()->create([
            'name' => 'Dina Marlina',
            'email' => 'dina.journey@example.test',
            'locale' => 'en',
            'is_active' => true,
        ]);
        $applicantUser->assignRole(UserRole::Applicant->value);

        $applicant = Applicant::query()->create([
            'user_id' => $applicantUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $kipkTrack->getKey(),
            'registration_number' => 'PMB-JOURNEY-001',
            'full_name' => 'Dina Marlina',
            'national_id_number' => '3171014404070007',
            'email' => 'dina.journey@example.test',
            'phone' => '081211112222',
            'first_choice_program_id' => $program->getKey(),
            'status' => ApplicantStatus::Draft,
            'is_reregistered' => false,
        ]);

        $this->actingAs($applicantUser);
        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        // Visiting /spmbfront renders the 5-step Applicant Journey Custom Page without /gate Switch Module.
        $response = $this->get('/spmbfront');
        $response->assertOk();
        $response->assertSee('PMB-JOURNEY-001');
        $response->assertSee('Form Payment');
        $response->assertSee('Complete Biodata & Region');
        $response->assertSee('Upload Required Documents');
        $response->assertSee('Selection Result & Re-Registration');
        $response->assertSee('Enrollment Status');

        Livewire::test(ApplicantJourneyPage::class)
            ->call('selectStep', 2)
            ->fillForm([
                'first_choice_program_id' => $program->getKey(),
                'full_name' => 'Dina Marlina Updated',
                'national_id_number' => '3171014404070007',
                'gender' => Gender::Female->value,
                'birth_place' => 'Surabaya',
                'birth_date' => '2007-04-04',
                'religion_id' => $religion->getKey(),
                'mother_name' => 'Kartini Dewi',
                'phone' => '081211112222',
                'email' => 'dina.journey@example.test',
                'province_region_id' => $province->getKey(),
                'regency_region_id' => $regency->getKey(),
                'district_region_id' => $district->getKey(),
                'village' => 'Menteng',
                'rt' => '001',
                'rw' => '004',
                'street_address' => 'Jl. Cendana No. 25',
            ])
            ->call('saveBiodata')
            ->assertHasNoFormErrors();

        $applicant->refresh();
        $this->assertSame('Dina Marlina Updated', $applicant->full_name);
        $this->assertSame('Kartini Dewi', $applicant->mother_name);
        $this->assertSame($province->getKey(), $applicant->province_region_id);
        $this->assertSame($regency->getKey(), $applicant->regency_region_id);
        $this->assertSame($district->getKey(), $applicant->district_region_id);
        $this->assertSame($district->feeder_region_id, $applicant->feeder_region_id);
    }

    public function test_enrolled_applicant_sees_generated_nim_and_student_portal_notice_on_journey_page(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        $enrolledUser = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $enrolledUser->assignRole(UserRole::Applicant->value);

        Applicant::query()->create([
            'user_id' => $enrolledUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'PMB-ENROLLED-009',
            'full_name' => 'Rizky Saputra',
            'email' => $enrolledUser->email,
            'first_choice_program_id' => $program->getKey(),
            'accepted_program_id' => $program->getKey(),
            'status' => ApplicantStatus::Enrolled,
            'is_reregistered' => true,
            'nim' => '2026IF9001',
        ]);

        $this->actingAs($enrolledUser);
        app()->setLocale('en');
        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        Livewire::test(ApplicantJourneyPage::class)
            ->assertSet('activeStep', 5)
            ->assertSee('2026IF9001')
            ->assertSee('Open Student Portal');
    }

    public function test_zero_blade_php_directives_exist_across_all_views(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));
        $offendingFiles = [];

        foreach ($bladeFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = File::get($file->getPathname());

            if (preg_match('/@php\b/i', $contents) === 1) {
                $offendingFiles[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offendingFiles, 'Found forbidden @php directives in Blade templates: '.implode(', ', $offendingFiles));
    }
}
