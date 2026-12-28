<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\AcademicActivities\AcademicActivityResource;
use App\Filament\Academic\Resources\AcademicActivities\Pages\ManageAcademicActivities;
use App\Filament\Academic\Resources\Classrooms\ClassroomResource;
use App\Filament\Academic\Resources\Classrooms\Pages\ManageClassrooms;
use App\Filament\Academic\Resources\ExternalUniversities\ExternalUniversityResource;
use App\Filament\Academic\Resources\ExternalUniversities\Pages\ManageExternalUniversities;
use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\CreateInstitutionContact;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\EditInstitutionContact;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\ListInstitutionContacts;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\ViewInstitutionContact;
use App\Filament\Academic\Resources\Institutions\InstitutionResource;
use App\Filament\Academic\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Academic\Resources\Institutions\Pages\EditInstitution;
use App\Filament\Academic\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Academic\Resources\Institutions\Pages\ManageInstitutionSupervisors;
use App\Filament\Academic\Resources\Institutions\Pages\ViewInstitution;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefExternalUniversity;
use App\Models\Reference\RefInstitution;
use App\Models\Reference\RefInstitutionContact;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\Religion;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReferenceSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comprehensive Feature & Livewire tests for the 5 SIM Akademik (/academic)
 * Data Pelengkap > Perguruan Tinggi campus & partner resources:
 * - Ruang Kuliah (ClassroomResource — ms-ruang, sort 7)
 * - Kegiatan Akademik (AcademicActivityResource — ms-kegiatan, sort 8)
 * - Universitas Luar (ExternalUniversityResource — ms-universitas, sort 9)
 * - Instansi (InstitutionResource — ms-perusahaan, sort 10) with Detail Instansi & Pembimbing sub-navigation
 * - Contact Person (InstitutionContactResource — list-cp, sort 11)
 */
class CampusAndPartnerReferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_registers_all_five_campus_and_partner_resources_in_sidebar_order(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());

        $expectedHierarchy = [
            [ClassroomResource::class, 7, 'Ruang Kuliah', 'ms-ruang'],
            [ExternalUniversityResource::class, 9, 'Universitas Luar', 'ms-universitas'],
            [InstitutionResource::class, 10, 'Instansi', 'ms-perusahaan'],
            [InstitutionContactResource::class, 11, 'Contact Person', 'list-cp'],
        ];

        foreach ($expectedHierarchy as [$resourceClass, $sort, $label, $slug]) {
            $this->assertSame('Data Pelengkap', $resourceClass::getNavigationGroup());
            $this->assertSame('Perguruan Tinggi', $resourceClass::getNavigationParentItem());
            $this->assertSame($sort, $resourceClass::getNavigationSort());
            $this->assertSame($label, $resourceClass::getNavigationLabel());
            $this->assertSame($slug, $resourceClass::getSlug());
        }

        // AcademicActivityResource was relocated under Portal > Kegiatan (ActivityCluster).
        $this->assertSame(\App\Filament\Academic\Clusters\ActivityCluster::class, AcademicActivityResource::getCluster());
        $this->assertSame(1, AcademicActivityResource::getNavigationSort());
        $this->assertSame('Kegiatan Akademik', AcademicActivityResource::getNavigationLabel());
        $this->assertSame('ms-kegiatan', AcademicActivityResource::getSlug());

        $this->assertSame(SubNavigationPosition::Start, InstitutionResource::getSubNavigationPosition());

        // Confirm all 5 resource index routes return HTTP 200.
        $this->actingAs($superAdmin)->get('/academic/ms-ruang')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/activities/ms-kegiatan')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-universitas')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-perusahaan')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/list-cp')->assertOk();

        // Confirm RoleMenuAccessService discovers all 5 new resources under /academic.
        $academicMenuClasses = collect(app(RoleMenuAccessService::class)->discoverPanelMenus('academic'))
            ->pluck('entity_class')
            ->filter()
            ->all();

        $this->assertContains(ClassroomResource::class, $academicMenuClasses);
        $this->assertContains(AcademicActivityResource::class, $academicMenuClasses);
        $this->assertContains(ExternalUniversityResource::class, $academicMenuClasses);
        $this->assertContains(InstitutionResource::class, $academicMenuClasses);
        $this->assertContains(InstitutionContactResource::class, $academicMenuClasses);
    }

    public function test_seeders_populate_campus_and_partner_references_idempotently(): void
    {
        $this->assertDatabaseHas('ref_classrooms', ['code' => 'R101', 'name' => 'Ruang Kuliah 101', 'capacity' => 40, 'is_active' => true]);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '01', 'name' => 'KKN', 'background_color' => '#FF0080']);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '02', 'name' => 'PKL', 'background_color' => '#ACA253']);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '03', 'name' => 'Workshop', 'background_color' => null]);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '14', 'name' => 'Perkuliahan', 'background_color' => '#FF8000']);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '16', 'name' => 'Yudisium', 'background_color' => '#AA00AA']);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '17', 'name' => 'Wisuda', 'background_color' => '#8080FF']);
        $this->assertDatabaseHas('ref_academic_activities', ['code' => '18', 'name' => 'Libur Akademik', 'background_color' => '#800000']);
        $this->assertDatabaseHas('ref_external_universities', ['code' => '001001', 'name' => 'Universitas Gadjah Mada']);
        $this->assertDatabaseHas('ref_external_universities', ['code' => '001002', 'name' => 'Universitas Indonesia']);
        $this->assertDatabaseHas('ref_institutions', ['name' => 'PT. Sevima']);
        $this->assertDatabaseHas('ref_institutions', ['name' => 'PT Sentra Vidya Utama']);
        $this->assertDatabaseHas('ref_institution_contacts', ['employee_name' => 'Bagus Prasetyo', 'is_supervisor' => true]);

        $counts = [
            'classrooms' => RefClassroom::query()->count(),
            'activities' => RefAcademicActivity::query()->count(),
            'universities' => RefExternalUniversity::query()->count(),
            'institutions' => RefInstitution::query()->count(),
            'contacts' => RefInstitutionContact::query()->count(),
        ];

        // Re-running ReferenceSeeder must remain strictly idempotent.
        $this->seed(ReferenceSeeder::class);

        $this->assertSame($counts['classrooms'], RefClassroom::query()->count());
        $this->assertSame($counts['activities'], RefAcademicActivity::query()->count());
        $this->assertSame($counts['universities'], RefExternalUniversity::query()->count());
        $this->assertSame($counts['institutions'], RefInstitution::query()->count());
        $this->assertSame($counts['contacts'], RefInstitutionContact::query()->count());
    }

    public function test_classroom_resource_unit_filter_and_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $ftiUnit = RefWorkUnit::query()->where('code', 'FTI')->firstOrFail();
        $febUnit = RefWorkUnit::query()->where('code', 'FEB')->firstOrFail();

        $r101 = RefClassroom::query()->where('code', 'R101')->firstOrFail();
        $r102 = RefClassroom::query()->where('code', 'R102')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(ClassroomResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Ruang Kuliah')
            ->assertSee('Kode')
            ->assertSee('Nama Ruang')
            ->assertSee('Unit')
            ->assertSee('Lokasi')
            ->assertSee('Kap.')
            ->assertSee('Aktif');

        $livewire = Livewire::test(ManageClassrooms::class)
            ->assertOk()
            ->filterTable('ref_work_unit_id', $ftiUnit->getKey())
            ->assertCanSeeTableRecords([$r101])
            ->assertCanNotSeeTableRecords([$r102])
            ->resetTableFilters();

        $livewire->callAction(CreateAction::class, data: [
            'ref_work_unit_id' => $febUnit->getKey(),
            'code' => 'R205',
            'name' => 'Ruang Seminar FEB',
            'location' => 'Gedung C Lantai 2',
            'capacity' => 60,
            'is_active' => true,
        ])->assertHasNoActionErrors();

        $created = RefClassroom::query()->where('code', 'R205')->firstOrFail();
        $this->assertSame(60, $created->capacity);
        $this->assertSame($febUnit->getKey(), $created->ref_work_unit_id);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'ref_work_unit_id' => $ftiUnit->getKey(),
            'code' => 'R205',
            'name' => 'Ruang Seminar Terpadu',
            'location' => 'Gedung B Lantai 2',
            'capacity' => 75,
            'is_active' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Ruang Seminar Terpadu', $created->name);
        $this->assertSame(75, $created->capacity);
        $this->assertFalse($created->is_active);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_classrooms', ['id' => $created->getKey()]);
    }

    public function test_academic_activity_resource_color_column_and_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(AcademicActivityResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Kegiatan Akademik')
            ->assertSee('Kode')
            ->assertSee('Nama Kegiatan Akademik')
            ->assertSee('Background')
            ->assertSee('KKN')
            ->assertSee('Perkuliahan');

        $livewire = Livewire::test(ManageAcademicActivities::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '25',
                'name' => 'Orientasi Mahasiswa Baru',
                'background_color' => '#0088CC',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefAcademicActivity::query()->where('code', '25')->firstOrFail();
        $this->assertSame('#0088CC', $created->background_color);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '25',
            'name' => 'PKKMB Universitas',
            'background_color' => '#123456',
            'is_active' => true,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('PKKMB Universitas', $created->fresh()->name);
        $this->assertSame('#123456', $created->fresh()->background_color);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_academic_activities', ['id' => $created->getKey()]);
    }

    public function test_external_university_resource_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(ExternalUniversityResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Universitas Luar')
            ->assertSee('Kode')
            ->assertSee('Nama Universitas')
            ->assertSee('Alamat')
            ->assertSee('No Telp.')
            ->assertSee('Universitas Gadjah Mada');

        $livewire = Livewire::test(ManageExternalUniversities::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '001006',
                'name' => 'Institut Teknologi Sepuluh Nopember',
                'address' => 'Kampus ITS Sukolilo, Surabaya 60111',
                'phone' => '(031) 5994251',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefExternalUniversity::query()->where('code', '001006')->firstOrFail();
        $this->assertSame('Institut Teknologi Sepuluh Nopember', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '001006',
            'name' => 'ITS Surabaya',
            'address' => 'Sukolilo, Surabaya',
            'phone' => '(031) 5994254',
            'is_active' => true,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('ITS Surabaya', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_external_universities', ['id' => $created->getKey()]);
    }

    public function test_institution_sub_navigation_supervisors_and_shared_contact_person_resource(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $islam = Religion::query()->where('feeder_code', '1')->firstOrFail();

        // 1. Institution list renders Daftar Instansi.
        $this->actingAs($superAdmin)
            ->get(InstitutionResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Instansi')
            ->assertSee('Nama Instansi')
            ->assertSee('Alamat')
            ->assertSee('PT. Sevima');

        // 2. Create a new Institution via CreateInstitution page.
        Livewire::test(CreateInstitution::class)
            ->assertOk()
            ->fillForm([
                'name' => 'PT Nusantara Teknologi',
                'phone' => '(021) 500-9988',
                'address' => 'Jl. Sudirman Kav. 52, Jakarta Selatan',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $institution = RefInstitution::query()->where('name', 'PT Nusantara Teknologi')->firstOrFail();

        // 3. ViewInstitution renders left sub-navigation ("Detail Instansi" & "Pembimbing").
        $this->actingAs($superAdmin)
            ->get(InstitutionResource::getUrl('view', ['record' => $institution], panel: 'academic'))
            ->assertOk()
            ->assertSee('Detail Instansi')
            ->assertSee('Pembimbing')
            ->assertSee('PT Nusantara Teknologi')
            ->assertSee('Jl. Sudirman Kav. 52, Jakarta Selatan');

        Livewire::test(ViewInstitution::class, ['record' => $institution->getKey()])
            ->assertOk()
            ->assertSee('PT Nusantara Teknologi');

        // Edit Institution via EditInstitution page.
        Livewire::test(EditInstitution::class, ['record' => $institution->getKey()])
            ->assertOk()
            ->fillForm([
                'phone' => '(021) 500-9999',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('(021) 500-9999', $institution->fresh()->phone);

        // 4. Pembimbing sub-page renders top summary card + creates/lists supervisors.
        $this->actingAs($superAdmin)
            ->get(InstitutionResource::getUrl('supervisors', ['record' => $institution], panel: 'academic'))
            ->assertOk()
            ->assertSee('Detail Instansi')
            ->assertSee('Pembimbing')
            ->assertSee('PT Nusantara Teknologi')
            ->assertSee('Jl. Sudirman Kav. 52, Jakarta Selatan')
            ->assertSee('Daftar Pembimbing Instansi');

        Livewire::test(ManageInstitutionSupervisors::class, ['record' => $institution->getKey()])
            ->assertOk()
            ->callTableAction(CreateAction::class, data: [
                'employee_name' => 'Hendra Wijaya',
                'front_title' => 'Dr.',
                'back_title' => 'M.T.',
                'gender' => 'L',
                'ref_religion_id' => $islam->getKey(),
                'phone' => '081311223344',
                'alt_phone' => '0215009999',
                'email' => 'hendra.wijaya@nusantara.test',
                'address' => 'Jakarta Selatan',
            ])
            ->assertHasNoTableActionErrors();

        $supervisor = RefInstitutionContact::query()
            ->where('ref_institution_id', $institution->getKey())
            ->where('employee_name', 'Hendra Wijaya')
            ->firstOrFail();

        $this->assertTrue($supervisor->is_supervisor);
        $this->assertSame('Dr. Hendra Wijaya, M.T.', $supervisor->full_display_name);

        // 5. Contact Person resource (list-cp) shares the exact same ref_institution_contacts table.
        $this->actingAs($superAdmin)
            ->get(InstitutionContactResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Contact Person Instansi')
            ->assertSee('Dr. Hendra Wijaya, M.T.')
            ->assertSee('PT Nusantara Teknologi')
            ->assertSee('081311223344');

        // Create a second contact via Contact Person resource and verify it appears in Instansi > Pembimbing.
        Livewire::test(CreateInstitutionContact::class)
            ->assertOk()
            ->assertSee('Detail Contact Person Instansi')
            ->fillForm([
                'ref_institution_id' => $institution->getKey(),
                'employee_name' => 'Rina Kartika',
                'front_title' => null,
                'back_title' => 'S.T.',
                'gender' => 'P',
                'ref_religion_id' => $islam->getKey(),
                'phone' => '081399887766',
                'alt_phone' => null,
                'email' => 'rina.kartika@nusantara.test',
                'address' => 'Depok, Jawa Barat',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $contact = RefInstitutionContact::query()
            ->where('ref_institution_id', $institution->getKey())
            ->where('employee_name', 'Rina Kartika')
            ->firstOrFail();

        $this->assertSame('Rina Kartika, S.T.', $contact->full_display_name);

        // Verify both contacts are visible in ManageInstitutionSupervisors.
        Livewire::test(ManageInstitutionSupervisors::class, ['record' => $institution->getKey()])
            ->assertOk()
            ->assertCanSeeTableRecords([$supervisor, $contact]);

        // View, Edit, and Delete Contact Person via InstitutionContactResource.
        Livewire::test(ViewInstitutionContact::class, ['record' => $contact->getKey()])
            ->assertOk()
            ->assertSee('Rina Kartika')
            ->assertSee('Perempuan')
            ->assertSee('PT Nusantara Teknologi');

        Livewire::test(EditInstitutionContact::class, ['record' => $contact->getKey()])
            ->assertOk()
            ->fillForm([
                'back_title' => 'S.T., M.Sc.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Rina Kartika, S.T., M.Sc.', $contact->fresh()->full_display_name);

        Livewire::test(ListInstitutionContacts::class)
            ->assertCanSeeTableRecords([$supervisor, $contact])
            ->callTableAction(DeleteAction::class, $contact)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_institution_contacts', ['id' => $contact->getKey()]);

        // Deleting Institution via ListInstitutions cascades to remaining contacts.
        Livewire::test(ListInstitutions::class)
            ->assertCanSeeTableRecords([$institution])
            ->callTableAction(DeleteAction::class, $institution)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_institutions', ['id' => $institution->getKey()]);
        $this->assertDatabaseMissing('ref_institution_contacts', ['id' => $supervisor->getKey()]);
    }

    public function test_english_locale_rendering_and_zero_php_directives_in_blade_views(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $superAdmin->update(['locale' => 'en']);

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/ms-ruang')
            ->assertOk()
            ->assertSee('Classrooms');

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/list-cp')
            ->assertOk()
            ->assertSee('Institution Contact Persons');

        // Confirm zero @php directives exist anywhere in resources/views/.
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                File::get($file->getPathname()),
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }

    private function authenticateAs(UserRole $role): User
    {
        $user = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $user->assignRole($role->value);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        return $user;
    }
}
