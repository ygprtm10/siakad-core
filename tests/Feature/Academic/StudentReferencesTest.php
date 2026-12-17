<?php

namespace Tests\Feature\Academic;

use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Clusters\StudentReference\Resources\ResidenceTypes\Pages\ManageResidenceTypes;
use App\Filament\Academic\Clusters\StudentReference\Resources\ResidenceTypes\ResidenceTypeResource;
use App\Filament\Academic\Clusters\StudentReference\Resources\SpecialNeeds\Pages\ManageSpecialNeeds;
use App\Filament\Academic\Clusters\StudentReference\Resources\SpecialNeeds\SpecialNeedResource;
use App\Filament\Academic\Clusters\StudentReference\Resources\StudentStatuses\Pages\ManageStudentStatuses;
use App\Filament\Academic\Clusters\StudentReference\Resources\StudentStatuses\StudentStatusResource;
use App\Filament\Academic\Clusters\StudentReference\Resources\Transportations\Pages\ManageTransportations;
use App\Filament\Academic\Clusters\StudentReference\Resources\Transportations\TransportationResource;
use App\Filament\Academic\Clusters\StudentReferenceCluster;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudent;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefResidenceType;
use App\Models\Reference\RefSpecialNeed;
use App\Models\Reference\RefStudentStatus;
use App\Models\Reference\RefTransportation;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StudentReferenceSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SIM Akademik (/academic) Data Pelengkap > Mahasiswa:
 * 1. Status Mahasiswa (StudentStatusResource — ms-statusmhs, ref_student_statuses)
 * 2. Jenis Tinggal (ResidenceTypeResource — ms-jenistinggal, ref_residence_types)
 * 3. Transportasi (TransportationResource — ms-transport, ref_transportations)
 * 4. Kebutuhan Khusus (SpecialNeedResource — ms-kebutuhankhusus, ref_special_needs, read-only)
 */
class StudentReferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_registers_student_reference_cluster_and_four_resources_in_sevima_order(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());

        // Confirm cluster metadata under Data Pelengkap (sort 4, right after Biodata).
        $this->assertSame('Data Pelengkap', StudentReferenceCluster::getNavigationGroup());
        $this->assertSame(4, StudentReferenceCluster::getNavigationSort());
        $this->assertSame('Mahasiswa', StudentReferenceCluster::getNavigationLabel());
        $this->assertSame('Mahasiswa', StudentReferenceCluster::getClusterBreadcrumb());

        $expectedResources = [
            [StudentStatusResource::class, 1, 'Status Mahasiswa', 'ms-statusmhs'],
            [ResidenceTypeResource::class, 2, 'Jenis Tinggal', 'ms-jenistinggal'],
            [TransportationResource::class, 3, 'Transportasi', 'ms-transport'],
            [SpecialNeedResource::class, 4, 'Kebutuhan Khusus', 'ms-kebutuhankhusus'],
        ];

        foreach ($expectedResources as [$resourceClass, $sort, $label, $slug]) {
            $this->assertSame(StudentReferenceCluster::class, $resourceClass::getCluster());
            $this->assertSame($sort, $resourceClass::getNavigationSort());
            $this->assertSame($label, $resourceClass::getNavigationLabel());
            $this->assertSame($slug, $resourceClass::getSlug());

            $this->actingAs($academicAdmin)
                ->get($resourceClass::getUrl('index', panel: 'academic'))
                ->assertOk();
        }

        // Confirm cluster root redirects cleanly to first sub-resource (Status Mahasiswa).
        $this->actingAs($academicAdmin)
            ->get(StudentReferenceCluster::getUrl(panel: 'academic'))
            ->assertRedirect(StudentStatusResource::getUrl('index', panel: 'academic'));

        // Confirm RoleMenuAccessService discovers all 4 resources under /academic.
        $academicMenuClasses = collect(app(RoleMenuAccessService::class)->discoverPanelMenus('academic'))
            ->pluck('entity_class')
            ->filter()
            ->all();

        foreach ($expectedResources as [$resourceClass]) {
            $this->assertContains($resourceClass, $academicMenuClasses);
        }

        // Confirm bilingual English labels.
        App::setLocale('en');
        $this->assertSame('Data Pelengkap', StudentReferenceCluster::getNavigationGroup());
        $this->assertSame('Students', StudentReferenceCluster::getNavigationLabel());
        $this->assertSame('Student Statuses', StudentStatusResource::getNavigationLabel());
        $this->assertSame('Residence Types', ResidenceTypeResource::getNavigationLabel());
        $this->assertSame('Transportations', TransportationResource::getNavigationLabel());
        $this->assertSame('Special Needs', SpecialNeedResource::getNavigationLabel());
    }

    public function test_student_reference_seeder_is_idempotent_and_preserves_existing_student_columns(): void
    {
        // Confirm existing academic_students columns remain intact.
        foreach (['status_code', 'residence_status', 'transportation', 'special_needs'] as $column) {
            $this->assertTrue(Schema::hasColumn('academic_students', $column));
        }

        // 17 Student Status rows (14 visible SEVIMA rows + 3 legend codes).
        $this->assertSame(17, RefStudentStatus::query()->count());
        foreach ([
            ['code' => 'A', 'name' => 'Aktif', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => true, 'is_system' => true],
            ['code' => 'C', 'name' => 'Cuti', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'D', 'name' => 'Drop Out / Dikeluarkan', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'F', 'name' => 'Alih Fungsi', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => false],
            ['code' => 'G', 'name' => 'Sedang Double Degree', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => true, 'is_system' => true],
            ['code' => 'H', 'name' => 'Hilang', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'K', 'name' => 'Mengundurkan Diri / Keluar', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'KM', 'name' => 'Kampus Merdeka', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => true, 'is_system' => true],
            ['code' => 'L', 'name' => 'Lulus', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'LL', 'name' => 'Lainnya', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'M', 'name' => 'Mutasi', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => false],
            ['code' => 'N', 'name' => 'Non Aktif', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'P', 'name' => 'Putus Studi', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'PN', 'name' => 'Pensiun', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => false],
            ['code' => 'T', 'name' => 'Transfer', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'U', 'name' => 'Menunggu Ukom', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'W', 'name' => 'Wafat', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
        ] as $row) {
            $this->assertDatabaseHas('ref_student_statuses', $row);
        }

        // 4 Residence Type rows.
        $this->assertSame(4, RefResidenceType::query()->count());
        foreach ([
            ['code' => '0', 'name' => 'asrama'],
            ['code' => '1', 'name' => 'Kos'],
            ['code' => '2', 'name' => 'Rumah Orang Tua'],
            ['code' => '3', 'name' => 'Ikut keluarga'],
        ] as $row) {
            $this->assertDatabaseHas('ref_residence_types', $row);
        }

        // 4 Transportation rows.
        $this->assertSame(4, RefTransportation::query()->count());
        foreach ([
            ['code' => '0', 'name' => 'kendaraan umum'],
            ['code' => '1', 'name' => 'Sepeda'],
            ['code' => '2', 'name' => 'Motor'],
            ['code' => '3', 'name' => 'Mobil'],
        ] as $row) {
            $this->assertDatabaseHas('ref_transportations', $row);
        }

        // 16 PDDikti Special Need rows.
        $this->assertSame(16, RefSpecialNeed::query()->count());
        foreach ([
            ['code' => 'A', 'name' => 'Tuna Netra'],
            ['code' => 'B', 'name' => 'Tuna Rungu'],
            ['code' => 'C', 'name' => 'Tuna Grahita Ringan'],
            ['code' => 'C1', 'name' => 'Tuna Grahita Sedang'],
            ['code' => 'D', 'name' => 'Tuna Daksa Ringan'],
            ['code' => 'D1', 'name' => 'Tuna Daksa Sedang'],
            ['code' => 'E', 'name' => 'Tuna Laras'],
            ['code' => 'F', 'name' => 'Tuna Wicara'],
            ['code' => 'H', 'name' => 'Hiperaktif'],
            ['code' => 'I', 'name' => 'Cerdas Istimewa'],
            ['code' => 'J', 'name' => 'Bakat Istimewa'],
            ['code' => 'K', 'name' => 'Kesulitan Belajar'],
            ['code' => 'N', 'name' => 'Narkoba'],
            ['code' => 'O', 'name' => 'Indigo'],
            ['code' => 'P', 'name' => 'Down Syndrome'],
            ['code' => 'Q', 'name' => 'Autis'],
        ] as $row) {
            $this->assertDatabaseHas('ref_special_needs', $row);
        }

        // Re-running seeder remains idempotent with zero duplicates.
        $this->seed(StudentReferenceSeeder::class);

        $this->assertSame(17, RefStudentStatus::query()->count());
        $this->assertSame(4, RefResidenceType::query()->count());
        $this->assertSame(4, RefTransportation::query()->count());
        $this->assertSame(16, RefSpecialNeed::query()->count());
    }

    public function test_student_status_resource_protects_system_rows_from_deletion_while_allowing_edits_and_non_system_deletes(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $activeStatus = RefStudentStatus::query()->where('code', 'A')->firstOrFail();
        $alihFungsi = RefStudentStatus::query()->where('code', 'F')->firstOrFail();
        $mutasi = RefStudentStatus::query()->where('code', 'M')->firstOrFail();
        $pensiun = RefStudentStatus::query()->where('code', 'PN')->firstOrFail();

        $this->actingAs($academicAdmin)
            ->get(StudentStatusResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Status Mahasiswa')
            ->assertSee('Kode')
            ->assertSee('Nama Status Mahasiswa')
            ->assertSee('Diajukan Mahasiswa')
            ->assertSee('Aktif')
            ->assertSee('Kuliah');

        // Reject duplicate code on create.
        Livewire::test(ManageStudentStatuses::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'A',
                'name' => 'Duplicate Aktif',
                'can_be_requested' => false,
                'is_active' => true,
                'is_attending_lecture' => true,
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageStudentStatuses::class)
            ->assertOk()
            // System row A: editable, delete hidden.
            ->assertTableActionVisible(EditAction::class, $activeStatus)
            ->assertTableActionHidden(DeleteAction::class, $activeStatus)
            // Non-system rows F, M, PN: both edit and delete visible.
            ->assertTableActionVisible(EditAction::class, $alihFungsi)
            ->assertTableActionVisible(DeleteAction::class, $alihFungsi)
            ->assertTableActionVisible(DeleteAction::class, $mutasi)
            ->assertTableActionVisible(DeleteAction::class, $pensiun);

        // Editing protected system row succeeds while preserving its locked code.
        $livewire->callTableAction(EditAction::class, $activeStatus, data: [
            'name' => 'Aktif Kuliah',
            'can_be_requested' => true,
            'is_active' => true,
            'is_attending_lecture' => true,
        ])->assertHasNoTableActionErrors();

        $activeStatus->refresh();
        $this->assertSame('A', $activeStatus->code);
        $this->assertSame('Aktif Kuliah', $activeStatus->name);
        $this->assertTrue($activeStatus->can_be_requested);
        $this->assertTrue($activeStatus->is_system);

        // Policy and Eloquent deleting guard both prevent deleting system rows.
        $this->assertFalse($academicAdmin->can('delete', $activeStatus));
        $this->assertFalse($activeStatus->delete());
        $this->assertDatabaseHas('ref_student_statuses', ['code' => 'A']);

        // Non-system rows (F, M, PN) can be deleted cleanly via DeleteAction.
        foreach ([$alihFungsi, $mutasi, $pensiun] as $deletable) {
            $this->assertTrue($academicAdmin->can('delete', $deletable));
            $livewire->callTableAction(DeleteAction::class, $deletable)
                ->assertHasNoTableActionErrors();
            $this->assertDatabaseMissing('ref_student_statuses', ['id' => $deletable->getKey()]);
        }

        // Creating a brand-new custom status code works and can be deleted.
        $livewire->callAction(CreateAction::class, data: [
            'code' => 'mb',
            'name' => 'Magang Berdampak',
            'can_be_requested' => true,
            'is_active' => true,
            'is_attending_lecture' => true,
        ])->assertHasNoActionErrors();

        $custom = RefStudentStatus::query()->where('code', 'MB')->firstOrFail();
        $this->assertFalse($custom->is_system);
        $this->assertTrue($custom->can_be_requested);
    }

    public function test_residence_type_resource_supports_crud_and_blocks_duplicate_codes(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);

        $this->actingAs($academicAdmin)
            ->get(ResidenceTypeResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Jenis Tinggal')
            ->assertSee('Kode')
            ->assertSee('Nama Jenis Tinggal')
            ->assertSee('asrama')
            ->assertSee('Rumah Orang Tua');

        Livewire::test(ManageResidenceTypes::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '1',
                'name' => 'Duplicate Kos',
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageResidenceTypes::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '4',
                'name' => 'Kontrakan',
            ])
            ->assertHasNoActionErrors();

        $created = RefResidenceType::query()->where('code', '4')->firstOrFail();
        $this->assertSame('Kontrakan', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '4',
            'name' => 'Rumah Kontrakan',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Rumah Kontrakan', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_residence_types', ['id' => $created->getKey()]);
    }

    public function test_transportation_resource_supports_crud_and_blocks_duplicate_codes(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);

        $this->actingAs($academicAdmin)
            ->get(TransportationResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Transportasi')
            ->assertSee('Kode')
            ->assertSee('Nama Transportasi')
            ->assertSee('kendaraan umum')
            ->assertSee('Mobil');

        Livewire::test(ManageTransportations::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '2',
                'name' => 'Duplicate Motor',
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageTransportations::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '4',
                'name' => 'Jalan Kaki',
            ])
            ->assertHasNoActionErrors();

        $created = RefTransportation::query()->where('code', '4')->firstOrFail();
        $this->assertSame('Jalan Kaki', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '4',
            'name' => 'Berjalan Kaki',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Berjalan Kaki', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_transportations', ['id' => $created->getKey()]);
    }

    public function test_special_need_resource_is_strictly_read_only_with_pddikti_callout_and_no_actions(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $tunaNetra = RefSpecialNeed::query()->where('code', 'A')->firstOrFail();
        $autis = RefSpecialNeed::query()->where('code', 'Q')->firstOrFail();

        // Resource & Policy strictly block create, edit, and delete.
        $this->assertFalse(SpecialNeedResource::canCreate());
        $this->assertFalse(SpecialNeedResource::canEdit($tunaNetra));
        $this->assertFalse(SpecialNeedResource::canDelete($tunaNetra));
        $this->assertFalse(SpecialNeedResource::canDeleteAny());
        $this->assertFalse($academicAdmin->can('create', RefSpecialNeed::class));
        $this->assertFalse($academicAdmin->can('update', $tunaNetra));
        $this->assertFalse($academicAdmin->can('delete', $tunaNetra));

        $this->actingAs($academicAdmin)
            ->get(SpecialNeedResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Kebutuhan Khusus')
            ->assertSee('PDDikti / Neo Feeder')
            ->assertSee('Tuna Netra')
            ->assertSee('Autis')
            ->assertDontSee('Tambah');

        Livewire::test(ManageSpecialNeeds::class)
            ->assertOk()
            ->assertActionDoesNotExist(CreateAction::class)
            ->assertTableActionDoesNotExist(EditAction::class)
            ->assertTableActionDoesNotExist(DeleteAction::class)
            ->assertTableColumnExists('code')
            ->assertTableColumnExists('name')
            ->searchTable('Autis')
            ->assertCanSeeTableRecords([$autis])
            ->assertCanNotSeeTableRecords([$tunaNetra]);
    }

    public function test_student_resource_loads_dynamic_reference_options_without_breaking_existing_student_records(): void
    {
        $this->authenticateAs(UserRole::SuperAdmin);

        // Add new dynamic reference entries and confirm StudentResource options pick them up immediately.
        RefResidenceType::query()->create(['code' => '9', 'name' => 'Apartemen']);
        RefTransportation::query()->create(['code' => '9', 'name' => 'Kereta Commuter']);

        $statusOptions = StudentResource::studentStatusOptions();
        $residenceOptions = StudentResource::residenceTypeOptions();
        $transportationOptions = StudentResource::transportationOptions();
        $specialNeedOptions = StudentResource::specialNeedOptions();

        $this->assertArrayHasKey('A', $statusOptions);
        $this->assertSame('A - Aktif', $statusOptions['A']);
        $this->assertArrayHasKey('Kos', $residenceOptions);
        $this->assertArrayHasKey('Apartemen', $residenceOptions);
        $this->assertArrayHasKey('Motor', $transportationOptions);
        $this->assertArrayHasKey('Kereta Commuter', $transportationOptions);
        $this->assertArrayHasKey('Tuna Netra', $specialNeedOptions);
        $this->assertArrayHasKey('Tidak Ada', $specialNeedOptions);

        // Create a student carrying existing/legacy string values and verify EditStudent loads and updates cleanly.
        $program = StudyProgram::query()->withoutUnitScope()->firstOrFail();
        $period = AcademicPeriod::query()->firstOrFail();
        $studentUser = User::factory()->create([
            'username' => '2026REF0001',
            'email' => '2026ref0001@student.siakad.test',
            'is_active' => true,
        ]);

        $student = Student::query()->create([
            'user_id' => $studentUser->getKey(),
            'study_program_id' => $program->getKey(),
            'entry_period_id' => $period->getKey(),
            'nim' => '2026REF0001',
            'full_name' => 'Mahasiswa Referensi',
            'status_code' => StudentStatusCode::Active->value,
            'residence_status' => 'Bersama Orang Tua',
            'transportation' => 'Sepeda Motor',
            'special_needs' => 'Tidak Ada',
        ]);

        // Existing student with legacy values loads and saves cleanly, and can switch to dynamic ref values.
        Livewire::test(EditStudent::class, ['record' => $student->getRouteKey()])
            ->assertOk()
            ->call('save')
            ->assertHasNoFormErrors()
            ->fillForm([
                'status_code' => StudentStatusCode::Leave->value,
                'residence_status' => 'Apartemen',
                'transportation' => 'Kereta Commuter',
                'special_needs' => 'Tuna Netra',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $student->refresh();
        $this->assertSame(StudentStatusCode::Leave, $student->status_code);
        $this->assertSame('Apartemen', $student->residence_status);
        $this->assertSame('Kereta Commuter', $student->transportation);
        $this->assertSame('Tuna Netra', $student->special_needs);
    }

    public function test_no_blade_templates_use_php_directives(): void
    {
        $viewsPath = resource_path('views');

        foreach (File::allFiles($viewsPath) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = File::get($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                $contents,
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }

    /**
     * Create and authenticate a test user with the specified role on the /academic panel.
     */
    private function authenticateAs(UserRole $role): User
    {
        $user = User::factory()->create([
            'name' => sprintf('Academic %s Tester', $role->name),
            'email' => sprintf('%s.%s@siakad.test', strtolower($role->name), uniqid()),
            'locale' => 'id',
            'is_active' => true,
        ]);
        $user->assignRole($role->value);

        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        return $user;
    }
}
