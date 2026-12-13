<?php

namespace Tests\Feature\Admission;

use App\Enums\UserRole;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\AlmamaterSizes\AlmamaterSizeReferenceResource;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\AlmamaterSizes\Pages\ManageAlmamaterSizeReferences;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\IncomeBrackets\IncomeBracketReferenceResource;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\IncomeBrackets\Pages\ManageIncomeBracketReferences;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\Occupations\OccupationReferenceResource;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\Occupations\Pages\ManageOccupationReferences;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\Pages\ManageReligionReferences;
use App\Filament\Spmb\Clusters\BiodataReference\Resources\Religions\ReligionReferenceResource;
use App\Filament\Spmb\Clusters\BiodataReferenceCluster;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\Religion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SpmbBiodataReferenceSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for the SPMB Biodata Reference Cluster (Referensi > Biodata):
 * - ReligionReferenceResource (Agama — reusing existing ref_religions)
 * - OccupationReferenceResource (Pekerjaan — searchable 23 PDDikti/SEVIMA items)
 * - IncomeBracketReferenceResource (Penghasilan — with KIP-Kuliah points)
 * - AlmamaterSizeReferenceResource (Jas Almamater — XS..XXXXL)
 */
class SpmbBiodataReferenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Biodata Admin',
            'email' => 'spmb.biodata@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_seeded_biodata_references_and_cluster_navigation_metadata(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', BiodataReferenceCluster::getNavigationGroup());
        $this->assertSame('Biodata', BiodataReferenceCluster::getNavigationLabel());
        $this->assertSame('Biodata', BiodataReferenceCluster::getClusterBreadcrumb());
        $this->assertNull(BiodataReferenceCluster::getNavigationIcon());

        // Cluster left-sidebar resources retain icons.
        $this->assertNotNull(ReligionReferenceResource::getNavigationIcon());
        $this->assertNotNull(OccupationReferenceResource::getNavigationIcon());
        $this->assertNotNull(IncomeBracketReferenceResource::getNavigationIcon());
        $this->assertNotNull(AlmamaterSizeReferenceResource::getNavigationIcon());

        // Referensi topbar dropdown contains Biodata without a top-level icon.
        $navigationGroups = collect(Filament::getNavigation());
        $referenceGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Referensi',
        );
        $this->assertNotNull($referenceGroup);

        $biodataClusterItem = collect($referenceGroup->getItems())->first(
            static fn ($item): bool => (string) $item->getLabel() === 'Biodata',
        );
        $this->assertNotNull($biodataClusterItem);
        $this->assertNull($biodataClusterItem->getIcon());
        $this->assertSame(BiodataReferenceCluster::getUrl(), $biodataClusterItem->getUrl());

        // Cluster root redirects cleanly to first sub-resource (Agama).
        $this->get(BiodataReferenceCluster::getUrl())
            ->assertRedirect(ReligionReferenceResource::getUrl('index'));

        // Verify exact SEVIMA seeded counts and representative rows.
        $this->assertSame(7, Religion::query()->count());
        foreach ([
            ['feeder_code' => '1', 'name' => 'Islam'],
            ['feeder_code' => '2', 'name' => 'Kristen'],
            ['feeder_code' => '3', 'name' => 'Katolik'],
            ['feeder_code' => '4', 'name' => 'Hindu'],
            ['feeder_code' => '5', 'name' => 'Budha'],
            ['feeder_code' => '6', 'name' => 'Konghucu'],
            ['feeder_code' => '7', 'name' => 'Lain-lain'],
        ] as $row) {
            $this->assertDatabaseHas('ref_religions', $row);
        }

        $this->assertSame(23, RefOccupation::query()->count());
        foreach ([
            ['code' => '0', 'name' => 'Tidak Bekerja'],
            ['code' => '4', 'name' => 'PNS'],
            ['code' => '14', 'name' => 'TNI/POLRI'],
            ['code' => '21', 'name' => 'Pensiunan'],
            ['code' => '99', 'name' => 'Lainnya'],
        ] as $row) {
            $this->assertDatabaseHas('ref_occupations', $row);
        }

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

        $this->assertSame(8, RefAlmamaterSize::query()->count());
        foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'XXXXL'] as $size) {
            $this->assertDatabaseHas('ref_almamater_sizes', ['code' => $size, 'name' => $size]);
        }

        // Verify English bilingual labels.
        app()->setLocale('en');
        $this->assertSame('References', BiodataReferenceCluster::getNavigationGroup());
        $this->assertSame('Biodata', BiodataReferenceCluster::getNavigationLabel());
        $this->assertSame('Religions', ReligionReferenceResource::getNavigationLabel());
        $this->assertSame('Occupations', OccupationReferenceResource::getNavigationLabel());
        $this->assertSame('Income Brackets', IncomeBracketReferenceResource::getNavigationLabel());
        $this->assertSame('Almamater Sizes', AlmamaterSizeReferenceResource::getNavigationLabel());
    }

    public function test_religion_reference_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(ReligionReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Agama')
            ->assertSee('Kode')
            ->assertSee('Nama Agama')
            ->assertSee('Islam')
            ->assertSee('Katolik')
            ->assertSee('Lain-lain');

        $livewire = Livewire::test(ManageReligionReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'feeder_code' => '8',
                'name' => 'Kepercayaan',
            ])
            ->assertHasNoActionErrors();

        $created = Religion::query()->where('feeder_code', '8')->firstOrFail();
        $this->assertSame('Kepercayaan', $created->name);
        $this->assertTrue($created->is_active);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'feeder_code' => '8',
            'name' => 'Kepercayaan Terhadap Tuhan YME',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Kepercayaan Terhadap Tuhan YME', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_religions', ['id' => $created->getKey()]);
    }

    public function test_occupation_reference_resource_renders_supports_search_and_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $apoteker = RefOccupation::query()->where('code', '13')->firstOrFail();
        $petani = RefOccupation::query()->where('code', '17')->firstOrFail();

        $this->get(OccupationReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pekerjaan')
            ->assertSee('Kode')
            ->assertSee('Nama Pekerjaan')
            ->assertSee('Cari Pekerjaan')
            ->assertSee('Tidak Bekerja')
            ->assertSee('Wiraswasta')
            ->assertSee('Lainnya');

        $livewire = Livewire::test(ManageOccupationReferences::class)
            ->assertOk()
            ->searchTable('Apoteker')
            ->assertCanSeeTableRecords([$apoteker])
            ->assertCanNotSeeTableRecords([$petani])
            ->searchTable('')
            ->callAction(CreateAction::class, data: [
                'code' => '22',
                'name' => 'Programmer',
            ])
            ->assertHasNoActionErrors();

        $created = RefOccupation::query()->where('code', '22')->firstOrFail();
        $this->assertSame('Programmer', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '22',
            'name' => 'Software Engineer',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Software Engineer', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_occupations', ['id' => $created->getKey()]);
    }

    public function test_income_bracket_reference_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $topBracket = RefIncomeBracket::query()->where('code', '5')->firstOrFail();
        $noIncome = RefIncomeBracket::query()->where('code', '6')->firstOrFail();

        $this->get(IncomeBracketReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Penghasilan')
            ->assertSee('Kode')
            ->assertSee('Nama Penghasilan')
            ->assertSee('Poin KIP Kuliah')
            ->assertSee('1juta-2juta')
            ->assertSee('Tanpa Penghasilan');

        $livewire = Livewire::test(ManageIncomeBracketReferences::class)
            ->assertOk()
            ->assertTableColumnStateSet('kipk_points', 5, record: $topBracket)
            ->assertTableColumnStateSet('kipk_points', 0, record: $noIncome)
            ->callAction(CreateAction::class, data: [
                'code' => '7',
                'name' => '>10Juta',
                'kipk_points' => 6,
            ])
            ->assertHasNoActionErrors();

        $created = RefIncomeBracket::query()->where('code', '7')->firstOrFail();
        $this->assertSame('>10Juta', $created->name);
        $this->assertSame(6, $created->kipk_points);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '7',
            'name' => 'Diatas 10 Juta',
            'kipk_points' => 7,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Diatas 10 Juta', $created->name);
        $this->assertSame(7, $created->kipk_points);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_income_brackets', ['id' => $created->getKey()]);
    }

    public function test_almamater_size_reference_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(AlmamaterSizeReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jas Almamater')
            ->assertSee('Kode')
            ->assertSee('XS')
            ->assertSee('XXXXL');

        $livewire = Livewire::test(ManageAlmamaterSizeReferences::class)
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

    public function test_biodata_reference_seeder_and_uat_demo_seeder_are_idempotent(): void
    {
        $this->seed(SpmbBiodataReferenceSeeder::class);
        $this->seed(SpmbBiodataReferenceSeeder::class);

        $this->assertSame(7, Religion::query()->count());
        $this->assertSame(23, RefOccupation::query()->count());
        $this->assertSame(7, RefIncomeBracket::query()->count());
        $this->assertSame(8, RefAlmamaterSize::query()->count());

        $this->seed(UatDemoSeeder::class);
        $this->seed(UatDemoSeeder::class);

        $this->assertSame(7, Religion::query()->count());
        $this->assertSame(23, RefOccupation::query()->count());
        $this->assertSame(7, RefIncomeBracket::query()->count());
        $this->assertSame(8, RefAlmamaterSize::query()->count());
    }
}
