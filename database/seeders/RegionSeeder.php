<?php

namespace Database\Seeders;

use App\Enums\RegionLevel;
use App\Models\Reference\RefCountry;
use App\Models\Reference\Region;
use App\Services\Reference\RegionService;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds relational master region data:
 * - 30 ISO 3166-1 alpha-3 countries (ref_countries)
 * - All 38 Indonesian provinces using official Kemendagri 2-digit codes
 * - All 14 Kalimantan Barat regencies/cities + representative regencies across Indonesia
 *   with accurate latitude, longitude, and DTPK (Daerah Tertinggal, Perbatasan, Kepulauan) flags
 * - Districts for Kota Pontianak, Kabupaten Kubu Raya, Kabupaten Aceh Barat, and key demo cities.
 */
class RegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $this->seedCountries($now);
        $provinceIds = $this->seedProvinces($now);
        $regencyIds = $this->seedRegencies($provinceIds, $now);
        $this->seedDistricts($regencyIds, $now);

        app(RegionService::class)->clearCache();
    }

    /**
     * Seed major countries keyed by ISO 3166-1 alpha-3 code.
     */
    private function seedCountries(mixed $now): void
    {
        $countries = [
            ['code' => 'IDN', 'name' => 'Indonesia'],
            ['code' => 'MYS', 'name' => 'Malaysia'],
            ['code' => 'SGP', 'name' => 'Singapura'],
            ['code' => 'BRN', 'name' => 'Brunei Darussalam'],
            ['code' => 'THA', 'name' => 'Thailand'],
            ['code' => 'PHL', 'name' => 'Filipina'],
            ['code' => 'VNM', 'name' => 'Vietnam'],
            ['code' => 'KHM', 'name' => 'Kamboja'],
            ['code' => 'LAO', 'name' => 'Laos'],
            ['code' => 'MMR', 'name' => 'Myanmar'],
            ['code' => 'TLS', 'name' => 'Timor Leste'],
            ['code' => 'SAU', 'name' => 'Arab Saudi'],
            ['code' => 'ARE', 'name' => 'Uni Emirat Arab'],
            ['code' => 'EGY', 'name' => 'Mesir'],
            ['code' => 'TUR', 'name' => 'Turki'],
            ['code' => 'JPN', 'name' => 'Jepang'],
            ['code' => 'KOR', 'name' => 'Korea Selatan'],
            ['code' => 'CHN', 'name' => 'Tiongkok'],
            ['code' => 'TWN', 'name' => 'Taiwan'],
            ['code' => 'IND', 'name' => 'India'],
            ['code' => 'AUS', 'name' => 'Australia'],
            ['code' => 'NZL', 'name' => 'Selandia Baru'],
            ['code' => 'USA', 'name' => 'Amerika Serikat'],
            ['code' => 'CAN', 'name' => 'Kanada'],
            ['code' => 'GBR', 'name' => 'Inggris'],
            ['code' => 'DEU', 'name' => 'Jerman'],
            ['code' => 'FRA', 'name' => 'Prancis'],
            ['code' => 'NLD', 'name' => 'Belanda'],
            ['code' => 'ITA', 'name' => 'Italia'],
            ['code' => 'RUS', 'name' => 'Rusia'],
        ];

        $rows = array_map(static fn (array $country): array => [
            'code' => $country['code'],
            'name' => $country['name'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $countries);

        RefCountry::query()->upsert($rows, ['code'], ['name', 'updated_at']);
    }

    /**
     * Seed all 38 Indonesian provinces using official Kemendagri 2-digit codes.
     *
     * @return array<string, int>
     */
    private function seedProvinces(mixed $now): array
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
            ['code' => '19', 'name' => 'KEPULAUAN BANGKA BELITUNG'],
            ['code' => '21', 'name' => 'KEPULAUAN RIAU'],
            ['code' => '31', 'name' => 'DKI JAKARTA'],
            ['code' => '32', 'name' => 'JAWA BARAT'],
            ['code' => '33', 'name' => 'JAWA TENGAH'],
            ['code' => '34', 'name' => 'DI YOGYAKARTA'],
            ['code' => '35', 'name' => 'JAWA TIMUR'],
            ['code' => '36', 'name' => 'BANTEN'],
            ['code' => '51', 'name' => 'BALI'],
            ['code' => '52', 'name' => 'NUSA TENGGARA BARAT'],
            ['code' => '53', 'name' => 'NUSA TENGGARA TIMUR'],
            ['code' => '61', 'name' => 'KALIMANTAN BARAT'],
            ['code' => '62', 'name' => 'KALIMANTAN TENGAH'],
            ['code' => '63', 'name' => 'KALIMANTAN SELATAN'],
            ['code' => '64', 'name' => 'KALIMANTAN TIMUR'],
            ['code' => '65', 'name' => 'KALIMANTAN UTARA'],
            ['code' => '71', 'name' => 'SULAWESI UTARA'],
            ['code' => '72', 'name' => 'SULAWESI TENGAH'],
            ['code' => '73', 'name' => 'SULAWESI SELATAN'],
            ['code' => '74', 'name' => 'SULAWESI TENGGARA'],
            ['code' => '75', 'name' => 'GORONTALO'],
            ['code' => '76', 'name' => 'SULAWESI BARAT'],
            ['code' => '81', 'name' => 'MALUKU'],
            ['code' => '82', 'name' => 'MALUKU UTARA'],
            ['code' => '91', 'name' => 'PAPUA'],
            ['code' => '92', 'name' => 'PAPUA BARAT'],
            ['code' => '93', 'name' => 'PAPUA SELATAN'],
            ['code' => '94', 'name' => 'PAPUA TENGAH'],
            ['code' => '95', 'name' => 'PAPUA PEGUNUNGAN'],
            ['code' => '96', 'name' => 'PAPUA BARAT DAYA'],
        ];

        $rows = array_map(static fn (array $province): array => [
            'feeder_region_id' => $province['code'],
            'country_code' => 'IDN',
            'parent_id' => null,
            'name' => $province['name'],
            'level' => RegionLevel::Province->value,
            'latitude' => null,
            'longitude' => null,
            'is_dtpk' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], $provinces);

        Region::query()->upsert(
            $rows,
            ['feeder_region_id'],
            ['country_code', 'parent_id', 'name', 'level', 'latitude', 'longitude', 'is_dtpk', 'updated_at'],
        );

        return Region::query()
            ->ofLevel(RegionLevel::Province)
            ->pluck('id', 'feeder_region_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Seed regencies/cities with accurate latitude, longitude, and DTPK status.
     *
     * @param  array<string, int>  $provinceIds
     * @return array<string, int>
     */
    private function seedRegencies(array $provinceIds, mixed $now): array
    {
        $regencies = [
            // Aceh (11) — 1107 first so default hierarchical lookups resolve Province -> Regency -> District cleanly
            ['province' => '11', 'code' => '1107', 'name' => 'KABUPATEN ACEH BARAT', 'lat' => 4.4543000, 'lng' => 96.1869000, 'dtpk' => false],
            ['province' => '11', 'code' => '1108', 'name' => 'KABUPATEN ACEH BESAR', 'lat' => 5.3829000, 'lng' => 95.4778000, 'dtpk' => false],
            ['province' => '11', 'code' => '1171', 'name' => 'KOTA BANDA ACEH', 'lat' => 5.5482900, 'lng' => 95.3237530, 'dtpk' => false],

            // DKI Jakarta (31)
            ['province' => '31', 'code' => '3171', 'name' => 'KOTA JAKARTA SELATAN', 'lat' => -6.2614930, 'lng' => 106.8106000, 'dtpk' => false],
            ['province' => '31', 'code' => '3172', 'name' => 'KOTA JAKARTA TIMUR', 'lat' => -6.2250140, 'lng' => 106.9004470, 'dtpk' => false],
            ['province' => '31', 'code' => '3173', 'name' => 'KOTA JAKARTA PUSAT', 'lat' => -6.1864860, 'lng' => 106.8340910, 'dtpk' => false],
            ['province' => '31', 'code' => '3174', 'name' => 'KOTA JAKARTA BARAT', 'lat' => -6.1674310, 'lng' => 106.7637240, 'dtpk' => false],
            ['province' => '31', 'code' => '3175', 'name' => 'KOTA JAKARTA UTARA', 'lat' => -6.1384140, 'lng' => 106.8639560, 'dtpk' => false],

            // Jawa Barat (32)
            ['province' => '32', 'code' => '3201', 'name' => 'KABUPATEN BOGOR', 'lat' => -6.4796790, 'lng' => 106.8249640, 'dtpk' => false],
            ['province' => '32', 'code' => '3273', 'name' => 'KOTA BANDUNG', 'lat' => -6.9174640, 'lng' => 107.6191230, 'dtpk' => false],
            ['province' => '32', 'code' => '3275', 'name' => 'KOTA BEKASI', 'lat' => -6.2382700, 'lng' => 106.9755730, 'dtpk' => false],
            ['province' => '32', 'code' => '3276', 'name' => 'KOTA DEPOK', 'lat' => -6.4024840, 'lng' => 106.7942410, 'dtpk' => false],

            // Jawa Tengah (33)
            ['province' => '33', 'code' => '3372', 'name' => 'KOTA SURAKARTA', 'lat' => -7.5754890, 'lng' => 110.8243270, 'dtpk' => false],
            ['province' => '33', 'code' => '3374', 'name' => 'KOTA SEMARANG', 'lat' => -6.9666670, 'lng' => 110.4166640, 'dtpk' => false],

            // DI Yogyakarta (34)
            ['province' => '34', 'code' => '3404', 'name' => 'KABUPATEN SLEMAN', 'lat' => -7.7155560, 'lng' => 110.3555560, 'dtpk' => false],
            ['province' => '34', 'code' => '3471', 'name' => 'KOTA YOGYAKARTA', 'lat' => -7.7955800, 'lng' => 110.3694900, 'dtpk' => false],

            // Jawa Timur (35)
            ['province' => '35', 'code' => '3573', 'name' => 'KOTA MALANG', 'lat' => -7.9666200, 'lng' => 112.6326320, 'dtpk' => false],
            ['province' => '35', 'code' => '3578', 'name' => 'KOTA SURABAYA', 'lat' => -7.2574720, 'lng' => 112.7520880, 'dtpk' => false],

            // Kalimantan Barat (61) — All 14 Regencies & Cities
            ['province' => '61', 'code' => '6101', 'name' => 'KABUPATEN SAMBAS', 'lat' => 1.3625000, 'lng' => 109.3042000, 'dtpk' => true],
            ['province' => '61', 'code' => '6102', 'name' => 'KABUPATEN BENGKAYANG', 'lat' => 0.8221000, 'lng' => 109.4886000, 'dtpk' => true],
            ['province' => '61', 'code' => '6103', 'name' => 'KABUPATEN LANDAK', 'lat' => 0.4241000, 'lng' => 109.7591000, 'dtpk' => false],
            ['province' => '61', 'code' => '6104', 'name' => 'KABUPATEN MEMPAWAH', 'lat' => 0.3636000, 'lng' => 108.9597000, 'dtpk' => false],
            ['province' => '61', 'code' => '6105', 'name' => 'KABUPATEN SANGGAU', 'lat' => 0.1306000, 'lng' => 110.5917000, 'dtpk' => true],
            ['province' => '61', 'code' => '6106', 'name' => 'KABUPATEN KETAPANG', 'lat' => -1.8333000, 'lng' => 109.9833000, 'dtpk' => false],
            ['province' => '61', 'code' => '6107', 'name' => 'KABUPATEN SINTANG', 'lat' => 0.0681000, 'lng' => 111.4981000, 'dtpk' => true],
            ['province' => '61', 'code' => '6108', 'name' => 'KABUPATEN KAPUAS HULU', 'lat' => 0.8167000, 'lng' => 112.9167000, 'dtpk' => true],
            ['province' => '61', 'code' => '6109', 'name' => 'KABUPATEN SEKADAU', 'lat' => 0.0114000, 'lng' => 110.8997000, 'dtpk' => false],
            ['province' => '61', 'code' => '6110', 'name' => 'KABUPATEN MELAWI', 'lat' => -0.3361000, 'lng' => 111.6981000, 'dtpk' => false],
            ['province' => '61', 'code' => '6111', 'name' => 'KABUPATEN KAYONG UTARA', 'lat' => -1.2242000, 'lng' => 109.9614000, 'dtpk' => false],
            ['province' => '61', 'code' => '6112', 'name' => 'KABUPATEN KUBU RAYA', 'lat' => -0.1231000, 'lng' => 109.3928000, 'dtpk' => false],
            ['province' => '61', 'code' => '6171', 'name' => 'KOTA PONTIANAK', 'lat' => -0.0263300, 'lng' => 109.3425040, 'dtpk' => false],
            ['province' => '61', 'code' => '6172', 'name' => 'KOTA SINGKAWANG', 'lat' => 0.9062000, 'lng' => 108.9872000, 'dtpk' => false],

            // Sulawesi Selatan (73)
            ['province' => '73', 'code' => '7306', 'name' => 'KABUPATEN GOWA', 'lat' => -5.2175000, 'lng' => 119.4567000, 'dtpk' => false],
            ['province' => '73', 'code' => '7371', 'name' => 'KOTA MAKASSAR', 'lat' => -5.1476650, 'lng' => 119.4327310, 'dtpk' => false],

            // Papua (91) — DTPK
            ['province' => '91', 'code' => '9103', 'name' => 'KABUPATEN JAYAPURA', 'lat' => -2.5678000, 'lng' => 140.5175000, 'dtpk' => true],
            ['province' => '91', 'code' => '9105', 'name' => 'KABUPATEN KEPULAUAN YAPEN', 'lat' => -1.7875000, 'lng' => 136.2450000, 'dtpk' => true],
            ['province' => '91', 'code' => '9171', 'name' => 'KOTA JAYAPURA', 'lat' => -2.5337100, 'lng' => 140.7181300, 'dtpk' => true],
        ];

        $rows = [];

        foreach ($regencies as $item) {
            $parentId = $provinceIds[$item['province']] ?? null;

            if ($parentId === null) {
                continue;
            }

            $rows[] = [
                'feeder_region_id' => $item['code'],
                'country_code' => 'IDN',
                'parent_id' => $parentId,
                'name' => $item['name'],
                'level' => RegionLevel::Regency->value,
                'latitude' => $item['lat'],
                'longitude' => $item['lng'],
                'is_dtpk' => $item['dtpk'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Region::query()->upsert(
            $rows,
            ['feeder_region_id'],
            ['country_code', 'parent_id', 'name', 'level', 'latitude', 'longitude', 'is_dtpk', 'updated_at'],
        );

        return Region::query()
            ->ofLevel(RegionLevel::Regency)
            ->pluck('id', 'feeder_region_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Seed districts (Kecamatan) for Kota Pontianak, Kabupaten Kubu Raya,
     * Kabupaten Aceh Barat, and representative demo cities.
     *
     * @param  array<string, int>  $regencyIds
     */
    private function seedDistricts(array $regencyIds, mixed $now): void
    {
        $districts = [
            // Kabupaten Aceh Barat (1107) — 10 districts
            ['regency' => '1107', 'code' => '1107050', 'name' => 'Johan Pahlawan'],
            ['regency' => '1107', 'code' => '1107060', 'name' => 'Samatiga'],
            ['regency' => '1107', 'code' => '1107061', 'name' => 'Bubon'],
            ['regency' => '1107', 'code' => '1107062', 'name' => 'Arongan Lambalek'],
            ['regency' => '1107', 'code' => '1107070', 'name' => 'Woyla'],
            ['regency' => '1107', 'code' => '1107071', 'name' => 'Woyla Barat'],
            ['regency' => '1107', 'code' => '1107072', 'name' => 'Woyla Timur'],
            ['regency' => '1107', 'code' => '1107080', 'name' => 'Kaway XVI'],
            ['regency' => '1107', 'code' => '1107081', 'name' => 'Meureubo'],
            ['regency' => '1107', 'code' => '1107082', 'name' => 'Pante Ceureumen'],

            // Kota Jakarta Pusat (3173) — representative demo districts
            ['regency' => '3173', 'code' => '3173010', 'name' => 'Gambir'],
            ['regency' => '3173', 'code' => '3173020', 'name' => 'Tanah Abang'],
            ['regency' => '3173', 'code' => '3173030', 'name' => 'Menteng'],

            // Kota Bandung (3273) — representative demo districts
            ['regency' => '3273', 'code' => '3273010', 'name' => 'Sukasari'],
            ['regency' => '3273', 'code' => '3273020', 'name' => 'Coblong'],

            // Kota Yogyakarta (3471) — representative demo districts
            ['regency' => '3471', 'code' => '3471010', 'name' => 'Gondokusuman'],
            ['regency' => '3471', 'code' => '3471020', 'name' => 'Umbulharjo'],

            // Kabupaten Kubu Raya (6112) — All 9 districts
            ['regency' => '6112', 'code' => '6112010', 'name' => 'Batu Ampar'],
            ['regency' => '6112', 'code' => '6112020', 'name' => 'Terentang'],
            ['regency' => '6112', 'code' => '6112030', 'name' => 'Kubu'],
            ['regency' => '6112', 'code' => '6112040', 'name' => 'Teluk Pakedai'],
            ['regency' => '6112', 'code' => '6112050', 'name' => 'Sungai Kakap'],
            ['regency' => '6112', 'code' => '6112060', 'name' => 'Rasau Jaya'],
            ['regency' => '6112', 'code' => '6112070', 'name' => 'Sungai Raya'],
            ['regency' => '6112', 'code' => '6112080', 'name' => 'Sungai Ambawang'],
            ['regency' => '6112', 'code' => '6112090', 'name' => 'Kuala Mandor B'],

            // Kota Pontianak (6171) — All 6 districts
            ['regency' => '6171', 'code' => '6171010', 'name' => 'Pontianak Selatan'],
            ['regency' => '6171', 'code' => '6171011', 'name' => 'Pontianak Tenggara'],
            ['regency' => '6171', 'code' => '6171020', 'name' => 'Pontianak Timur'],
            ['regency' => '6171', 'code' => '6171030', 'name' => 'Pontianak Barat'],
            ['regency' => '6171', 'code' => '6171031', 'name' => 'Pontianak Kota'],
            ['regency' => '6171', 'code' => '6171040', 'name' => 'Pontianak Utara'],
        ];

        $rows = [];

        foreach ($districts as $item) {
            $parentId = $regencyIds[$item['regency']] ?? null;

            if ($parentId === null) {
                continue;
            }

            $rows[] = [
                'feeder_region_id' => $item['code'],
                'country_code' => 'IDN',
                'parent_id' => $parentId,
                'name' => $item['name'],
                'level' => RegionLevel::District->value,
                'latitude' => null,
                'longitude' => null,
                'is_dtpk' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Region::query()->upsert(
            $rows,
            ['feeder_region_id'],
            ['country_code', 'parent_id', 'name', 'level', 'latitude', 'longitude', 'is_dtpk', 'updated_at'],
        );
    }
}
