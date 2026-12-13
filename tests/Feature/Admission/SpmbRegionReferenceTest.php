<?php

namespace Tests\Feature\Admission;

use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Countries\CountryReferenceResource;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Countries\Pages\ManageCountryReferences;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Districts\DistrictReferenceResource;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Districts\Pages\ManageDistrictReferences;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Provinces\Pages\ManageProvinceReferences;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Provinces\ProvinceReferenceResource;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Regencies\Pages\ManageRegencyReferences;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Regencies\RegencyReferenceResource;
use App\Filament\Spmb\Clusters\RegionReferenceCluster;
use App\Models\Reference\RefCountry;
use App\Models\Reference\Region;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RegionSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for the SPMB Region Reference Cluster (Referensi > Wilayah):
 * - CountryReferenceResource (Negara)
 * - ProvinceReferenceResource (Provinsi)
 * - RegencyReferenceResource (Kota/Kabupaten — filtered by Provinsi with Latitude, Longitude & DTPK)
 * - DistrictReferenceResource (Kecamatan — cascading Provinsi -> Kota filters & modal form)
 */
class SpmbRegionReferenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Region Admin',
            'email' => 'spmb.region@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_seeded_region_references_and_cluster_navigation_metadata(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', RegionReferenceCluster::getNavigationGroup());
        $this->assertSame('Wilayah', RegionReferenceCluster::getNavigationLabel());
        $this->assertSame('Wilayah', RegionReferenceCluster::getClusterBreadcrumb());
        $this->assertNull(RegionReferenceCluster::getNavigationIcon());

        // Cluster left-sidebar resources retain icons.
        $this->assertNotNull(CountryReferenceResource::getNavigationIcon());
        $this->assertNotNull(ProvinceReferenceResource::getNavigationIcon());
        $this->assertNotNull(RegencyReferenceResource::getNavigationIcon());
        $this->assertNotNull(DistrictReferenceResource::getNavigationIcon());

        // Referensi topbar dropdown contains Wilayah without a top-level icon.
        $navigationGroups = collect(Filament::getNavigation());
        $referenceGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Referensi',
        );
        $this->assertNotNull($referenceGroup);

        $regionClusterItem = collect($referenceGroup->getItems())->first(
            static fn ($item): bool => (string) $item->getLabel() === 'Wilayah',
        );
        $this->assertNotNull($regionClusterItem);
        $this->assertNull($regionClusterItem->getIcon());
        $this->assertSame(RegionReferenceCluster::getUrl(), $regionClusterItem->getUrl());

        // Cluster root redirects cleanly to first sub-resource (Negara).
        $this->get(RegionReferenceCluster::getUrl())
            ->assertRedirect(CountryReferenceResource::getUrl('index'));

        // Verify seeded countries (>= 25).
        $this->assertGreaterThanOrEqual(25, RefCountry::query()->count());
        foreach (['IDN', 'MYS', 'SGP', 'BRN', 'SAU', 'JPN', 'KOR', 'AUS', 'USA', 'GBR'] as $code) {
            $this->assertDatabaseHas('ref_countries', ['code' => $code]);
        }

        // Verify all 38 Indonesian provinces.
        $this->assertSame(38, Region::query()->ofLevel(RegionLevel::Province)->count());
        $this->assertDatabaseHas('ref_regions', ['feeder_region_id' => '11', 'name' => 'ACEH', 'level' => 'province']);
        $this->assertDatabaseHas('ref_regions', ['feeder_region_id' => '61', 'name' => 'KALIMANTAN BARAT', 'level' => 'province']);
        $this->assertDatabaseHas('ref_regions', ['feeder_region_id' => '96', 'name' => 'PAPUA BARAT DAYA', 'level' => 'province']);

        // Verify all 14 Kalimantan Barat regencies/cities with coordinates & DTPK flags.
        $kalbar = Region::query()->where('feeder_region_id', '61')->firstOrFail();
        $this->assertSame(14, $kalbar->children()->ofLevel(RegionLevel::Regency)->count());
        $this->assertSame('Indonesia', $kalbar->country?->name);

        $sambas = Region::query()->where('feeder_region_id', '6101')->firstOrFail();
        $this->assertTrue($sambas->is_dtpk);
        $this->assertNotNull($sambas->latitude);
        $this->assertNotNull($sambas->longitude);

        $pontianak = Region::query()->where('feeder_region_id', '6171')->firstOrFail();
        $this->assertFalse($pontianak->is_dtpk);
        $this->assertSame(6, $pontianak->children()->ofLevel(RegionLevel::District)->count());

        $kubuRaya = Region::query()->where('feeder_region_id', '6112')->firstOrFail();
        $this->assertSame(9, $kubuRaya->children()->ofLevel(RegionLevel::District)->count());

        $acehBarat = Region::query()->where('feeder_region_id', '1107')->firstOrFail();
        $this->assertSame(10, $acehBarat->children()->ofLevel(RegionLevel::District)->count());
    }

    public function test_country_reference_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(CountryReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Negara')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('IDN')
            ->assertSee('Indonesia');

        $livewire = Livewire::test(ManageCountryReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'che',
                'name' => 'Swiss',
            ])
            ->assertHasNoActionErrors();

        $created = RefCountry::query()->where('code', 'CHE')->firstOrFail();
        $this->assertSame('Swiss', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'CHE',
            'name' => 'Konfederasi Swiss',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Konfederasi Swiss', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_countries', ['id' => $created->getKey()]);
    }

    public function test_province_reference_resource_renders_and_supports_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(ProvinceReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Provinsi')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('ACEH');

        $livewire = Livewire::test(ManageProvinceReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'feeder_region_id' => '99',
                'name' => 'PROVINSI UJI COBA',
            ])
            ->assertHasNoActionErrors();

        $created = Region::query()->where('feeder_region_id', '99')->firstOrFail();
        $this->assertSame(RegionLevel::Province, $created->level);
        $this->assertNull($created->parent_id);
        $this->assertSame('IDN', $created->country_code);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'feeder_region_id' => '99',
            'name' => 'PROVINSI UJI COBA BARU',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('PROVINSI UJI COBA BARU', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_regions', ['id' => $created->getKey()]);
    }

    public function test_regency_reference_resource_filters_by_province_displays_coordinates_and_dtpk_and_supports_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $kalbar = Region::query()->where('feeder_region_id', '61')->firstOrFail();
        $pontianak = Region::query()->where('feeder_region_id', '6171')->firstOrFail();
        $sambas = Region::query()->where('feeder_region_id', '6101')->firstOrFail();
        $acehBarat = Region::query()->where('feeder_region_id', '1107')->firstOrFail();

        $this->get(RegencyReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kota/Kabupaten')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('Latitude')
            ->assertSee('Longitude')
            ->assertSee('DTPK');

        $livewire = Livewire::test(ManageRegencyReferences::class)
            ->assertOk()
            // Filter by Provinsi: Kalimantan Barat (61)
            ->filterTable('parent_id', (string) $kalbar->getKey())
            ->assertCanSeeTableRecords([$sambas, $pontianak])
            ->assertCanNotSeeTableRecords([$acehBarat])
            // Verify Latitude, Longitude, and DTPK column states
            ->assertTableColumnStateSet('latitude', $sambas->latitude, record: $sambas)
            ->assertTableColumnStateSet('longitude', $sambas->longitude, record: $sambas)
            ->assertTableColumnStateSet('is_dtpk', true, record: $sambas)
            ->assertTableColumnStateSet('is_dtpk', false, record: $pontianak)
            // Mount CreateAction to verify parent_id is pre-filled from active filter
            ->mountAction(CreateAction::class)
            ->assertSchemaStateSet([
                'parent_id' => $kalbar->getKey(),
            ])
            ->fillForm([
                'feeder_region_id' => '6199',
                'name' => 'KABUPATEN KALBAR BARU',
                'latitude' => '0.5123456',
                'longitude' => '109.6543210',
                'is_dtpk' => true,
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $created = Region::query()->where('feeder_region_id', '6199')->firstOrFail();
        $this->assertSame(RegionLevel::Regency, $created->level);
        $this->assertSame($kalbar->getKey(), $created->parent_id);
        $this->assertSame('IDN', $created->country_code);
        $this->assertSame('0.5123456', (string) $created->latitude);
        $this->assertSame('109.6543210', (string) $created->longitude);
        $this->assertTrue($created->is_dtpk);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'parent_id' => $kalbar->getKey(),
            'feeder_region_id' => '6199',
            'name' => 'KOTA KALBAR BARU',
            'latitude' => '0.5500000',
            'longitude' => '109.7000000',
            'is_dtpk' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('KOTA KALBAR BARU', $created->name);
        $this->assertFalse($created->is_dtpk);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_regions', ['id' => $created->getKey()]);
    }

    public function test_district_reference_resource_cascades_province_to_regency_filter_and_supports_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $kalbar = Region::query()->where('feeder_region_id', '61')->firstOrFail();
        $aceh = Region::query()->where('feeder_region_id', '11')->firstOrFail();
        $pontianak = Region::query()->where('feeder_region_id', '6171')->firstOrFail();
        $kubuRaya = Region::query()->where('feeder_region_id', '6112')->firstOrFail();

        $pontianakSelatan = Region::query()->where('feeder_region_id', '6171010')->firstOrFail();
        $sungaiRaya = Region::query()->where('feeder_region_id', '6112070')->firstOrFail();
        $johanPahlawan = Region::query()->where('feeder_region_id', '1107050')->firstOrFail();

        $this->get(DistrictReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kecamatan')
            ->assertSee('Kode')
            ->assertSee('Nama')
            ->assertSee('Provinsi')
            ->assertSee('Kota');

        // Verify cascading helper returns only regencies belonging to selected province.
        $kalbarRegencies = DistrictReferenceResource::getRegencyOptions($kalbar->getKey());
        $this->assertArrayHasKey($pontianak->getKey(), $kalbarRegencies);
        $this->assertArrayHasKey($kubuRaya->getKey(), $kalbarRegencies);
        $this->assertCount(14, $kalbarRegencies);

        $livewire = Livewire::test(ManageDistrictReferences::class)
            ->assertOk()
            // Filter by Provinsi: Kalimantan Barat (61)
            ->set('tableFilters.region.province_id', (string) $kalbar->getKey())
            ->assertCanSeeTableRecords([$pontianakSelatan, $sungaiRaya])
            ->assertCanNotSeeTableRecords([$johanPahlawan])
            // Cascade to Kota: Kota Pontianak (6171)
            ->set('tableFilters.region.parent_id', (string) $pontianak->getKey())
            ->assertCanSeeTableRecords([$pontianakSelatan])
            ->assertCanNotSeeTableRecords([$sungaiRaya, $johanPahlawan])
            // Changing Provinsi resets parent_id to null and shows Aceh districts
            ->set('tableFilters.region.province_id', (string) $aceh->getKey())
            ->assertSet('tableFilters.region.parent_id', null)
            ->assertCanSeeTableRecords([$johanPahlawan])
            ->assertCanNotSeeTableRecords([$pontianakSelatan, $sungaiRaya])
            // Select Kalimantan Barat -> Kota Pontianak before creating a new district
            ->set('tableFilters.region.province_id', (string) $kalbar->getKey())
            ->set('tableFilters.region.parent_id', (string) $pontianak->getKey())
            ->mountAction(CreateAction::class)
            ->assertSchemaStateSet([
                'province_id' => $kalbar->getKey(),
                'parent_id' => $pontianak->getKey(),
            ])
            ->fillForm([
                'feeder_region_id' => '6171099',
                'name' => 'Pontianak Tengah',
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $created = Region::query()->where('feeder_region_id', '6171099')->firstOrFail();
        $this->assertSame(RegionLevel::District, $created->level);
        $this->assertSame($pontianak->getKey(), $created->parent_id);
        $this->assertSame('IDN', $created->country_code);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'province_id' => $kalbar->getKey(),
            'parent_id' => $kubuRaya->getKey(),
            'feeder_region_id' => '6171099',
            'name' => 'Sungai Raya Baru',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Sungai Raya Baru', $created->name);
        $this->assertSame($kubuRaya->getKey(), $created->parent_id);

        $livewire->set('tableFilters.region.parent_id', (string) $kubuRaya->getKey())
            ->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_regions', ['id' => $created->getKey()]);
    }

    public function test_region_seeder_and_uat_demo_seeder_are_idempotent(): void
    {
        $this->seed(RegionSeeder::class);
        $this->seed(RegionSeeder::class);

        $countryCount = RefCountry::query()->count();
        $provinceCount = Region::query()->ofLevel(RegionLevel::Province)->count();
        $regencyCount = Region::query()->ofLevel(RegionLevel::Regency)->count();
        $districtCount = Region::query()->ofLevel(RegionLevel::District)->count();

        $this->assertGreaterThanOrEqual(25, $countryCount);
        $this->assertSame(38, $provinceCount);
        $this->assertGreaterThanOrEqual(30, $regencyCount);
        $this->assertGreaterThanOrEqual(25, $districtCount);

        $this->seed(UatDemoSeeder::class);
        $this->seed(UatDemoSeeder::class);

        $this->assertSame($countryCount, RefCountry::query()->count());
        $this->assertSame(38, Region::query()->ofLevel(RegionLevel::Province)->count());
        $this->assertSame($regencyCount, Region::query()->ofLevel(RegionLevel::Regency)->count());
        $this->assertSame($districtCount, Region::query()->ofLevel(RegionLevel::District)->count());
    }
}
