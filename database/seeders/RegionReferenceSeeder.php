<?php

namespace Database\Seeders;

use App\Models\Reference\RefCity;
use App\Models\Reference\RefCountry;
use App\Models\Reference\RefDistrict;
use App\Models\Reference\RefProvince;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds canonical regional master references (ref_countries,
 * ref_provinces, ref_cities, ref_districts) shared across all application panels.
 */
class RegionReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $indonesia = $this->seedCountries();
        $aceh = $this->seedProvinces($indonesia);
        $acehBarat = $this->seedCities($aceh);
        $this->seedDistricts($acehBarat);
    }

    /**
     * Seed baseline IDN and 10 alphabetical SEVIMA countries without wiping existing rows.
     */
    private function seedCountries(): RefCountry
    {
        $countries = [
            ['code' => 'IDN', 'name' => 'Indonesia'],
            ['code' => 'AFG', 'name' => 'Afganistan'],
            ['code' => 'ZAF', 'name' => 'Afrika Selatan'],
            ['code' => 'CAF', 'name' => 'Afrika Tengah, Republik'],
            ['code' => 'ALA', 'name' => 'Åland, Kepulauan'],
            ['code' => 'ALB', 'name' => 'Albania'],
            ['code' => 'DZA', 'name' => 'Aljazair'],
            ['code' => 'USA', 'name' => 'Amerika Serikat'],
            ['code' => 'AND', 'name' => 'Andorra'],
            ['code' => 'AGO', 'name' => 'Angola'],
            ['code' => 'AIA', 'name' => 'Anguilla'],
        ];

        $indonesia = null;

        foreach ($countries as $country) {
            $record = RefCountry::query()->updateOrCreate(
                ['code' => $country['code']],
                ['name' => $country['name']],
            );

            if ($country['code'] === 'IDN') {
                $indonesia = $record;
            }
        }

        return $indonesia;
    }

    /**
     * Seed 10 Indonesian provinces linked to IDN.
     */
    private function seedProvinces(RefCountry $indonesia): RefProvince
    {
        $provinces = [
            ['code' => '11', 'name' => 'ACEH'],
            ['code' => '12', 'name' => 'SUMATERA UTARA'],
            ['code' => '13', 'name' => 'SUMATERA BARAT'],
            ['code' => '14', 'name' => 'RIAU'],
            ['code' => '15', 'name' => 'JAMBI'],
            ['code' => '16', 'name' => 'SUMATERA SELATAN'],
            ['code' => '17', 'name' => 'BENGKULU'],
            ['code' => '18', 'name' => 'LAMPUNG'],
            ['code' => '19', 'name' => 'KEP. BANGKA BELITUNG'],
            ['code' => '21', 'name' => 'KEP. RIAU'],
        ];

        $aceh = null;

        foreach ($provinces as $province) {
            $record = RefProvince::query()->updateOrCreate(
                ['code' => $province['code']],
                [
                    'ref_country_id' => $indonesia->id,
                    'name' => $province['name'],
                ],
            );

            if ($province['code'] === '11') {
                $aceh = $record;
            }
        }

        return $aceh;
    }

    /**
     * Seed 10 cities/regencies under Aceh (11).
     */
    private function seedCities(RefProvince $aceh): RefCity
    {
        $cities = [
            ['code' => '1107', 'name' => 'KABUPATEN ACEH BARAT'],
            ['code' => '1112', 'name' => 'KABUPATEN ACEH BARAT DAYA'],
            ['code' => '1108', 'name' => 'KABUPATEN ACEH BESAR'],
            ['code' => '1116', 'name' => 'KABUPATEN ACEH JAYA'],
            ['code' => '1103', 'name' => 'KABUPATEN ACEH SELATAN'],
            ['code' => '1102', 'name' => 'KABUPATEN ACEH SINGKIL'],
            ['code' => '1114', 'name' => 'KABUPATEN ACEH TAMIANG'],
            ['code' => '1106', 'name' => 'KABUPATEN ACEH TENGAH'],
            ['code' => '1104', 'name' => 'KABUPATEN ACEH TENGGARA'],
            ['code' => '1105', 'name' => 'KABUPATEN ACEH TIMUR'],
        ];

        $acehBarat = null;

        foreach ($cities as $city) {
            $record = RefCity::query()->updateOrCreate(
                ['code' => $city['code']],
                [
                    'ref_province_id' => $aceh->id,
                    'name' => $city['name'],
                ],
            );

            if ($city['code'] === '1107') {
                $acehBarat = $record;
            }
        }

        return $acehBarat;
    }

    /**
     * Seed 10 districts under Kabupaten Aceh Barat (1107).
     */
    private function seedDistricts(RefCity $acehBarat): void
    {
        $districts = [
            ['code' => '1107050', 'name' => 'JOHAN PAHLAWAN'],
            ['code' => '1107060', 'name' => 'SAMATIGA'],
            ['code' => '1107061', 'name' => 'BUBON'],
            ['code' => '1107062', 'name' => 'ARONGAN LAMBALEK'],
            ['code' => '1107070', 'name' => 'WOYLA'],
            ['code' => '1107071', 'name' => 'WOYLA BARAT'],
            ['code' => '1107072', 'name' => 'WOYLA TIMUR'],
            ['code' => '1107080', 'name' => 'KAWAY XVI'],
            ['code' => '1107081', 'name' => 'MEUREUBO'],
            ['code' => '1107082', 'name' => 'PANTE CEUREUMEN'],
        ];

        foreach ($districts as $district) {
            RefDistrict::query()->updateOrCreate(
                ['code' => $district['code']],
                [
                    'ref_city_id' => $acehBarat->id,
                    'name' => $district['name'],
                ],
            );
        }
    }
}
