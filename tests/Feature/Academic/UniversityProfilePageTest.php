<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Enums\WorkUnitLevel;
use App\Filament\Academic\Pages\UniversityProfilePage;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefSupervisingInstitution;
use App\Models\Reference\RefWorkUnit;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UniversityProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_seeder_populates_supervising_institutions_and_default_university_profile_idempotently(): void
    {
        $this->assertGreaterThanOrEqual(
            1,
            RefSupervisingInstitution::query()->where('category', RefSupervisingInstitution::CATEGORY_MINISTRY)->count(),
        );
        $this->assertGreaterThanOrEqual(
            1,
            RefSupervisingInstitution::query()->where('category', RefSupervisingInstitution::CATEGORY_AGENCY)->count(),
        );
        $this->assertSame(
            16,
            RefSupervisingInstitution::query()->where('category', RefSupervisingInstitution::CATEGORY_LLDIKTI)->count(),
        );
        $this->assertDatabaseHas('ref_supervising_institutions', [
            'code' => 'LLDIKTI-01',
            'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI,
        ]);
        $this->assertDatabaseHas('ref_supervising_institutions', [
            'code' => 'LLDIKTI-16',
            'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI,
        ]);

        $initialInstitutionCount = RefSupervisingInstitution::query()->count();
        $initialProfileCount = UniversityProfile::query()->count();

        $this->assertSame(1, $initialProfileCount);

        // Re-running seeder must be strictly idempotent.
        $this->seed(UniversityProfileSeeder::class);

        $this->assertSame($initialInstitutionCount, RefSupervisingInstitution::query()->count());
        $this->assertSame(1, UniversityProfile::query()->count());
    }

    public function test_university_profile_page_renders_view_mode_and_sidebar_hierarchy_on_academic_panel(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());
        $this->assertSame('Data Pelengkap', UniversityProfilePage::getNavigationGroup());
        $this->assertSame('Perguruan Tinggi', UniversityProfilePage::getNavigationParentItem());
        $this->assertSame('Data Perguruan Tinggi', UniversityProfilePage::getNavigationLabel());

        $response = $this->actingAs($superAdmin)->get('/academic/data-universitas');
        $response->assertOk();
        $response->assertSee('Data Pelengkap');
        $response->assertSee('Perguruan Tinggi');
        $response->assertSee('Data Perguruan Tinggi');
        $response->assertSee('Detail Data Perguruan Tinggi');
        $response->assertSee('Identitas Perguruan Tinggi');
        $response->assertSee('Pejabat Universitas');
        $response->assertSee('Akreditasi Universitas');
        $response->assertSee('Informasi Universitas');
        $response->assertSee('Kontak Universitas');
        $response->assertSee('Edit');
        $response->assertSee('BAN-PT');
    }

    public function test_can_toggle_edit_mode_cancel_and_save_university_profile_with_automatic_sync(): void
    {
        Storage::fake('public');

        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $lldikti11 = RefSupervisingInstitution::query()->where('code', 'LLDIKTI-11')->firstOrFail();
        $period20261 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $certificateFile = UploadedFile::fake()->create('sertifikat-akreditasi.pdf', 256, 'application/pdf');

        $component = Livewire::test(UniversityProfilePage::class)
            ->assertOk()
            ->assertSet('isEditing', false)
            ->assertSee('Detail Data Perguruan Tinggi');

        // 1. Switch to Edit mode via header Edit action and verify Cancel discards changes.
        $component
            ->callAction('edit')
            ->assertSet('isEditing', true)
            ->assertSee('Ubah Data Perguruan Tinggi')
            ->fillForm([
                'name' => 'Temporary Unsaved University Name',
            ])
            ->callAction('cancel')
            ->assertSet('isEditing', false)
            ->assertDontSee('Temporary Unsaved University Name');

        // 2. Re-enter Edit mode, fill all 5 SEVIMA sections, upload certificate, and save.
        $component
            ->callAction('edit')
            ->assertSet('isEditing', true)
            ->fillForm([
                'unit_code' => '111022',
                'name' => 'Universitas Borneo Digital Nusantara',
                'name_en' => 'Borneo Digital Nusantara University',
                'short_name' => 'UBDN',
                'institution_type' => UniversityProfile::TYPE_INSTITUT,
                'ref_supervising_institution_id' => $lldikti11->getKey(),
                'established_period_id' => $period20261->getKey(),
                'establishment_decree_number' => 'SK/MENDIKTI/2026/111022',
                'establishment_decree_date' => '2026-01-15',
                'rector_name' => 'Prof. Dr. Ir. Ahmad Fauzi, M.T.',
                'vice_rector_1_name' => 'Dr. Siti Rahmawati, M.Kom.',
                'vice_rector_2_name' => 'Dr. Bambang Supriyadi, M.M.',
                'vice_rector_3_name' => 'Dr. Dewi Lestari, M.Pd.',
                'vice_rector_4_name' => 'Dr. Reza Pahlevi, M.Sc.',
                'accreditation_agency' => 'BAN-PT',
                'accreditation_rank' => UniversityProfile::RANK_UNGGUL,
                'accreditation_score' => '378',
                'accreditation_decree_number' => 'SK/BAN-PT/PT/2026/9901',
                'accreditation_decree_date' => '2026-02-01',
                'accreditation_valid_from' => '2026-02-01',
                'accreditation_valid_until' => '2031-02-01',
                'accreditation_certificate_path' => $certificateFile,
                'vision' => '<p>Menjadi <strong>institut teknologi terkemuka</strong> di kawasan Kalimantan dan Asia Tenggara.</p>',
                'mission' => '<ul><li>Menyelenggarakan pendidikan tinggi berbasis inovasi digital.</li><li>Menghasilkan riset unggulan bertaraf internasional.</li></ul>',
                'address' => 'Jl. Jenderal Ahmad Yani Km 4.5, Pontianak',
                'phone' => '(0561) 778899',
                'email' => 'rektorat@ubdn.ac.id',
                'website' => 'https://ubdn.ac.id',
                'fax' => '(0561) 778800',
            ])
            ->callAction('save')
            ->assertHasNoFormErrors()
            ->assertSet('isEditing', false)
            ->assertNotified('Data perguruan tinggi berhasil disimpan dan disinkronkan.');

        // 3. Assert database persisted every section accurately.
        $profile = UniversityProfile::query()->with(['supervisingInstitution', 'establishedPeriod'])->firstOrFail();

        $this->assertSame('111022', $profile->unit_code);
        $this->assertSame('Universitas Borneo Digital Nusantara', $profile->name);
        $this->assertSame('Borneo Digital Nusantara University', $profile->name_en);
        $this->assertSame('UBDN', $profile->short_name);
        $this->assertSame(UniversityProfile::TYPE_INSTITUT, $profile->institution_type);
        $this->assertSame($lldikti11->getKey(), $profile->ref_supervising_institution_id);
        $this->assertSame($period20261->getKey(), $profile->established_period_id);
        $this->assertSame('SK/MENDIKTI/2026/111022', $profile->establishment_decree_number);
        $this->assertSame('Prof. Dr. Ir. Ahmad Fauzi, M.T.', $profile->rector_name);
        $this->assertSame('Dr. Reza Pahlevi, M.Sc.', $profile->vice_rector_4_name);
        $this->assertSame(UniversityProfile::RANK_UNGGUL, $profile->accreditation_rank);
        $this->assertSame('378', $profile->accreditation_score);
        $this->assertStringContainsString('institut teknologi terkemuka', (string) $profile->vision);
        $this->assertStringContainsString('riset unggulan bertaraf internasional', (string) $profile->mission);
        $this->assertNotNull($profile->accreditation_certificate_path);
        $this->assertStringStartsWith('university/accreditation/', (string) $profile->accreditation_certificate_path);
        Storage::disk('public')->assertExists((string) $profile->accreditation_certificate_path);

        // 4. Assert root RefWorkUnit & child faculty parent_code synced automatically.
        $rootUnit = RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::University->value)
            ->firstOrFail();

        $this->assertSame('111022', $rootUnit->code);
        $this->assertSame('Universitas Borneo Digital Nusantara', $rootUnit->name);
        $this->assertSame('UBDN', $rootUnit->short_name);
        $this->assertSame('Borneo Digital Nusantara University', $rootUnit->name_en);

        $facultyUnits = RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::Faculty->value)
            ->get();
        $this->assertNotEmpty($facultyUnits);
        $this->assertTrue($facultyUnits->every(static fn (RefWorkUnit $unit): bool => $unit->parent_code === '111022'));

        // 5. Assert SystemSetting & CampusSettings synced automatically.
        $settingService = app(SystemSettingService::class);
        $this->assertSame('Universitas Borneo Digital Nusantara', $settingService->get('university_name'));
        $this->assertSame('Jl. Jenderal Ahmad Yani Km 4.5, Pontianak', $settingService->get('university_address'));
        $this->assertSame('rektorat@ubdn.ac.id', $settingService->get('university_email'));
        $this->assertSame('(0561) 778800', $settingService->get('university_fax'));

        $campus = app(CampusSettings::class);
        $this->assertSame('111022', $campus->institution_code);
        $this->assertSame('Universitas Borneo Digital Nusantara', $campus->institution_name);

        // 6. Assert View Mode renders all updated data cleanly, including RichEditor HTML and certificate download link.
        $expectedCertificateUrl = Storage::disk('public')->url((string) $profile->accreditation_certificate_path);

        $this->actingAs($superAdmin)
            ->get('/academic/data-universitas')
            ->assertOk()
            ->assertSee('111022')
            ->assertSee('Universitas Borneo Digital Nusantara')
            ->assertSee('Borneo Digital Nusantara University')
            ->assertSee('UBDN')
            ->assertSee('Institut')
            ->assertSee('LLDIKTI Wilayah XI (Kalimantan)')
            ->assertSee('20261')
            ->assertSee('Prof. Dr. Ir. Ahmad Fauzi, M.T.')
            ->assertSee('Unggul')
            ->assertSee('378')
            ->assertSee('institut teknologi terkemuka')
            ->assertSee('riset unggulan bertaraf internasional')
            ->assertSee($expectedCertificateUrl, false)
            ->assertSee('Lihat / Unduh Sertifikat')
            ->assertSee('rektorat@ubdn.ac.id');
    }

    public function test_role_access_and_role_menu_discovery_and_english_locale(): void
    {
        // Academic Admin can access /academic/data-universitas.
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $this->actingAs($academicAdmin)
            ->get('/academic/data-universitas')
            ->assertOk();

        // Pure Lecturer cannot access administrative university profile settings.
        $lecturer = User::factory()->create(['is_active' => true]);
        $lecturer->assignRole(UserRole::Lecturer->value);

        $this->actingAs($lecturer)
            ->get('/academic/data-universitas')
            ->assertForbidden();

        // RoleMenuAccessService registers UniversityProfilePage under academic (not lecturer).
        $service = app(RoleMenuAccessService::class);
        $academicMenus = collect($service->discoverPanelMenus('academic'));
        $lecturerMenus = collect($service->discoverPanelMenus('lecturer'));

        $this->assertTrue(
            $academicMenus->contains(static fn (array $row): bool => $row['entity_class'] === UniversityProfilePage::class),
        );
        $this->assertFalse(
            $lecturerMenus->contains(static fn (array $row): bool => $row['entity_class'] === UniversityProfilePage::class),
        );

        // Verify English locale translations render cleanly.
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $superAdmin->update(['locale' => 'en']);

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/data-universitas')
            ->assertOk()
            ->assertSee('University Profile Details')
            ->assertSee('University Identity')
            ->assertSee('University Officials')
            ->assertSee('University Accreditation')
            ->assertSee('University Information')
            ->assertSee('University Contact');
    }

    private function authenticateAs(UserRole $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role->value);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        return $user;
    }
}
