<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\BiodataReference\Resources\AlmamaterSizes\AlmamaterSizeResource;
use App\Filament\Academic\Clusters\BiodataReference\Resources\AlmamaterSizes\Pages\ManageAlmamaterSizes;
use App\Filament\Academic\Clusters\BiodataReference\Resources\Ethnicities\EthnicityResource;
use App\Filament\Academic\Clusters\BiodataReference\Resources\Ethnicities\Pages\ManageEthnicities;
use App\Filament\Academic\Clusters\BiodataReference\Resources\IncomeBrackets\IncomeBracketResource;
use App\Filament\Academic\Clusters\BiodataReference\Resources\IncomeBrackets\Pages\ManageIncomeBrackets;
use App\Filament\Academic\Clusters\BiodataReference\Resources\Occupations\OccupationResource;
use App\Filament\Academic\Clusters\BiodataReference\Resources\Occupations\Pages\ManageOccupations;
use App\Filament\Academic\Clusters\BiodataReference\Resources\Religions\Pages\ManageReligions;
use App\Filament\Academic\Clusters\BiodataReference\Resources\Religions\ReligionResource;
use App\Filament\Academic\Clusters\BiodataReferenceCluster;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\Pages\ManageReligionReferences;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\ReligionReferenceResource;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefEthnicity;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefInstitution;
use App\Models\Reference\RefInstitutionContact;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\Religion;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\BiodataReferenceSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\SpmbBiodataReferenceSeeder;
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
 * Feature and Livewire tests for SIM Akademik (/academic) Data Pelengkap > Biodata:
 * 1. Agama (ReligionResource — ms-agama, reusing shared ref_religions)
 * 2. Pekerjaan (OccupationResource — ms-pekerjaan, reusing ref_occupations)
 * 3. Penghasilan (IncomeBracketResource — ms-penghasilan, reusing ref_income_brackets)
 * 4. Suku (EthnicityResource — ms-suku, ref_ethnicities without code field)
 * 5. Jas Almamater (AlmamaterSizeResource — ms-almamater, reusing ref_almamater_sizes)
 */
class BiodataReferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_registers_biodata_cluster_and_five_resources_in_sevima_order(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());

        // Confirm cluster metadata under Data Pelengkap (sort 3, after Perkuliahan).
        $this->assertSame('Data Pelengkap', BiodataReferenceCluster::getNavigationGroup());
        $this->assertSame(3, BiodataReferenceCluster::getNavigationSort());
        $this->assertSame('Biodata', BiodataReferenceCluster::getNavigationLabel());
        $this->assertSame('Biodata', BiodataReferenceCluster::getClusterBreadcrumb());

        $expectedResources = [
            [ReligionResource::class, 1, 'Agama', 'ms-agama'],
            [OccupationResource::class, 2, 'Pekerjaan', 'ms-pekerjaan'],
            [IncomeBracketResource::class, 3, 'Penghasilan', 'ms-penghasilan'],
            [EthnicityResource::class, 4, 'Suku', 'ms-suku'],
            [AlmamaterSizeResource::class, 5, 'Jas Almamater', 'ms-almamater'],
        ];

        foreach ($expectedResources as [$resourceClass, $sort, $label, $slug]) {
            $this->assertSame(BiodataReferenceCluster::class, $resourceClass::getCluster());
            $this->assertSame($sort, $resourceClass::getNavigationSort());
            $this->assertSame($label, $resourceClass::getNavigationLabel());
            $this->assertSame($slug, $resourceClass::getSlug());

            $this->actingAs($academicAdmin)
                ->get($resourceClass::getUrl('index', panel: 'academic'))
                ->assertOk();
        }

        // Confirm cluster root redirects cleanly to first sub-resource (Agama).
        $this->actingAs($academicAdmin)
            ->get(BiodataReferenceCluster::getUrl(panel: 'academic'))
            ->assertRedirect(ReligionResource::getUrl('index', panel: 'academic'));

        // Confirm RoleMenuAccessService discovers all 5 resources under /academic.
        $academicMenuClasses = collect(app(RoleMenuAccessService::class)->discoverPanelMenus('academic'))
            ->pluck('entity_class')
            ->filter()
            ->all();

        foreach ($expectedResources as [$resourceClass]) {
            $this->assertContains($resourceClass, $academicMenuClasses);
        }

        // Confirm bilingual English labels.
        App::setLocale('en');
        $this->assertSame('Data Pelengkap', BiodataReferenceCluster::getNavigationGroup());
        $this->assertSame('Biodata', BiodataReferenceCluster::getNavigationLabel());
        $this->assertSame('Religions', ReligionResource::getNavigationLabel());
        $this->assertSame('Occupations', OccupationResource::getNavigationLabel());
        $this->assertSame('Income Brackets', IncomeBracketResource::getNavigationLabel());
        $this->assertSame('Ethnicities', EthnicityResource::getNavigationLabel());
        $this->assertSame('Almamater Sizes', AlmamaterSizeResource::getNavigationLabel());
    }

    public function test_biodata_reference_seeder_is_idempotent_and_preserves_existing_schema(): void
    {
        // Existing academic_students.ethnicity string column remains intact.
        $this->assertTrue(Schema::hasColumn('academic_students', 'ethnicity'));

        // Religions (reusing ref_religions with synced code and feeder_code).
        $this->assertSame(7, Religion::query()->count());
        foreach ([
            ['code' => '1', 'feeder_code' => '1', 'name' => 'Islam'],
            ['code' => '2', 'feeder_code' => '2', 'name' => 'Kristen'],
            ['code' => '3', 'feeder_code' => '3', 'name' => 'Katolik'],
            ['code' => '4', 'feeder_code' => '4', 'name' => 'Hindu'],
            ['code' => '5', 'feeder_code' => '5', 'name' => 'Budha'],
            ['code' => '6', 'feeder_code' => '6', 'name' => 'Konghucu'],
            ['code' => '7', 'feeder_code' => '7', 'name' => 'Lain-lain'],
        ] as $row) {
            $this->assertDatabaseHas('ref_religions', $row);
        }

        // Occupations (10 primary SEVIMA rows present without duplicating SPMB's 23 rows).
        $this->assertSame(23, RefOccupation::query()->count());
        foreach ([
            ['code' => '0', 'name' => 'Tidak Bekerja'],
            ['code' => '1', 'name' => 'Bekerja'],
            ['code' => '2', 'name' => 'Ibu Rumah Tangga'],
            ['code' => '3', 'name' => 'Belum Bekerja'],
            ['code' => '4', 'name' => 'PNS'],
            ['code' => '5', 'name' => 'BUMN'],
            ['code' => '6', 'name' => 'Pelajar'],
            ['code' => '7', 'name' => 'Wiraswasta'],
            ['code' => '8', 'name' => 'Guru'],
            ['code' => '9', 'name' => 'Dosen'],
        ] as $row) {
            $this->assertDatabaseHas('ref_occupations', $row);
        }

        // Income brackets (7 rows with KIP-K points intact).
        $this->assertSame(7, RefIncomeBracket::query()->count());
        foreach ([
            ['code' => '0', 'name' => '<1juta', 'kipk_points' => 0],
            ['code' => '1', 'name' => '1juta-2juta', 'kipk_points' => 1],
            ['code' => '2', 'name' => '2 juta - 3 juta', 'kipk_points' => 2],
            ['code' => '3', 'name' => '3juta-4juta', 'kipk_points' => 3],
            ['code' => '4', 'name' => '4juta-5juta', 'kipk_points' => 4],
            ['code' => '5', 'name' => '>5Juta', 'kipk_points' => 5],
            ['code' => '6', 'name' => 'Tanpa Penghasilan', 'kipk_points' => 0],
        ] as $row) {
            $this->assertDatabaseHas('ref_income_brackets', $row);
        }

        // Ethnicities (10 canonical rows).
        $this->assertSame(10, RefEthnicity::query()->count());
        foreach ([
            'Aba',
            'Akit',
            'Alor',
            'Amungme',
            'Apokayan',
            'Arfak',
            'Asmat',
            'Bajawa',
            'Balangan',
            'Balantak',
        ] as $ethnicity) {
            $this->assertDatabaseHas('ref_ethnicities', ['name' => $ethnicity]);
        }

        // Almamater sizes (8 rows).
        $this->assertSame(8, RefAlmamaterSize::query()->count());
        foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'XXXXL'] as $size) {
            $this->assertDatabaseHas('ref_almamater_sizes', ['code' => $size, 'name' => $size]);
        }

        // Re-running seeders remains strictly idempotent with zero duplicates.
        $this->seed(BiodataReferenceSeeder::class);
        $this->seed(ReferenceSeeder::class);
        $this->seed(SpmbBiodataReferenceSeeder::class);

        $this->assertSame(7, Religion::query()->count());
        $this->assertSame(23, RefOccupation::query()->count());
        $this->assertSame(7, RefIncomeBracket::query()->count());
        $this->assertSame(10, RefEthnicity::query()->count());
        $this->assertSame(8, RefAlmamaterSize::query()->count());
    }

    public function test_religion_resource_supports_modal_crud_and_rejects_duplicate_code(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);

        $this->actingAs($academicAdmin)
            ->get(ReligionResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Agama')
            ->assertSee('Kode')
            ->assertSee('Nama Agama')
            ->assertSee('Islam')
            ->assertSee('Lain-lain');

        Livewire::test(ManageReligions::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '1',
                'name' => 'Duplicate Islam',
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageReligions::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '8',
                'name' => 'Kepercayaan',
            ])
            ->assertHasNoActionErrors();

        $created = Religion::query()->where('code', '8')->firstOrFail();
        $this->assertSame('8', $created->feeder_code);
        $this->assertSame('Kepercayaan', $created->name);
        $this->assertTrue($created->is_active);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '8A',
            'name' => 'Kepercayaan Terhadap Tuhan YME',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('8A', $created->code);
        $this->assertSame('8A', $created->feeder_code);
        $this->assertSame('Kepercayaan Terhadap Tuhan YME', $created->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_religions', ['id' => $created->getKey()]);
    }

    public function test_occupation_resource_supports_search_modal_crud_and_rejects_duplicate_code(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $dosen = RefOccupation::query()->where('code', '9')->firstOrFail();
        $tidakBekerja = RefOccupation::query()->where('code', '0')->firstOrFail();

        $this->actingAs($academicAdmin)
            ->get(OccupationResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Pekerjaan')
            ->assertSee('Kode')
            ->assertSee('Nama Pekerjaan')
            ->assertSee('Tidak Bekerja')
            ->assertSee('Dosen');

        Livewire::test(ManageOccupations::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '4',
                'name' => 'Duplicate PNS',
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageOccupations::class)
            ->assertOk()
            ->searchTable('Dosen')
            ->assertCanSeeTableRecords([$dosen])
            ->assertCanNotSeeTableRecords([$tidakBekerja])
            ->searchTable('')
            ->callAction(CreateAction::class, data: [
                'code' => '30',
                'name' => 'Peneliti',
            ])
            ->assertHasNoActionErrors();

        $created = RefOccupation::query()->where('code', '30')->firstOrFail();
        $this->assertSame('Peneliti', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '30',
            'name' => 'Peneliti Akademik',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Peneliti Akademik', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_occupations', ['id' => $created->getKey()]);
    }

    public function test_income_bracket_resource_supports_modal_crud_and_rejects_duplicate_code(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);

        $this->actingAs($academicAdmin)
            ->get(IncomeBracketResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Penghasilan')
            ->assertSee('Kode')
            ->assertSee('Nama Penghasilan')
            ->assertSee('1juta-2juta')
            ->assertSee('Tanpa Penghasilan');

        Livewire::test(ManageIncomeBrackets::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '1',
                'name' => 'Duplicate Bracket',
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageIncomeBrackets::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '7',
                'name' => '>10Juta',
            ])
            ->assertHasNoActionErrors();

        $created = RefIncomeBracket::query()->where('code', '7')->firstOrFail();
        $this->assertSame('>10Juta', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '7',
            'name' => 'Diatas 10 Juta',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Diatas 10 Juta', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_income_brackets', ['id' => $created->getKey()]);
    }

    public function test_ethnicity_resource_supports_search_modal_crud_without_code_field_and_rejects_duplicate_name(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);
        $asmat = RefEthnicity::query()->where('name', 'Asmat')->firstOrFail();
        $aba = RefEthnicity::query()->where('name', 'Aba')->firstOrFail();

        $this->actingAs($academicAdmin)
            ->get(EthnicityResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Suku')
            ->assertSee('Nama Suku')
            ->assertSee('Aba')
            ->assertSee('Balantak');

        Livewire::test(ManageEthnicities::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'name' => 'Aba',
            ])
            ->assertHasActionErrors(['name' => 'unique']);

        $livewire = Livewire::test(ManageEthnicities::class)
            ->assertOk()
            ->assertTableColumnExists('name')
            ->assertTableColumnDoesNotExist('code')
            ->searchTable('Asmat')
            ->assertCanSeeTableRecords([$asmat])
            ->assertCanNotSeeTableRecords([$aba])
            ->searchTable('')
            ->callAction(CreateAction::class, data: [
                'name' => 'Jawa',
            ])
            ->assertHasNoActionErrors();

        $created = RefEthnicity::query()->where('name', 'Jawa')->firstOrFail();

        $livewire->callTableAction(EditAction::class, $created, data: [
            'name' => 'Jawa Tengah',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Jawa Tengah', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_ethnicities', ['id' => $created->getKey()]);
    }

    public function test_almamater_size_resource_supports_modal_crud_and_rejects_duplicate_code(): void
    {
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);

        $this->actingAs($academicAdmin)
            ->get(AlmamaterSizeResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Jas Almamater')
            ->assertSee('Kode')
            ->assertSee('XS')
            ->assertSee('XXXXL');

        Livewire::test(ManageAlmamaterSizes::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'XL',
                'name' => 'Duplicate XL',
            ])
            ->assertHasActionErrors(['code' => 'unique']);

        $livewire = Livewire::test(ManageAlmamaterSizes::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '5xl',
                'name' => '5XL',
            ])
            ->assertHasNoActionErrors();

        $created = RefAlmamaterSize::query()->where('code', '5XL')->firstOrFail();
        $this->assertSame('5XL', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '5XL',
            'name' => 'Extra 5XL',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Extra 5XL', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_almamater_sizes', ['id' => $created->getKey()]);
    }

    public function test_spmb_religion_reference_and_existing_foreign_keys_stay_functional_with_shared_table(): void
    {
        // Create religion via /academic and verify /spmb sees and updates the exact same record.
        $academicAdmin = $this->authenticateAs(UserRole::AcademicAdmin);

        Livewire::test(ManageReligions::class)
            ->callAction(CreateAction::class, data: [
                'code' => '8',
                'name' => 'Penghayat Kepercayaan',
            ])
            ->assertHasNoActionErrors();

        $sharedReligion = Religion::query()->where('code', '8')->firstOrFail();
        $this->assertSame('8', $sharedReligion->feeder_code);

        // Verify existing ref_institution_contacts FK continues pointing to ref_religions cleanly.
        $institution = RefInstitution::query()->create([
            'name' => 'PT Mitra Biodata',
            'address' => 'Jl. Mitra Biodata No. 1, Jakarta',
            'is_active' => true,
        ]);
        $contact = RefInstitutionContact::query()->create([
            'ref_institution_id' => $institution->getKey(),
            'ref_religion_id' => $sharedReligion->getKey(),
            'employee_name' => 'Budi Santoso',
            'gender' => 'L',
            'phone' => '081234567890',
            'is_supervisor' => true,
        ]);
        $this->assertSame($sharedReligion->getKey(), $contact->religion?->getKey());

        // Switch to /spmb as AdmissionAdmin and verify ReligionReferenceResource works on the same row.
        $admissionAdmin = User::factory()->create([
            'name' => 'SPMB Shared Religion Admin',
            'email' => 'spmb.shared.religion@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);

        $this->actingAs($admissionAdmin);
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(ReligionReferenceResource::getUrl('index', panel: 'spmb'))
            ->assertOk()
            ->assertSee('Penghayat Kepercayaan');

        Livewire::test(ManageReligionReferences::class)
            ->assertCanSeeTableRecords([$sharedReligion])
            ->callAction(CreateAction::class, data: [
                'feeder_code' => '9',
                'name' => 'Agama Lainnya',
            ])
            ->assertHasNoActionErrors();

        $createdFromSpmb = Religion::query()->where('feeder_code', '9')->firstOrFail();
        $this->assertSame('9', $createdFromSpmb->code);

        // Verify /academic immediately sees the record created from /spmb.
        $this->actingAs($academicAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ManageReligions::class)
            ->assertCanSeeTableRecords([$createdFromSpmb]);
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
