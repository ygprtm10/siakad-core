<?php

namespace Tests\Feature\Reference;

use App\Enums\RegionLevel;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RegionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegionSeeder::class);
    }

    public function test_regions_api_returns_provinces_regencies_and_districts_hierarchically(): void
    {
        $provincesResponse = $this->getJson('/api/v1/regions');
        $provincesResponse->assertOk();

        $provinces = collect($provincesResponse->json('data'));
        $this->assertCount(3, $provinces);
        $this->assertTrue($provinces->every(static fn (array $item): bool => $item['level'] === RegionLevel::Province->value && $item['parent_id'] === null));

        $jakarta = Region::query()->where('feeder_region_id', '010000')->firstOrFail();

        $regenciesResponse = $this->getJson('/api/v1/regions?parent_id='.$jakarta->id);
        $regenciesResponse->assertOk();

        $regencies = collect($regenciesResponse->json('data'));
        $this->assertCount(2, $regencies);
        $this->assertTrue($regencies->every(static fn (array $item): bool => $item['level'] === RegionLevel::Regency->value && $item['parent_id'] === $jakarta->id));

        $centralJakarta = Region::query()->where('feeder_region_id', '016000')->firstOrFail();

        $districtsResponse = $this->getJson('/api/v1/regions?parent_id='.$centralJakarta->id);
        $districtsResponse->assertOk();

        $districts = collect($districtsResponse->json('data'));
        $this->assertCount(3, $districts);
        $this->assertTrue($districts->every(static fn (array $item): bool => $item['level'] === RegionLevel::District->value && $item['parent_id'] === $centralJakarta->id));
        $this->assertContains('016001', $districts->pluck('feeder_region_id')->all());
    }

    public function test_regions_api_supports_level_and_search_filtering_and_invalidates_cache_on_changes(): void
    {
        $centralJakarta = Region::query()->where('feeder_region_id', '016000')->firstOrFail();

        $initialResponse = $this->getJson('/api/v1/regions?parent_id='.$centralJakarta->id);
        $initialResponse->assertOk();
        $this->assertCount(3, $initialResponse->json('data'));

        Region::query()->create([
            'feeder_region_id' => '016004',
            'parent_id' => $centralJakarta->id,
            'name' => 'Kec. Senen',
            'level' => RegionLevel::District,
        ]);

        $refreshedResponse = $this->getJson('/api/v1/regions?parent_id='.$centralJakarta->id);
        $refreshedResponse->assertOk();
        $this->assertCount(4, $refreshedResponse->json('data'));

        $searchResponse = $this->getJson('/api/v1/regions?parent_id='.$centralJakarta->id.'&search=Senen');
        $searchResponse->assertOk();
        $this->assertCount(1, $searchResponse->json('data'));
        $this->assertSame('016004', $searchResponse->json('data.0.feeder_region_id'));

        $this->getJson('/api/v1/regions?level=invalid_level')->assertUnprocessable();
    }

    public function test_stage_1_seeders_are_idempotent_when_executed_multiple_times(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstCounts = [
            'faculties' => Faculty::query()->count(),
            'study_programs' => StudyProgram::query()->withoutUnitScope()->count(),
            'academic_periods' => AcademicPeriod::query()->count(),
            'religions' => Religion::query()->count(),
            'registration_types' => RegistrationType::query()->count(),
            'regions' => Region::query()->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $secondCounts = [
            'faculties' => Faculty::query()->count(),
            'study_programs' => StudyProgram::query()->withoutUnitScope()->count(),
            'academic_periods' => AcademicPeriod::query()->count(),
            'religions' => Religion::query()->count(),
            'registration_types' => RegistrationType::query()->count(),
            'regions' => Region::query()->count(),
        ];

        $this->assertSame($firstCounts, $secondCounts);
        $this->assertGreaterThanOrEqual(2, $firstCounts['faculties']);
        $this->assertGreaterThanOrEqual(4, $firstCounts['study_programs']);
        $this->assertGreaterThanOrEqual(7, $firstCounts['religions']);
        $this->assertGreaterThanOrEqual(6, $firstCounts['registration_types']);
        $this->assertGreaterThanOrEqual(20, $firstCounts['regions']);
    }
}
