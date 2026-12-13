<?php

namespace Tests\Feature\Admission;

use App\Enums\UserRole;
use App\Filament\Spmb\Clusters\EducationReference\Resources\InstitutionTypes\InstitutionTypeResource;
use App\Filament\Spmb\Clusters\EducationReference\Resources\InstitutionTypes\Pages\ManageInstitutionTypes;
use App\Filament\Spmb\Clusters\EducationReference\Resources\Schools\Pages\ManageSchools;
use App\Filament\Spmb\Clusters\EducationReference\Resources\Schools\SchoolResource;
use App\Filament\Spmb\Clusters\EducationReference\Resources\Universities\Pages\ManageUniversities;
use App\Filament\Spmb\Clusters\EducationReference\Resources\Universities\UniversityResource;
use App\Filament\Spmb\Clusters\EducationReference\Resources\UniversityStudyPrograms\Pages\ManageUniversityStudyPrograms;
use App\Filament\Spmb\Clusters\EducationReference\Resources\UniversityStudyPrograms\UniversityStudyProgramResource;
use App\Filament\Spmb\Clusters\EducationReferenceCluster;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefInstitutionType;
use App\Models\Reference\RefSchool;
use App\Models\Reference\RefUniversity;
use App\Models\Reference\RefUniversityStudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for the SPMB Education Reference Cluster (Referensi > Pendidikan):
 * - InstitutionTypeResource (Jenis Institusi — filtered by Jenjang Pendidikan)
 * - SchoolResource (Sekolah — cascading Provinsi -> Kota/Kabupaten filters & 2-column form)
 * - UniversityResource (Perguruan Tinggi — PDDikti codes & PMB partner flag)
 * - UniversityStudyProgramResource (Prodi Perguruan Tinggi — searchable Perguruan Tinggi filter)
 */
class SpmbEducationReferenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Education Admin',
            'email' => 'spmb.education@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_seeded_education_references_and_cluster_navigation_metadata(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', EducationReferenceCluster::getNavigationGroup());
        $this->assertSame('Pendidikan', EducationReferenceCluster::getNavigationLabel());
        $this->assertSame('Pendidikan', EducationReferenceCluster::getClusterBreadcrumb());
        $this->assertNull(EducationReferenceCluster::getNavigationIcon());

        // Cluster left-sidebar resources retain icons.
        $this->assertNotNull(InstitutionTypeResource::getNavigationIcon());
        $this->assertNotNull(SchoolResource::getNavigationIcon());
        $this->assertNotNull(UniversityResource::getNavigationIcon());
        $this->assertNotNull(UniversityStudyProgramResource::getNavigationIcon());

        // Referensi topbar dropdown contains Pendidikan without a top-level icon.
        $navigationGroups = collect(Filament::getNavigation());
        $referenceGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Referensi',
        );
        $this->assertNotNull($referenceGroup);

        $educationClusterItem = collect($referenceGroup->getItems())->first(
            static fn ($item): bool => (string) $item->getLabel() === 'Pendidikan',
        );
        $this->assertNotNull($educationClusterItem);
        $this->assertNull($educationClusterItem->getIcon());
        $this->assertSame(EducationReferenceCluster::getUrl(), $educationClusterItem->getUrl());

        // Cluster root redirects cleanly to first sub-resource (Jenis Institusi).
        $this->get(EducationReferenceCluster::getUrl())
            ->assertRedirect(InstitutionTypeResource::getUrl('index'));

        // Verify seeded RefEducationLevel rows.
        foreach (['SD', 'SMP', 'SMA', 'D3', 'D4', 'S1', 'PROF', 'S2', 'S3'] as $code) {
            $this->assertDatabaseHas('ref_education_levels', ['code' => $code]);
        }

        // Verify seeded RefInstitutionType rows.
        $smaLevel = RefEducationLevel::query()->where('code', 'SMA')->firstOrFail();
        $s1Level = RefEducationLevel::query()->where('code', 'S1')->firstOrFail();

        foreach (['SMA', 'SMK', 'MA', 'Paket C'] as $name) {
            $this->assertDatabaseHas('ref_institution_types', [
                'ref_education_level_id' => $smaLevel->getKey(),
                'name' => $name,
            ]);
        }

        foreach (['Reguler', 'Transfer / Pindahan'] as $name) {
            $this->assertDatabaseHas('ref_institution_types', [
                'ref_education_level_id' => $s1Level->getKey(),
                'name' => $name,
            ]);
        }

        // Verify seeded schools, universities, and university study programs.
        $this->assertDatabaseHas('ref_schools', [
            'npsn' => '30105210',
            'name' => 'SMA Negeri 1 Pontianak',
            'province_id' => '130000',
            'regency_id' => '136000',
        ]);
        $this->assertDatabaseHas('ref_universities', ['code' => '001001', 'name' => 'Universitas Gadjah Mada']);
        $this->assertDatabaseHas('ref_universities', ['code' => '001002', 'name' => 'Universitas Indonesia']);
        $this->assertDatabaseHas('ref_universities', [
            'code' => '111035',
            'name' => 'Universitas Nahdlatul Ulama Kalimantan Barat',
            'is_pmb_partner' => true,
        ]);
        $this->assertDatabaseHas('ref_university_study_programs', ['code' => '55201', 'name' => 'Teknik Informatika']);
    }

    public function test_institution_type_resource_filters_by_education_level_and_supports_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $smaLevel = RefEducationLevel::query()->where('code', 'SMA')->firstOrFail();
        $s1Level = RefEducationLevel::query()->where('code', 'S1')->firstOrFail();

        $smaType = RefInstitutionType::query()
            ->where('ref_education_level_id', $smaLevel->getKey())
            ->where('name', 'SMA')
            ->firstOrFail();
        $regulerType = RefInstitutionType::query()
            ->where('ref_education_level_id', $s1Level->getKey())
            ->where('name', 'Reguler')
            ->firstOrFail();

        $this->get(InstitutionTypeResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jenis Institusi')
            ->assertSee('Jenjang Pendidikan')
            ->assertSee('Nama');

        $livewire = Livewire::test(ManageInstitutionTypes::class)
            ->assertOk()
            // Defaults to SMA/SMK Sederajat
            ->assertCanSeeTableRecords([$smaType])
            ->assertCanNotSeeTableRecords([$regulerType])
            // Filter by Strata 1
            ->filterTable('ref_education_level_id', (string) $s1Level->getKey())
            ->assertCanSeeTableRecords([$regulerType])
            ->assertCanNotSeeTableRecords([$smaType]);

        // Create a new institution type under S1
        $livewire->callAction(CreateAction::class, data: [
            'ref_education_level_id' => $s1Level->getKey(),
            'name' => 'Alih Jenjang D3 ke S1',
        ])->assertHasNoActionErrors();

        $created = RefInstitutionType::query()
            ->where('ref_education_level_id', $s1Level->getKey())
            ->where('name', 'Alih Jenjang D3 ke S1')
            ->firstOrFail();

        $livewire->assertCanSeeTableRecords([$created]);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'ref_education_level_id' => $s1Level->getKey(),
            'name' => 'RPL / Alih Jenjang',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('RPL / Alih Jenjang', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_institution_types', ['id' => $created->getKey()]);
    }

    public function test_school_resource_cascades_province_to_regency_filter_and_supports_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $pontianakSchool = RefSchool::query()->where('npsn', '30105210')->firstOrFail();
        $kubuRayaSchool = RefSchool::query()->where('npsn', '30101076')->firstOrFail();
        $jakartaSchool = RefSchool::query()->where('npsn', '20100216')->firstOrFail();

        $this->get(SchoolResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Sekolah')
            ->assertSee('NPSN')
            ->assertSee('Nama Sekolah')
            ->assertSee('Akreditasi')
            ->assertSee('Kota / Kabupaten')
            ->assertSee('Provinsi')
            ->assertSee('SMA Negeri 1 Pontianak');

        // Verify cascading helper returns only regencies belonging to the selected province.
        $kalbarRegencies = SchoolResource::getRegencyOptions('130000');
        $this->assertArrayHasKey('136000', $kalbarRegencies);
        $this->assertArrayHasKey('130200', $kalbarRegencies);
        $this->assertArrayNotHasKey('016000', $kalbarRegencies);

        $livewire = Livewire::test(ManageSchools::class)
            ->assertOk()
            // Filter by Province: Kalimantan Barat (130000)
            ->set('tableFilters.region.province_id', '130000')
            ->assertCanSeeTableRecords([$pontianakSchool, $kubuRayaSchool])
            ->assertCanNotSeeTableRecords([$jakartaSchool])
            // Narrow by City/Regency: Kota Pontianak (136000)
            ->set('tableFilters.region.regency_id', '136000')
            ->assertCanSeeTableRecords([$pontianakSchool])
            ->assertCanNotSeeTableRecords([$kubuRayaSchool, $jakartaSchool])
            // Changing Province cascades and resets regency_id to null
            ->set('tableFilters.region.province_id', '010000')
            ->assertSet('tableFilters.region.regency_id', null)
            ->assertCanSeeTableRecords([$jakartaSchool])
            ->assertCanNotSeeTableRecords([$pontianakSchool, $kubuRayaSchool])
            // Clear region filter
            ->set('tableFilters.region.province_id', null);

        // Modal CRUD using 2-column Detail Sekolah form
        $livewire->callAction(CreateAction::class, data: [
            'npsn' => '30109999',
            'province_id' => '130000',
            'regency_id' => '136000',
            'school_type' => 'SMK',
            'name' => 'SMK Negeri 4 Pontianak',
            'address' => 'Jl. Komyos Soedarso, Pontianak Barat',
            'rt' => '001',
            'rw' => '002',
            'postal_code' => '78113',
            'phone' => '(0561) 771234',
            'email' => 'info@smkn4pontianak.sch.id',
            'website' => 'https://smkn4pontianak.sch.id',
            'accreditation' => 'Unggul',
        ])->assertHasNoActionErrors();

        $created = RefSchool::query()->where('npsn', '30109999')->firstOrFail();
        $this->assertSame('130000', $created->province_id);
        $this->assertSame('136000', $created->regency_id);
        $this->assertSame('Unggul', $created->accreditation);

        $livewire->callTableAction(ViewAction::class, $created)
            ->assertHasNoTableActionErrors();

        $livewire->callTableAction(EditAction::class, $created, data: [
            'npsn' => '30109999',
            'province_id' => '130000',
            'regency_id' => '130200',
            'school_type' => 'SMK',
            'name' => 'SMK Negeri 4 Kubu Raya',
            'address' => 'Jl. Raya Sungai Raya, Kubu Raya',
            'rt' => '003',
            'rw' => '004',
            'postal_code' => '78391',
            'phone' => '(0561) 771235',
            'email' => 'info@smkn4kuburaya.sch.id',
            'website' => 'https://smkn4kuburaya.sch.id',
            'accreditation' => 'A',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('SMK Negeri 4 Kubu Raya', $created->name);
        $this->assertSame('130200', $created->regency_id);
        $this->assertSame('A', $created->accreditation);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_schools', ['id' => $created->getKey()]);
    }

    public function test_university_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(UniversityResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Perguruan Tinggi')
            ->assertSee('Kode')
            ->assertSee('Nama Universitas')
            ->assertSee('Alamat')
            ->assertSee('No Telp.')
            ->assertSee('PMB?')
            ->assertSee('Universitas Gadjah Mada')
            ->assertSee('Universitas Nahdlatul Ulama Kalimantan Barat');

        $livewire = Livewire::test(ManageUniversities::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '001007',
                'name' => 'Institut Teknologi Bandung',
                'address' => 'Jl. Ganesha No. 10, Bandung',
                'phone' => '(022) 2500935',
                'is_pmb_partner' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefUniversity::query()->where('code', '001007')->firstOrFail();
        $this->assertTrue($created->is_pmb_partner);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '001007',
            'name' => 'Institut Teknologi Bandung (ITB)',
            'address' => 'Jl. Ganesa No. 10, Coblong, Bandung',
            'phone' => '(022) 2500935',
            'is_pmb_partner' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Institut Teknologi Bandung (ITB)', $created->name);
        $this->assertFalse($created->is_pmb_partner);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_universities', ['id' => $created->getKey()]);
    }

    public function test_university_study_program_resource_filters_by_university_and_prefills_create_form(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $ugm = RefUniversity::query()->where('code', '001001')->firstOrFail();
        $unuKalbar = RefUniversity::query()->where('code', '111035')->firstOrFail();
        $s2Level = RefEducationLevel::query()->where('code', 'S2')->firstOrFail();

        $ugmProgram = RefUniversityStudyProgram::query()
            ->where('ref_university_id', $ugm->getKey())
            ->where('code', '55201')
            ->firstOrFail();
        $unuProgram = RefUniversityStudyProgram::query()
            ->where('ref_university_id', $unuKalbar->getKey())
            ->where('code', '55201')
            ->firstOrFail();

        // Fast database-backed search helper finds by PDDikti code or name.
        $searchResults = UniversityStudyProgramResource::searchUniversityOptions('111035');
        $this->assertArrayHasKey($unuKalbar->getKey(), $searchResults);
        $this->assertArrayNotHasKey($ugm->getKey(), $searchResults);

        $this->get(UniversityStudyProgramResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Prodi Perguruan Tinggi')
            ->assertSee('Perguruan Tinggi')
            ->assertSee('Pilih Perguruan Tinggi');

        $livewire = Livewire::test(ManageUniversityStudyPrograms::class)
            ->assertOk()
            // No university selected -> empty state (no programs shown)
            ->assertCanNotSeeTableRecords([$ugmProgram, $unuProgram])
            // Filter by UNU Kalbar -> only UNU Kalbar programs shown
            ->filterTable('ref_university_id', (string) $unuKalbar->getKey())
            ->assertCanSeeTableRecords([$unuProgram])
            ->assertCanNotSeeTableRecords([$ugmProgram])
            // Mount CreateAction to verify ref_university_id is pre-filled from active filter
            ->mountAction(CreateAction::class)
            ->assertSchemaStateSet([
                'ref_university_id' => $unuKalbar->getKey(),
            ])
            ->fillForm([
                'code' => '86206',
                'name' => 'Pendidikan Guru Sekolah Dasar',
                'ref_education_level_id' => $s2Level->getKey(),
                'address' => 'Fakultas Ilmu Pendidikan, Kampus UNU Kalbar',
                'phone' => '(0561) 6733223',
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $created = RefUniversityStudyProgram::query()
            ->where('ref_university_id', $unuKalbar->getKey())
            ->where('code', '86206')
            ->firstOrFail();
        $this->assertSame('Pendidikan Guru Sekolah Dasar', $created->name);
        $this->assertSame($s2Level->getKey(), $created->ref_education_level_id);

        $livewire->assertCanSeeTableRecords([$created]);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'ref_university_id' => $unuKalbar->getKey(),
            'code' => '86206',
            'name' => 'Magister Pendidikan Dasar',
            'ref_education_level_id' => $s2Level->getKey(),
            'address' => 'Kampus Pascasarjana UNU Kalbar',
            'phone' => '(0561) 6733224',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Magister Pendidikan Dasar', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_university_study_programs', ['id' => $created->getKey()]);
    }

    public function test_uat_demo_seeder_is_idempotent_for_education_references(): void
    {
        $this->seed(UatDemoSeeder::class);
        $this->seed(UatDemoSeeder::class);

        $this->assertSame(9, RefEducationLevel::query()->count());
        $this->assertSame(7, RefInstitutionType::query()->count());
        $this->assertSame(7, RefSchool::query()->count());
        $this->assertSame(4, RefUniversity::query()->count());
        $this->assertSame(9, RefUniversityStudyProgram::query()->count());
        $this->assertDatabaseHas('ref_schools', ['npsn' => '20219327', 'name' => 'SMA Negeri 3 Bandung']);
        $this->assertDatabaseHas('ref_universities', ['code' => '001022', 'name' => 'Universitas Tanjungpura']);
    }
}
