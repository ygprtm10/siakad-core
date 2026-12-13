<?php

namespace Tests\Feature\Admission;

use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ExamRooms\ExamRoomResource;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ExamRooms\Pages\ManageExamRooms;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\Referrers\Pages\ManageReferrers;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\Referrers\ReferrerResource;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ReferralWebsites\Pages\ManageReferralWebsites;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ReferralWebsites\ReferralWebsiteResource;
use App\Filament\Spmb\Clusters\ComplementaryReferenceCluster;
use App\Livewire\Pmb\RegistrationWizard;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefAdmissionReferrer;
use App\Models\Reference\RefExamRoom;
use App\Models\Reference\RefReferralWebsite;
use App\Models\Reference\RefSchool;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\PmbReferralTrackingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SpmbComplementaryReferenceSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for the SPMB Complementary Reference Cluster (Referensi > Pelengkap):
 * - ExamRoomResource (Ruang — with batch Generate modal action)
 * - ReferrerResource (Rekomendasi / Pemberi Rekomendasi — searchable + View modal with referred count)
 * - ReferralWebsiteResource (Referensi Website — maukuliah, siakad_v2)
 * - Public PMB ?ref= capture and dynamic referral tracking on /pmb/register
 */
class SpmbComplementaryReferenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Complementary Admin',
            'email' => 'spmb.complementary@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_seeded_complementary_references_and_cluster_navigation_metadata(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', ComplementaryReferenceCluster::getNavigationGroup());
        $this->assertSame('Pelengkap', ComplementaryReferenceCluster::getNavigationLabel());
        $this->assertSame('Pelengkap', ComplementaryReferenceCluster::getClusterBreadcrumb());
        $this->assertNull(ComplementaryReferenceCluster::getNavigationIcon());

        // Cluster left-sidebar resources retain icons.
        $this->assertNotNull(ExamRoomResource::getNavigationIcon());
        $this->assertNotNull(ReferrerResource::getNavigationIcon());
        $this->assertNotNull(ReferralWebsiteResource::getNavigationIcon());

        // Referensi topbar dropdown contains Pelengkap without a top-level icon.
        $navigationGroups = collect(Filament::getNavigation());
        $referenceGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Referensi',
        );
        $this->assertNotNull($referenceGroup);

        $complementaryClusterItem = collect($referenceGroup->getItems())->first(
            static fn ($item): bool => (string) $item->getLabel() === 'Pelengkap',
        );
        $this->assertNotNull($complementaryClusterItem);
        $this->assertNull($complementaryClusterItem->getIcon());
        $this->assertSame(ComplementaryReferenceCluster::getUrl(), $complementaryClusterItem->getUrl());

        // Cluster root redirects cleanly to first sub-resource (Ruang).
        $this->get(ComplementaryReferenceCluster::getUrl())
            ->assertRedirect(ExamRoomResource::getUrl('index'));

        // Verify seeded counts and rows.
        $this->assertSame(10, RefExamRoom::query()->count());
        for ($i = 1; $i <= 10; $i++) {
            $code = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->assertDatabaseHas('ref_exam_rooms', [
                'code' => $code,
                'name' => 'Ruang '.$code,
                'capacity' => 20,
            ]);
        }

        $this->assertSame(3, RefAdmissionReferrer::query()->count());
        foreach (['LUQMAN', 'REDHA', 'MAULANA'] as $code) {
            $this->assertDatabaseHas('ref_admission_referrers', [
                'referral_code' => $code,
                'is_active' => true,
            ]);
        }

        $this->assertSame(2, RefReferralWebsite::query()->count());
        $this->assertDatabaseHas('ref_referral_websites', [
            'code' => 'maukuliah',
            'name' => 'Maukuliah',
            'website_url' => 'maukuliah.id',
        ]);
        $this->assertDatabaseHas('ref_referral_websites', [
            'code' => 'siakad_v2',
            'name' => 'Siakad V2',
            'website_url' => null,
        ]);

        // Verify English bilingual labels.
        app()->setLocale('en');
        $this->assertSame('References', ComplementaryReferenceCluster::getNavigationGroup());
        $this->assertSame('Complementary', ComplementaryReferenceCluster::getNavigationLabel());
        $this->assertSame('Exam Rooms', ExamRoomResource::getNavigationLabel());
        $this->assertSame('Referrers', ReferrerResource::getNavigationLabel());
        $this->assertSame('Admission Referrers', ReferrerResource::getPluralModelLabel());
        $this->assertSame('Referral Websites', ReferralWebsiteResource::getNavigationLabel());
    }

    public function test_exam_room_resource_renders_supports_modal_crud_and_batch_generate_action(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(ExamRoomResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Ruang')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('Daya Tampung')
            ->assertSee('Ruang 01')
            ->assertSee('Ruang 10')
            ->assertSee('Generate');

        $livewire = Livewire::test(ManageExamRooms::class)
            ->assertOk()
            ->callAction('generate', data: [
                'code_prefix' => 'LAB-',
                'name_prefix' => 'Lab CBT ',
                'start_number' => 1,
                'room_count' => 5,
                'capacity' => 30,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(15, RefExamRoom::query()->count());
        for ($i = 1; $i <= 5; $i++) {
            $padded = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->assertDatabaseHas('ref_exam_rooms', [
                'code' => 'LAB-'.$padded,
                'name' => 'Lab CBT '.$padded,
                'capacity' => 30,
            ]);
        }

        // Re-running Generate with the same range updates idempotently without duplicating rows.
        $livewire->callAction('generate', data: [
            'code_prefix' => 'LAB-',
            'name_prefix' => 'Lab CBT ',
            'start_number' => 1,
            'room_count' => 5,
            'capacity' => 35,
        ])->assertHasNoActionErrors();

        $this->assertSame(15, RefExamRoom::query()->count());
        $this->assertDatabaseHas('ref_exam_rooms', [
            'code' => 'LAB-01',
            'name' => 'Lab CBT 01',
            'capacity' => 35,
        ]);

        // Modal Create, Edit, and Delete.
        $livewire->callAction(CreateAction::class, data: [
            'code' => 'AUD-01',
            'name' => 'Auditorium Utama',
            'capacity' => 120,
        ])->assertHasNoActionErrors();

        $created = RefExamRoom::query()->where('code', 'AUD-01')->firstOrFail();
        $this->assertSame('Auditorium Utama', $created->name);
        $this->assertSame(120, $created->capacity);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'AUD-01',
            'name' => 'Auditorium Kampus',
            'capacity' => 150,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Auditorium Kampus', $created->name);
        $this->assertSame(150, $created->capacity);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_exam_rooms', ['id' => $created->getKey()]);
    }

    public function test_referrer_resource_renders_supports_search_view_modal_crud_and_bulk_delete(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $luqman = RefAdmissionReferrer::query()->where('referral_code', 'LUQMAN')->firstOrFail();
        $redha = RefAdmissionReferrer::query()->where('referral_code', 'REDHA')->firstOrFail();
        $school = RefSchool::query()->first();

        $this->get(ReferrerResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pemberi Rekomendasi')
            ->assertSee('Cari Pemberi Rekomendasi')
            ->assertSee('Nama')
            ->assertSee('Nomor HP')
            ->assertSee('Sekolah')
            ->assertSee('Kode Referral')
            ->assertSee('LUQMAN')
            ->assertSee('REDHA')
            ->assertSee('MAULANA');

        $livewire = Livewire::test(ManageReferrers::class)
            ->assertOk()
            ->searchTable('LUQMAN')
            ->assertCanSeeTableRecords([$luqman])
            ->assertCanNotSeeTableRecords([$redha])
            ->searchTable('')
            ->mountTableAction(ViewAction::class, $luqman)
            ->assertSee($luqman->name)
            ->assertSee('LUQMAN')
            ->unmountTableAction()
            ->callAction(CreateAction::class, data: [
                'name' => 'Budi Mitra Sekolah',
                'phone' => '081299001122',
                'ref_school_id' => $school?->getKey(),
                'referral_code' => 'mitra2026',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefAdmissionReferrer::query()->where('referral_code', 'MITRA2026')->firstOrFail();
        $this->assertSame('Budi Mitra Sekolah', $created->name);
        $this->assertSame($school?->getKey(), $created->ref_school_id);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'name' => 'Budi Mitra Utama',
            'phone' => '081299001133',
            'ref_school_id' => $school?->getKey(),
            'referral_code' => 'mitra2026',
            'is_active' => true,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Budi Mitra Utama', $created->fresh()->name);

        $livewire->callTableBulkAction(DeleteBulkAction::class, [$created])
            ->assertHasNoTableBulkActionErrors();

        $this->assertDatabaseMissing('ref_admission_referrers', ['id' => $created->getKey()]);
    }

    public function test_referral_website_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(ReferralWebsiteResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Referensi Website')
            ->assertSee('Kode Referensi')
            ->assertSee('Nama Referensi')
            ->assertSee('Url Website')
            ->assertSee('maukuliah')
            ->assertSee('Maukuliah')
            ->assertSee('maukuliah.id')
            ->assertSee('siakad_v2')
            ->assertSee('Siakad V2');

        $livewire = Livewire::test(ManageReferralWebsites::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'instagram_ads',
                'name' => 'Instagram Ads',
                'website_url' => 'instagram.com',
            ])
            ->assertHasNoActionErrors();

        $created = RefReferralWebsite::query()->where('code', 'instagram_ads')->firstOrFail();
        $this->assertSame('Instagram Ads', $created->name);
        $this->assertSame('instagram.com', $created->website_url);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'instagram_ads',
            'name' => 'Instagram Campaign',
            'website_url' => 'https://instagram.com',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Instagram Campaign', $created->name);
        $this->assertSame('https://instagram.com', $created->website_url);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_referral_websites', ['id' => $created->getKey()]);
    }

    public function test_pmb_register_captures_website_ref_and_persists_valid_referral_code(): void
    {
        Mail::fake();
        app()->setLocale('id');

        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $this->assertTrue($track->allows_referral);

        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();
        $luqman = RefAdmissionReferrer::query()->where('referral_code', 'LUQMAN')->firstOrFail();

        // 1. Visiting /pmb?ref=maukuliah captures website_referral_code in session.
        $this->get('/pmb?ref=maukuliah')
            ->assertOk()
            ->assertSessionHas(PmbReferralTrackingService::SESSION_WEBSITE_CODE_KEY, 'maukuliah');

        // 2. Visiting /pmb/register?track=...&ref=maukuliah renders Kode Referral / Rekomendasi field.
        $this->get(route('pmb.register', [
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
            'ref' => 'maukuliah',
        ]))
            ->assertOk()
            ->assertSee('Kode Referral / Rekomendasi');

        // 3. Invalid referral code fails validation cleanly.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
            'ref' => 'maukuliah',
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Nadia Referral Test')
            ->set('gender', Gender::Female->value)
            ->set('phone', '081234567890')
            ->set('email', 'nadia.invalidref@example.test')
            ->set('dateOfBirth', '2007-08-15')
            ->set('birthPlace', 'Pontianak')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '6171011508070001')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 1 Pontianak')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', (string) now()->year)
            ->set('firstStudyProgramId', (string) $program->getKey())
            ->set('referralCode', 'INVALID_CODE_999')
            ->call('submit')
            ->assertHasErrors(['referralCode']);

        // 4. Valid referral code (case-insensitive) + ?ref=maukuliah persists both tracking fields.
        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
            'ref' => 'maukuliah',
        ])
            ->test(RegistrationWizard::class)
            ->assertSet('websiteReferralCode', 'maukuliah')
            ->set('fullName', 'Nadia Referral Success')
            ->set('gender', Gender::Female->value)
            ->set('phone', '081234567891')
            ->set('email', 'nadia.validref@example.test')
            ->set('dateOfBirth', '2007-08-15')
            ->set('birthPlace', 'Pontianak')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '6171011508070002')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 1 Pontianak')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', (string) now()->year)
            ->set('firstStudyProgramId', (string) $program->getKey())
            ->set('referralCode', 'luqman')
            ->call('submit')
            ->assertHasNoErrors();

        /** @var Applicant $applicant */
        $applicant = Applicant::query()->where('email', 'nadia.validref@example.test')->firstOrFail();
        $this->assertSame($luqman->getKey(), $applicant->ref_admission_referrer_id);
        $this->assertSame('LUQMAN', $applicant->referral_code_used);
        $this->assertSame('maukuliah', $applicant->website_referral_code);
        $this->assertSame(1, $luqman->applicants()->count());

        // 5. Visiting /pmb/tracks?ref=REDHA pre-fills the referral code on /pmb/register.
        $this->get('/pmb/tracks?ref=redha')
            ->assertOk()
            ->assertSessionHas(PmbReferralTrackingService::SESSION_REFERRER_CODE_KEY, 'REDHA');

        Livewire::withQueryParams([
            'track' => $track->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->assertSet('referralCode', 'REDHA');

        // 6. Track with allows_referral = false (KIPK) hides the referral code field on /pmb/register.
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();
        $this->assertFalse($kipkTrack->allows_referral);

        $this->get(route('pmb.register', [
            'track' => $kipkTrack->getKey(),
            'wave' => $wave->getKey(),
        ]))
            ->assertOk()
            ->assertDontSee('Kode Referral / Rekomendasi');
    }

    public function test_complementary_reference_seeder_and_uat_demo_seeder_are_idempotent(): void
    {
        $this->seed(SpmbComplementaryReferenceSeeder::class);
        $this->seed(SpmbComplementaryReferenceSeeder::class);

        $this->assertSame(10, RefExamRoom::query()->count());
        $this->assertSame(3, RefAdmissionReferrer::query()->count());
        $this->assertSame(2, RefReferralWebsite::query()->count());

        $this->seed(UatDemoSeeder::class);
        $this->seed(UatDemoSeeder::class);

        $this->assertSame(10, RefExamRoom::query()->count());
        $this->assertSame(3, RefAdmissionReferrer::query()->count());
        $this->assertSame(2, RefReferralWebsite::query()->count());
    }
}

