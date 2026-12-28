<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\AcademicCalendars\AcademicCalendarResource;
use App\Filament\Academic\Resources\AcademicCalendars\Pages\ManageAcademicCalendars;
use App\Filament\Academic\Resources\Buildings\BuildingResource;
use App\Filament\Academic\Resources\Buildings\Pages\CreateBuilding;
use App\Filament\Academic\Resources\Buildings\Pages\EditBuilding;
use App\Filament\Academic\Resources\Buildings\Pages\ListBuildings;
use App\Filament\Academic\Resources\Buildings\Pages\ViewBuilding;
use App\Filament\Academic\Resources\CampusLocations\CampusLocationResource;
use App\Filament\Academic\Resources\CampusLocations\Pages\ManageCampusLocations;
use App\Filament\Academic\Resources\Departments\DepartmentResource;
use App\Filament\Academic\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Academic\Resources\Departments\Pages\EditDepartment;
use App\Filament\Academic\Resources\Departments\Pages\ListDepartments;
use App\Filament\Academic\Resources\Departments\Pages\ViewDepartment;
use App\Filament\Academic\Resources\EducationLevels\EducationLevelResource;
use App\Filament\Academic\Resources\EducationLevels\Pages\ManageEducationLevels;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAcademicCalendar;
use App\Models\Reference\RefBuilding;
use App\Models\Reference\RefCampusLocation;
use App\Models\Reference\RefDepartment;
use App\Models\Reference\RefEducationLevel;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\SpmbEducationReferenceSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comprehensive Feature & Livewire tests for the final 5 SIM Akademik (/academic)
 * Data Pelengkap > Perguruan Tinggi resources:
 * - Kalender Akademik (AcademicCalendarResource — ms-kalender, sort 12)
 * - Tingkat Pendidikan (EducationLevelResource — ms-tingkatpendidikan, sort 13)
 * - Jurusan (DepartmentResource — list-jurusan, sort 14)
 * - Gedung (BuildingResource — list-gedung, sort 15)
 * - Lokasi Kampus (CampusLocationResource — ms-kampus, sort 16)
 */
class AcademicCalendarAndCampusFacilitiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_registers_final_five_higher_education_resources_in_sidebar_order(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());

        $expectedHierarchy = [
            [EducationLevelResource::class, 13, 'Tingkat Pendidikan', 'ms-tingkatpendidikan'],
            [DepartmentResource::class, 14, 'Jurusan', 'list-jurusan'],
            [BuildingResource::class, 15, 'Gedung', 'list-gedung'],
            [CampusLocationResource::class, 16, 'Lokasi Kampus', 'ms-kampus'],
        ];

        foreach ($expectedHierarchy as [$resourceClass, $sort, $label, $slug]) {
            $this->assertSame('Data Pelengkap', $resourceClass::getNavigationGroup());
            $this->assertSame('Perguruan Tinggi', $resourceClass::getNavigationParentItem());
            $this->assertSame($sort, $resourceClass::getNavigationSort());
            $this->assertSame($label, $resourceClass::getNavigationLabel());
            $this->assertSame($slug, $resourceClass::getSlug());
        }

        // AcademicCalendarResource was relocated under Portal > Kegiatan (ActivityCluster).
        $this->assertSame(\App\Filament\Academic\Clusters\ActivityCluster::class, AcademicCalendarResource::getCluster());
        $this->assertSame(2, AcademicCalendarResource::getNavigationSort());
        $this->assertSame('Kalender Akademik', AcademicCalendarResource::getNavigationLabel());
        $this->assertSame('ms-kalender', AcademicCalendarResource::getSlug());

        // Confirm all 5 resource index routes return HTTP 200.
        $this->actingAs($superAdmin)->get('/academic/activities/ms-kalender')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-tingkatpendidikan')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/list-jurusan')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/list-gedung')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-kampus')->assertOk();

        // Confirm RoleMenuAccessService discovers all 5 new resources under /academic.
        $academicMenuClasses = collect(app(RoleMenuAccessService::class)->discoverPanelMenus('academic'))
            ->pluck('entity_class')
            ->filter()
            ->all();

        $this->assertContains(AcademicCalendarResource::class, $academicMenuClasses);
        $this->assertContains(EducationLevelResource::class, $academicMenuClasses);
        $this->assertContains(DepartmentResource::class, $academicMenuClasses);
        $this->assertContains(BuildingResource::class, $academicMenuClasses);
        $this->assertContains(CampusLocationResource::class, $academicMenuClasses);
    }

    public function test_seeders_populate_education_levels_campus_locations_buildings_departments_and_calendars_idempotently(): void
    {
        $expectedCodes = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'D4', 'S1', 'Prof', 'S2', 'MTr', 'Sp-1', 'S3', 'DTr', 'Sp-2'];

        $this->assertSame(15, RefEducationLevel::query()->count());
        $this->assertSame(
            $expectedCodes,
            RefEducationLevel::query()->orderBy('sort_order')->pluck('code')->all(),
        );

        $this->assertDatabaseHas('ref_education_levels', [
            'code' => 'S1',
            'is_higher_education' => true,
            'is_postgraduate' => false,
            'is_rpl_eligible' => true,
        ]);
        $this->assertDatabaseHas('ref_education_levels', [
            'code' => 'S2',
            'is_higher_education' => true,
            'is_postgraduate' => true,
            'is_rpl_eligible' => true,
        ]);
        $this->assertDatabaseHas('ref_campus_locations', ['code' => 'KMP-01', 'name' => 'Kampus Utama']);
        $this->assertDatabaseHas('ref_buildings', ['code' => 'GD-A', 'name' => 'Gedung Rektorat dan Administrasi']);
        $this->assertDatabaseHas('ref_departments', ['code' => 'JUR-TI', 'name' => 'Jurusan Teknologi Informasi']);
        $this->assertGreaterThanOrEqual(5, RefAcademicCalendar::query()->count());

        $counts = [
            'levels' => RefEducationLevel::query()->count(),
            'locations' => RefCampusLocation::query()->count(),
            'buildings' => RefBuilding::query()->count(),
            'departments' => RefDepartment::query()->count(),
            'calendars' => RefAcademicCalendar::query()->count(),
        ];

        // Re-running seeders must remain strictly idempotent.
        $this->seed(ReferenceSeeder::class);
        $this->seed(SpmbEducationReferenceSeeder::class);

        $this->assertSame($counts['levels'], RefEducationLevel::query()->count());
        $this->assertSame($counts['locations'], RefCampusLocation::query()->count());
        $this->assertSame($counts['buildings'], RefBuilding::query()->count());
        $this->assertSame($counts['departments'], RefDepartment::query()->count());
        $this->assertSame($counts['calendars'], RefAcademicCalendar::query()->count());
    }

    public function test_academic_calendar_resource_period_filter_and_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $period20261 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $period20252 = AcademicPeriod::query()->where('code', '20252')->firstOrFail();
        $activityWorkshop = RefAcademicActivity::query()->where('code', '03')->firstOrFail();

        $calendar20261 = RefAcademicCalendar::query()
            ->where('ref_academic_period_id', $period20261->getKey())
            ->firstOrFail();
        $calendar20252 = RefAcademicCalendar::query()
            ->where('ref_academic_period_id', $period20252->getKey())
            ->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(AcademicCalendarResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Kalender Akademik')
            ->assertSee('Periode Akademik')
            ->assertSee('Jenis Kegiatan')
            ->assertSee('Keterangan')
            ->assertSee('Perkuliahan');

        $livewire = Livewire::test(ManageAcademicCalendars::class)
            ->assertOk()
            ->filterTable('ref_academic_period_id', (string) $period20261->getKey())
            ->assertCanSeeTableRecords([$calendar20261])
            ->assertCanNotSeeTableRecords([$calendar20252])
            ->resetTableFilters();

        $livewire->callAction(CreateAction::class, data: [
            'ref_academic_period_id' => $period20261->getKey(),
            'ref_academic_activity_id' => $activityWorkshop->getKey(),
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-07',
            'description' => 'Workshop Kurikulum OBE Fakultas',
            'is_holiday' => false,
        ])->assertHasNoActionErrors();

        $created = RefAcademicCalendar::query()
            ->where('description', 'Workshop Kurikulum OBE Fakultas')
            ->firstOrFail();
        $this->assertSame('2026-10-05', $created->start_date->format('Y-m-d'));
        $this->assertSame('2026-10-07', $created->end_date->format('Y-m-d'));

        $livewire->callTableAction(EditAction::class, $created, data: [
            'ref_academic_period_id' => $period20261->getKey(),
            'ref_academic_activity_id' => $activityWorkshop->getKey(),
            'start_date' => '2026-10-06',
            'end_date' => '2026-10-08',
            'description' => 'Workshop Kurikulum OBE Terpadu',
            'is_holiday' => true,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Workshop Kurikulum OBE Terpadu', $created->description);
        $this->assertTrue($created->is_holiday);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_academic_calendars', ['id' => $created->getKey()]);
    }

    public function test_education_level_resource_sort_order_and_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(EducationLevelResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Tingkat Pendidikan')
            ->assertSee('Jenjang')
            ->assertSee('Nama Jenjang Pendidikan')
            ->assertSee('Nama Jenjang Pendidikan (EN)')
            ->assertSee('Urutan Jenjang Pendidikan')
            ->assertSee('Perguruan Tinggi?')
            ->assertSee('Pasca Sarjana?')
            ->assertSee('Jenjang RPL?')
            ->assertSee('Strata 1');

        $livewire = Livewire::test(ManageEducationLevels::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'Non-Deg',
                'name' => 'Program Non-Gelar',
                'name_en' => 'Non-Degree Program',
                'sort_order' => 16,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefEducationLevel::query()->where('code', 'Non-Deg')->firstOrFail();
        $this->assertSame(16, $created->sort_order);
        $this->assertTrue($created->is_higher_education);
        $this->assertFalse($created->is_postgraduate);
        $this->assertTrue($created->is_rpl_eligible);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'Non-Deg',
            'name' => 'Program Sertifikasi Non-Gelar',
            'name_en' => 'Non-Degree Certification',
            'sort_order' => 17,
            'is_higher_education' => true,
            'is_postgraduate' => true,
            'is_rpl_eligible' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Program Sertifikasi Non-Gelar', $created->name);
        $this->assertSame(17, $created->sort_order);
        $this->assertTrue($created->is_postgraduate);
        $this->assertFalse($created->is_rpl_eligible);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_education_levels', ['id' => $created->getKey()]);
    }

    public function test_department_resource_faculty_filter_and_full_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $fti = Faculty::query()->where('code', 'FTI')->firstOrFail();
        $feb = Faculty::query()->where('code', 'FEB')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $jurTi = RefDepartment::query()->where('code', 'JUR-TI')->firstOrFail();
        $jurMb = RefDepartment::query()->where('code', 'JUR-MB')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(DepartmentResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Jurusan')
            ->assertSee('Fakultas')
            ->assertSee('Kode')
            ->assertSee('Nama Jurusan')
            ->assertSee('Nama Singkat')
            ->assertSee('Alamat')
            ->assertSee('No. Telepon')
            ->assertSee('Aktif?');

        Livewire::test(ListDepartments::class)
            ->assertOk()
            ->filterTable('ref_faculty_id', (string) $fti->getKey())
            ->assertCanSeeTableRecords([$jurTi])
            ->assertCanNotSeeTableRecords([$jurMb])
            ->resetTableFilters();

        Livewire::test(CreateDepartment::class)
            ->assertOk()
            ->assertSee('Detail Jurusan')
            ->assertSee('Pejabat Jurusan')
            ->fillForm([
                'ref_faculty_id' => $fti->getKey(),
                'code' => 'JUR-SI',
                'name' => 'Jurusan Sistem Informasi',
                'name_en' => 'Department of Information Systems',
                'short_name' => 'JSI',
                'address' => 'Gedung B Lantai 3, Kampus Utama',
                'phone' => '(021) 555-0142',
                'established_period_id' => $period->getKey(),
                'establishment_permit_number' => 'SK/FTI/2026/022',
                'establishment_permit_date' => '2026-02-15',
                'is_active' => true,
                'head_of_department_name' => 'Dr. Bambang Pamungkas, M.Kom.',
                'secretary_of_department_name' => 'Dewi Lestari, M.T.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = RefDepartment::query()->where('code', 'JUR-SI')->firstOrFail();
        $this->assertSame('Department of Information Systems', $created->name_en);
        $this->assertSame('Dr. Bambang Pamungkas, M.Kom.', $created->head_of_department_name);

        Livewire::test(ViewDepartment::class, ['record' => $created->getKey()])
            ->assertOk()
            ->assertSee('Jurusan Sistem Informasi')
            ->assertSee('Dr. Bambang Pamungkas, M.Kom.')
            ->assertSee('Dewi Lestari, M.T.');

        Livewire::test(EditDepartment::class, ['record' => $created->getKey()])
            ->assertOk()
            ->fillForm([
                'ref_faculty_id' => $feb->getKey(),
                'name' => 'Jurusan Sistem Informasi Bisnis',
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame($feb->getKey(), $created->ref_faculty_id);
        $this->assertSame('Jurusan Sistem Informasi Bisnis', $created->name);
        $this->assertFalse($created->is_active);

        Livewire::test(ListDepartments::class)
            ->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_departments', ['id' => $created->getKey()]);
    }

    public function test_building_and_campus_location_resources_filter_and_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $mainCampus = RefCampusLocation::query()->where('code', 'KMP-01')->firstOrFail();
        $eastCampus = RefCampusLocation::query()->where('code', 'KMP-02')->firstOrFail();
        $buildingA = RefBuilding::query()->where('code', 'GD-A')->firstOrFail();
        $buildingC = RefBuilding::query()->where('code', 'GD-C')->firstOrFail();

        // 1. Campus Location (Lokasi Kampus / ms-kampus) modal CRUD.
        $this->actingAs($superAdmin)
            ->get(CampusLocationResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Lokasi Kampus')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('Alamat')
            ->assertSee('Telepon')
            ->assertSee('Kampus Utama');

        $locationLivewire = Livewire::test(ManageCampusLocations::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'KMP-03',
                'name' => 'Kampus Selatan',
                'address' => 'Jl. Inovasi Selatan No. 10',
                'phone' => '(021) 555-0300',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $southCampus = RefCampusLocation::query()->where('code', 'KMP-03')->firstOrFail();

        $locationLivewire->callTableAction(EditAction::class, $southCampus, data: [
            'code' => 'KMP-03',
            'name' => 'Kampus Selatan Terpadu',
            'address' => 'Jl. Inovasi Selatan No. 12',
            'phone' => '(021) 555-0301',
            'is_active' => true,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Kampus Selatan Terpadu', $southCampus->fresh()->name);

        // 2. Building (Gedung Kampus / list-gedung) filter + Create/View/Edit/Delete.
        $this->actingAs($superAdmin)
            ->get(BuildingResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Gedung Kampus')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('Lokasi Kampus')
            ->assertSee('Telepon')
            ->assertSee('Jml. Lantai')
            ->assertSee('Jml. Ruang');

        Livewire::test(ListBuildings::class)
            ->assertOk()
            ->filterTable('ref_campus_location_id', (string) $mainCampus->getKey())
            ->assertCanSeeTableRecords([$buildingA])
            ->assertCanNotSeeTableRecords([$buildingC])
            ->filterTable('ref_campus_location_id', (string) $eastCampus->getKey())
            ->assertCanSeeTableRecords([$buildingC])
            ->assertCanNotSeeTableRecords([$buildingA])
            ->resetTableFilters();

        Livewire::test(CreateBuilding::class)
            ->assertOk()
            ->assertSee('Detail Gedung Kampus')
            ->fillForm([
                'code' => 'GD-D',
                'name' => 'Gedung Laboratorium Terpadu',
                'ref_campus_location_id' => $southCampus->getKey(),
                'address' => 'Blok D, Jl. Inovasi Selatan No. 12',
                'phone' => '(021) 555-0305',
                'floors_count' => 6,
                'rooms_count' => 42,
                'latitude' => '-7.2654321',
                'longitude' => '112.7612345',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $buildingD = RefBuilding::query()->where('code', 'GD-D')->firstOrFail();
        $this->assertSame(6, $buildingD->floors_count);
        $this->assertSame(42, $buildingD->rooms_count);
        $this->assertSame('-7.2654321', $buildingD->latitude);

        Livewire::test(ViewBuilding::class, ['record' => $buildingD->getKey()])
            ->assertOk()
            ->assertSee('Gedung Laboratorium Terpadu')
            ->assertSee('Kampus Selatan Terpadu')
            ->assertSee('-7.2654321')
            ->assertSee('112.7612345');

        Livewire::test(EditBuilding::class, ['record' => $buildingD->getKey()])
            ->assertOk()
            ->fillForm([
                'floors_count' => 7,
                'rooms_count' => 48,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $buildingD->refresh();
        $this->assertSame(7, $buildingD->floors_count);
        $this->assertSame(48, $buildingD->rooms_count);

        Livewire::test(ListBuildings::class)
            ->callTableAction(DeleteAction::class, $buildingD)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_buildings', ['id' => $buildingD->getKey()]);

        $locationLivewire->callTableAction(DeleteAction::class, $southCampus)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_campus_locations', ['id' => $southCampus->getKey()]);
    }

    public function test_english_locale_rendering_and_zero_php_directives_in_blade_views(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $superAdmin->update(['locale' => 'en']);

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/activities/ms-kalender')
            ->assertOk()
            ->assertSee('Academic Calendar');

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/ms-tingkatpendidikan')
            ->assertOk()
            ->assertSee('Education Levels');

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/list-jurusan')
            ->assertOk()
            ->assertSee('Departments');

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/list-gedung')
            ->assertOk()
            ->assertSee('Campus Buildings');

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/ms-kampus')
            ->assertOk()
            ->assertSee('Campus Locations');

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
